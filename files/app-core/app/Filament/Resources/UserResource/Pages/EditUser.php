<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Mail\TesseraApprovata;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** Il socio aveva già una tessera valida prima di questo salvataggio? */
    private bool $tesseraGiaValida = false;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->tesseraGiaValida = $this->record->isSocioCral();
    }

    /**
     * Quando la quota di un socio viene segnata come incassata la tessera diventa
     * visibile: gli arriva anche via email, come succede accettando una richiesta.
     */
    protected function afterSave(): void
    {
        $socio = $this->record->refresh();

        if ($this->tesseraGiaValida || $socio->isAdmin() || ! $socio->isSocioCral()) {
            return;
        }

        try {
            Mail::to($socio->email)->send(new TesseraApprovata($socio));
            Notification::make()->success()->title('Tessera attivata')->body("Abbiamo mandato la tessera a {$socio->email}.")->send();
        } catch (\Throwable $e) {
            Log::warning('Invio della tessera non riuscito: '.$e->getMessage());
            Notification::make()->warning()->title('Tessera attivata, email non partita')->body("Avvisa tu {$socio->email}: la tessera è nella sua area del sito.")->persistent()->send();
        }
    }
}
