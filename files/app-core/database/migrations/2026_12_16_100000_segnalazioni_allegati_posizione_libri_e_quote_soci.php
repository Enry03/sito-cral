<?php

use App\Support\HtmlSicuro;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Segnalazioni al CRAL (anche dagli ospiti), con allegato facoltativo.
 * - File (PDF/Word) allegati alle attività.
 * - Libri: "posizione", l'identificativo CRAL scritto sul libro.
 * - Soci attuali: la quota risulta pagata, così la tessera resta visibile (da ora la
 *   tessera compare solo dopo il pagamento verificato).
 * - Descrizioni delle convenzioni scritte come testo semplice: diventano paragrafi
 *   per il nuovo editor, senza perdere gli a capo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('segnalazioni')) {
            Schema::create('segnalazioni', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nome');
                $table->string('email');
                $table->string('categoria', 30)->index();
                $table->foreignId('convenzione_id')->nullable()->constrained('convenzioni')->nullOnDelete();
                $table->foreignId('attivita_id')->nullable()->constrained('attivita')->nullOnDelete();
                $table->string('riferimento')->nullable();
                $table->text('messaggio');
                $table->string('allegato')->nullable();
                $table->string('allegato_nome')->nullable();
                $table->string('stato', 20)->default('nuova')->index();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('allegati_attivita')) {
            Schema::create('allegati_attivita', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attivita_id')->constrained('attivita')->cascadeOnDelete();
                $table->string('titolo');
                $table->string('file');
                $table->string('nome_originale')->nullable();
                $table->unsignedInteger('ordine')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('libri', 'posizione')) {
            Schema::table('libri', function (Blueprint $table) {
                $table->string('posizione', 50)->nullable()->unique()->after('codice');
            });
        }

        DB::table('users')
            ->where('ruolo', 'socio')
            ->whereIn('stato_iscrizione', ['attivo', 'sospeso', 'scaduto'])
            ->where(fn ($q) => $q->where('quota_pagata', false)->orWhereNull('quota_pagata'))
            ->update(['quota_pagata' => true]);

        DB::table('convenzioni')->whereNotNull('descrizione')->orderBy('id')->each(function ($riga) {
            if (trim((string) $riga->descrizione) !== '' && ! HtmlSicuro::sembraHtml($riga->descrizione)) {
                DB::table('convenzioni')->where('id', $riga->id)->update([
                    'descrizione' => HtmlSicuro::daTestoSemplice($riga->descrizione),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segnalazioni');
        Schema::dropIfExists('allegati_attivita');

        if (Schema::hasColumn('libri', 'posizione')) {
            Schema::table('libri', function (Blueprint $table) {
                $table->dropUnique(['posizione']);
                $table->dropColumn('posizione');
            });
        }
    }
};
