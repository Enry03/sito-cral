<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\DatiAzienda;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'numero_tessera',
        'ruolo',
        'stato_iscrizione',
        'richiede_tessera',
        'metodo_pagamento',
        'paypal_txn_id',
        'quota_pagata',
        'quota_pagata_il',
        'pagamento_dichiarato_il',
        'richiesta_il',
        'telefono',
        'data_nascita',
        'codice_fiscale',
        'indirizzo',
        'foto_profilo',
        'data_iscrizione',
        'data_scadenza_quota',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'data_nascita' => 'date',
            'data_iscrizione' => 'date',
            'data_scadenza_quota' => 'date',
            'richiede_tessera' => 'boolean',
            'quota_pagata' => 'boolean',
            'quota_pagata_il' => 'datetime',
            'pagamento_dichiarato_il' => 'datetime',
            'richiesta_il' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            // La tessera spetta ai soci CRAL approvati e agli amministratori: si genera quando un
            // account diventa "socio" e "attivo" (sia per una nuova iscrizione
            // approvata, sia per un iscritto promosso a socio) e non ce l'ha ancora.
            // Gli amministratori sono anche soci: hanno la loro tessera come tutti gli altri.
            $haDirittoAllaTessera = ($user->ruolo === 'socio' && $user->stato_iscrizione === 'attivo') || $user->ruolo === 'admin';

            if ($haDirittoAllaTessera && empty($user->numero_tessera)) {
                $user->numero_tessera = static::prossimoNumeroTessera();

                if (empty($user->data_iscrizione)) {
                    $user->data_iscrizione = now();
                }
            }

            // Una richiesta di tessera si chiude quando l'iscritto diventa socio.
            if ($user->ruolo !== 'iscritto' && $user->richiede_tessera) {
                $user->richiede_tessera = false;
            }
        });
    }

    /**
     * Prossimo numero progressivo nel formato CRAL-0001. È solo un suggerimento:
     * l'amministratore può assegnare un numero diverso quando approva la tessera.
     */
    public static function prossimoNumeroTessera(): string
    {
        $ultimo = static::whereNotNull('numero_tessera')
            ->pluck('numero_tessera')
            ->map(fn ($valore) => preg_match('/^CRAL-(\d+)$/', $valore, $m) ? (int) $m[1] : 0)
            ->max();

        return 'CRAL-'.str_pad(((int) $ultimo) + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Richieste da gestire: nuove iscrizioni in attesa e iscritti al sito che
     * hanno chiesto la tessera.
     */
    public function scopeRichiesteInSospeso($query)
    {
        return $query->where(function ($q) {
            $q->where('stato_iscrizione', 'in_attesa')
                ->orWhere(fn ($q) => $q->where('stato_iscrizione', 'attivo')
                    ->where('ruolo', 'iscritto')
                    ->where('richiede_tessera', true));
        })->where('ruolo', '!=', 'admin');
    }

    /**
     * Chi sta chiedendo la tessera di socio: una nuova iscrizione come socio in
     * attesa, oppure un iscritto al sito che l'ha richiesta.
     */
    public function scopeChiedonoTessera($query)
    {
        return $query->where(function ($q) {
            $q->where(fn ($q) => $q->where('stato_iscrizione', 'in_attesa')->where('ruolo', 'socio'))
                ->orWhere(fn ($q) => $q->where('stato_iscrizione', 'attivo')->where('ruolo', 'iscritto')->where('richiede_tessera', true));
        });
    }

    /**
     * socio   = nuova iscrizione come socio CRAL (con tessera)
     * upgrade = un iscritto al sito che chiede la tessera
     * sito    = iscrizione al solo sito
     * null    = nessuna richiesta da gestire
     */
    public function tipoRichiesta(): ?string
    {
        if ($this->isAdmin()) {
            return null;
        }

        if ($this->stato_iscrizione === 'in_attesa') {
            return $this->ruolo === 'socio' ? 'socio' : 'sito';
        }

        if ($this->stato_iscrizione === 'attivo' && $this->ruolo === 'iscritto' && $this->richiede_tessera) {
            return 'upgrade';
        }

        return null;
    }

    public function richiestaLabel(): ?string
    {
        return match ($this->tipoRichiesta()) {
            'socio' => 'Diventare socio CRAL',
            'upgrade' => 'Diventare socio (già iscritto)',
            'sito' => 'Iscrizione al sito',
            default => null,
        };
    }

    /**
     * Vero se la richiesta riguarda la tessera di socio (nuova o da iscritto).
     */
    public function chiedeTessera(): bool
    {
        return in_array($this->tipoRichiesta(), ['socio', 'upgrade'], true);
    }

    /**
     * Il pagamento della quota è possibile solo per chi ha una richiesta di
     * tessera aperta e non ha ancora pagato o dichiarato il pagamento.
     */
    public function puoPagareTessera(): bool
    {
        return $this->chiedeTessera() && ! $this->quota_pagata && $this->pagamento_dichiarato_il === null;
    }

    public static function quotaTessera(): float
    {
        return app(DatiAzienda::class)->quotaTessera();
    }

    /**
     * Modi con cui si può pagare la quota di tessera.
     *
     * @return array<string, string>
     */
    public static function metodiPagamento(): array
    {
        return [
            'contanti' => 'Paga in azienda in contanti',
            'bonifico' => 'Paga tramite bonifico',
            'paypal' => 'Paga con PayPal',
        ];
    }

    public static function paypalAttivo(): bool
    {
        return filled(app(DatiAzienda::class)->paypalEmail()) && self::quotaTessera() > 0;
    }

    /**
     * Il bonifico si può scegliere solo quando l'amministratore ha inserito i dati
     * del conto (pannello → Dati dell'azienda): altrimenti non ci sarebbe nulla da mostrare.
     */
    public static function bonificoAttivo(): bool
    {
        return app(DatiAzienda::class)->bonificoAttivo();
    }

    /**
     * Modi di pagamento che si possono scegliere adesso.
     *
     * @return array<int, string>
     */
    public static function metodiAmmessi(): array
    {
        return array_values(array_filter(
            array_keys(self::metodiPagamento()),
            fn (string $metodo) => match ($metodo) {
                'bonifico' => self::bonificoAttivo(),
                'paypal' => self::paypalAttivo(),
                default => true,
            },
        ));
    }

    /**
     * Foto e album sono per chi ha un account approvato (iscritti al sito, soci
     * CRAL e amministratori). Gli ospiti, e chi è ancora in attesa di approvazione,
     * vedono solo anteprime sfocate.
     */
    public function puoVedereFoto(): bool
    {
        return $this->haAccessoSito();
    }

    public const PAGAMENTO_PAGATA = 'Pagata';

    public const PAGAMENTO_IN_ELABORAZIONE = 'In elaborazione';

    public const PAGAMENTO_DA_PAGARE = 'Da pagare';

    public const PAGAMENTO_NON_REGISTRATA = 'Non registrata';

    /**
     * Stato della quota di tessera per gli elenchi del pannello:
     *
     * - Pagata: la quota è stata incassata (PayPal l'ha confermata, o l'ha segnata un amministratore);
     * - In elaborazione: la persona dice di aver pagato (bonifico o PayPal) ma l'incasso non è ancora verificato;
     * - Da pagare: richiesta di tessera aperta, nessun pagamento;
     * - Non registrata: socio già approvato per cui non risulta l'incasso (es. iscritto prima di questa funzione);
     * - null: non riguarda questa persona (iscritti al solo sito, amministratori).
     */
    public function statoPagamentoQuota(): ?string
    {
        if ($this->isAdmin()) {
            return null;
        }

        // Chi chiede la tessera, o è già socio (accettato anche prima del pagamento).
        if ($this->chiedeTessera() || $this->tesseraInAttesaPagamento()) {
            return match (true) {
                (bool) $this->quota_pagata => self::PAGAMENTO_PAGATA,
                $this->pagamento_dichiarato_il !== null => self::PAGAMENTO_IN_ELABORAZIONE,
                default => self::PAGAMENTO_DA_PAGARE,
            };
        }

        if ($this->ruolo === 'socio' && in_array($this->stato_iscrizione, ['attivo', 'sospeso', 'scaduto'], true)) {
            return $this->quota_pagata ? self::PAGAMENTO_PAGATA : self::PAGAMENTO_NON_REGISTRATA;
        }

        return null;
    }

    public function metodoPagamentoLabel(): ?string
    {
        return self::metodiPagamento()[$this->metodo_pagamento] ?? null;
    }

    /**
     * Il pagamento è arrivato davvero: PayPal lo ha confermato con la notifica
     * automatica (diverso dal semplice "sono tornato sul sito dopo aver pagato").
     */
    public function pagatoConPaypal(): bool
    {
        return filled($this->paypal_txn_id);
    }

    /**
     * Dati per il pulsante "Paga con PayPal" della quota di tessera. Restituisce
     * null finché non sono impostati l'indirizzo PayPal e l'importo (vedi
     * config/cral.php): in quel caso la pagina mostra il pulsante disattivato.
     *
     * @return array{action: string, campi: array<string, string>}|null
     */
    public function datiPaypalTessera(): ?array
    {
        if (! $this->puoPagareTessera() || ! self::paypalAttivo()) {
            return null;
        }

        $host = config('cral.paypal.sandbox') ? 'www.sandbox.paypal.com' : 'www.paypal.com';

        return [
            'action' => "https://{$host}/cgi-bin/webscr",
            'campi' => [
                'cmd' => '_xclick',
                'business' => (string) app(DatiAzienda::class)->paypalEmail(),
                'item_name' => 'CRAL - Quota tessera socio',
                'amount' => number_format(self::quotaTessera(), 2, '.', ''),
                'currency_code' => (string) config('cral.paypal.valuta'),
                'custom' => 'tessera-'.$this->id,
                'no_shipping' => '1',
                'return' => route('tessera.pagamento.ritorno'),
                'notify_url' => route('paypal.ipn'),
                'cancel_return' => route($this->ruolo === 'socio' ? 'attesa-approvazione' : 'socio.richiesta'),
                'charset' => 'utf-8',
            ],
        ];
    }

    public function isAdmin(): bool
    {
        return $this->ruolo === 'admin';
    }

    public function isAttivo(): bool
    {
        return $this->stato_iscrizione === 'attivo';
    }

    /**
     * Socio CRAL: ha la tessera (account "socio" approvato) e la quota risulta
     * incassata. Finché il pagamento non è verificato la tessera non compare e non
     * vale. L'amministratore ha sempre gli stessi accessi.
     */
    public function isSocioCral(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->ruolo === 'socio' && $this->isAttivo() && ! empty($this->numero_tessera) && (bool) $this->quota_pagata;
    }

    /**
     * Socio approvato per cui la quota non risulta ancora incassata: la tessera
     * resta nascosta finché un amministratore non verifica il pagamento.
     */
    public function tesseraInAttesaPagamento(): bool
    {
        return $this->ruolo === 'socio' && $this->isAttivo() && ! $this->quota_pagata;
    }

    /**
     * Iscritto al sito: account approvato dall'amministratore ma senza tessera.
     */
    public function isIscrittoSito(): bool
    {
        return $this->ruolo === 'iscritto' && $this->isAttivo();
    }

    /**
     * Può entrare nell'area utente (account approvato, oppure amministratore).
     */
    public function haAccessoSito(): bool
    {
        return $this->isAdmin() || $this->isAttivo();
    }

    /**
     * Livello di accesso: admin | socio | iscritto | in_attesa.
     */
    public function livello(): string
    {
        return match (true) {
            $this->isAdmin() => 'admin',
            $this->isSocioCral() => 'socio',
            $this->isIscrittoSito() => 'iscritto',
            default => 'in_attesa',
        };
    }

    public function iscrizioniAttivita()
    {
        return $this->hasMany(IscrizioneAttivita::class);
    }

    public function prestiti()
    {
        return $this->hasMany(Prestito::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    public function documentiCaricati()
    {
        return $this->hasMany(Documento::class, 'caricato_da');
    }
}
