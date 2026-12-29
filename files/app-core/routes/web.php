<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AllegatoAttivitaController;
use App\Http\Controllers\AttivitaController;
use App\Http\Controllers\ConvenzioneController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EtichetteLibriController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IniziativeController;
use App\Http\Controllers\LibreriaController;
use App\Http\Controllers\PagamentoAttivitaController;
use App\Http\Controllers\PagamentoTesseraController;
use App\Http\Controllers\PaypalIpnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RichiestaSocioController;
use App\Http\Controllers\SegnalazioneController;
use App\Http\Controllers\SegnalazioniPubblicheController;
use App\Http\Controllers\TesseraVerificaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Livelli di accesso
|--------------------------------------------------------------------------
| ospite          non ha fatto il login
| iscritto        account approvato (middleware "socio.attivo"), senza tessera
| socio CRAL      account "socio" approvato con tessera (middleware "socio.tessera")
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/attivita', [AttivitaController::class, 'index'])->name('attivita.index');
Route::get('/attivita/{slug}', [AttivitaController::class, 'show'])->name('attivita.show');

Route::get('/foto', [FotoController::class, 'index'])->name('foto.index');
Route::get('/foto/album/{album}', [FotoController::class, 'album'])->name('foto.album');

// Convenzioni: pagina aperta a tutti, ma i contenuti li vedono solo i soci con
// tessera (il controllo è nel controller: gli altri vedono come ottenere l'accesso).
Route::get('/convenzioni', [ConvenzioneController::class, 'index'])->name('convenzioni.index');
Route::get('/convenzioni/{slug}', [ConvenzioneController::class, 'show'])->name('convenzioni.show');

// Segnalazioni al CRAL: aperte a tutti, anche senza account (con limite di invii).
Route::get('/segnala', [SegnalazioneController::class, 'create'])->name('segnalazioni.create');
Route::post('/segnala', [SegnalazioneController::class, 'store'])->middleware('throttle:5,10')->name('segnalazioni.store');

// Notifica automatica di PayPal: arriva da PayPal, non da un utente (niente login né CSRF).
Route::post('/paypal/ipn', PaypalIpnController::class)->middleware('throttle:60,1')->name('paypal.ipn');

Route::get('/tessera/{numeroTessera}', [TesseraVerificaController::class, 'show'])->middleware('throttle:30,1')->name('tessera.verifica');

Route::get('/privacy-policy', function () {
    return view('privacy');
})->name('privacy');

Route::get('/attesa-approvazione', function () {
    // Chi ha già l'accesso non ha nulla da aspettare.
    return auth()->user()->haAccessoSito()
        ? redirect()->route('dashboard')
        : view('attesa-approvazione');
})->middleware('auth')->name('attesa-approvazione');

Route::middleware(['auth'])->group(function () {
    // Ritorno da PayPal dopo il pagamento della quota di tessera.
    Route::get('/richiesta-tessera/pagamento', [PagamentoTesseraController::class, 'ritorno'])
        ->middleware('throttle:10,1')
        ->name('tessera.pagamento.ritorno');

    // Chi ha una richiesta di tessera aperta può cambiare il modo di pagamento.
    Route::post('/richiesta-tessera/metodo', [PagamentoTesseraController::class, 'metodo'])
        ->middleware('throttle:10,1')
        ->name('tessera.metodo');

    // "Ho fatto il bonifico": avvisa gli amministratori di controllare l'accredito.
    Route::post('/richiesta-tessera/bonifico-effettuato', [PagamentoTesseraController::class, 'bonificoEffettuato'])
        ->middleware('throttle:10,1')
        ->name('tessera.bonifico');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Utenti con account approvato (iscritti e soci).
Route::middleware(['auth', 'socio.attivo'])->group(function () {
    // "La mia area" e "Il mio account" sono una pagina sola: il vecchio indirizzo ci porta lì
    // (gli avvisi da mostrare restano, anche dopo il passaggio).
    Route::get('/dashboard', function () {
        session()->reflash();

        return redirect()->route('account.show');
    })->name('dashboard');

    Route::get('/account', [AccountController::class, 'show'])->name('account.show');

    // Etichette dei libri da stampare (solo amministratori: il controllo è nel controller).
    Route::get('/pannello/etichette-libri', EtichetteLibriController::class)->name('pannello.etichette-libri');

    // Iniziative in convenzione in PDF (viaggi, offerte...) e segnalazioni pubblicate
    // dagli amministratori: solo per chi ha un account approvato.
    Route::get('/iniziative', [IniziativeController::class, 'index'])->name('iniziative.index');
    Route::get('/iniziative/{offerta}', [IniziativeController::class, 'show'])->whereNumber('offerta')->name('iniziative.show');
    Route::get('/iniziative/{offerta}/pdf', [IniziativeController::class, 'pdf'])
        ->whereNumber('offerta')
        ->middleware('throttle:60,1')
        ->name('iniziative.pdf');
    Route::get('/segnalazioni', [SegnalazioniPubblicheController::class, 'index'])->name('segnalazioni.pubbliche');
    Route::get('/segnalazioni/{segnalazione}/allegato', [SegnalazioniPubblicheController::class, 'allegato'])
        ->whereNumber('segnalazione')
        ->middleware('throttle:30,1')
        ->name('segnalazioni.allegato');

    // Catalogo della libreria: visibile a iscritti e soci, non agli ospiti.
    Route::prefix('libreria')->name('libreria.')->group(function () {
        Route::get('/', [LibreriaController::class, 'index'])->name('index');
        Route::get('/prestiti', [LibreriaController::class, 'mieiPrestiti'])->middleware('socio.tessera')->name('prestiti');
        Route::get('/{libro}', [LibreriaController::class, 'show'])->whereNumber('libro')->name('show');
        Route::post('/{libro}/prestito', [LibreriaController::class, 'presta'])
            ->middleware(['socio.tessera', 'throttle:10,1'])
            ->whereNumber('libro')
            ->name('prestito');
        Route::post('/prenotazioni/{prestito}/annulla', [LibreriaController::class, 'annullaPrenotazione'])
            ->middleware(['socio.tessera', 'throttle:10,1'])
            ->whereNumber('prestito')
            ->name('prenotazione.annulla');
    });

    // Iscrizione a un'attività (torneo, gita, uscita...): chi ha un account
    // approvato si iscrive da solo, in automatico, senza conferma dell'amministratore.
    Route::post('/attivita/{slug}/partecipa', [AttivitaController::class, 'partecipa'])
        ->middleware('throttle:20,1')
        ->name('attivita.partecipa');
    // Documenti allegati alle attività (PDF, Word): solo per chi ha un account approvato.
    Route::get('/attivita/{slug}/allegati/{allegato}', [AllegatoAttivitaController::class, 'download'])
        ->whereNumber('allegato')
        ->middleware('throttle:60,1')
        ->name('attivita.allegato');

    Route::put('/attivita/{slug}/risposte', [AttivitaController::class, 'aggiornaRisposte'])
        ->middleware('throttle:20,1')
        ->name('attivita.risposte');
    Route::delete('/attivita/{slug}/partecipa', [AttivitaController::class, 'annullaPartecipazione'])
        ->middleware('throttle:20,1')
        ->name('attivita.annulla');

    // Pagamento della quota dell'attività: modo scelto (contanti, bonifico, PayPal),
    // "ho fatto il bonifico" e ritorno da PayPal.
    Route::post('/attivita/{slug}/pagamento/metodo', [PagamentoAttivitaController::class, 'metodo'])
        ->middleware('throttle:20,1')
        ->name('attivita.pagamento.metodo');
    Route::post('/attivita/{slug}/pagamento/bonifico', [PagamentoAttivitaController::class, 'bonificoEffettuato'])
        ->middleware('throttle:10,1')
        ->name('attivita.pagamento.bonifico');
    Route::get('/attivita/{slug}/pagamento/ritorno', [PagamentoAttivitaController::class, 'ritorno'])
        ->middleware('throttle:10,1')
        ->name('attivita.pagamento.ritorno');

    // Un iscritto può chiedere la tessera di socio.
    Route::get('/diventa-socio', [RichiestaSocioController::class, 'show'])->name('socio.richiesta');
    Route::post('/diventa-socio', [RichiestaSocioController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('socio.richiesta.invia');
});

// Soci CRAL con tessera.
Route::middleware(['auth', 'socio.attivo', 'socio.tessera'])->group(function () {
    Route::get('/account/tessera.jpg', [AccountController::class, 'tessera'])->name('account.tessera');

    Route::get('/documenti', [DocumentoController::class, 'index'])->name('documenti.index');
    Route::get('/documenti/{documento}/scarica', [DocumentoController::class, 'download'])->name('documenti.download');

});

require __DIR__.'/auth.php';
