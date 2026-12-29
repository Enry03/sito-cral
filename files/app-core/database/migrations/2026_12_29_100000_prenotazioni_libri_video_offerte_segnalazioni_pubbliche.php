<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * - Prestiti: il socio prenota dal sito, il CRAL consegna (stato "prenotato" → "in_corso");
 *   si ricorda quando è stato mandato l'ultimo sollecito.
 * - Galleria: oltre alle foto, video caricati (già compressi) o link YouTube.
 * - Home: offerte in convenzione in PDF (es. viaggi delle agenzie) e segnalazioni
 *   scelte dagli amministratori da mostrare agli iscritti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestiti', function (Blueprint $table) {
            // Da enum a testo: si aggiunge lo stato "prenotato".
            $table->string('stato', 20)->default('in_corso')->change();
            $table->timestamp('prenotato_il')->nullable()->after('stato');
            $table->timestamp('sollecito_il')->nullable()->after('restituito_il');
        });

        Schema::table('foto', function (Blueprint $table) {
            $table->string('tipo', 10)->default('foto')->after('id')->index();
            $table->string('video')->nullable()->after('percorso');
            $table->string('youtube_id', 20)->nullable()->after('video');
            $table->unsignedInteger('durata')->nullable()->after('youtube_id');
        });

        Schema::create('offerte', function (Blueprint $table) {
            $table->id();
            $table->string('titolo');
            $table->string('proponente')->nullable();
            $table->text('descrizione')->nullable();
            $table->string('pdf');
            $table->string('pdf_nome')->nullable();
            $table->unsignedInteger('pdf_byte')->nullable();
            $table->unsignedSmallInteger('pagine')->nullable();
            $table->string('anteprima')->nullable(); // immagine della prima pagina, per la home
            $table->date('valida_fino')->nullable()->index();
            $table->boolean('pubblicata')->default(true)->index();
            $table->unsignedInteger('ordine')->default(0);
            $table->timestamps();
        });

        Schema::table('segnalazioni', function (Blueprint $table) {
            $table->boolean('pubblicata')->default(false)->after('stato')->index();
            $table->string('titolo_pubblico')->nullable()->after('pubblicata');
            $table->text('testo_pubblico')->nullable()->after('titolo_pubblico');
            $table->string('link_pubblico')->nullable()->after('testo_pubblico');
            $table->boolean('allegato_pubblico')->default(false)->after('link_pubblico');
            $table->date('pubblica_fino')->nullable()->after('allegato_pubblico');
            $table->timestamp('pubblicata_il')->nullable()->after('pubblica_fino');
        });
    }

    public function down(): void
    {
        Schema::table('segnalazioni', function (Blueprint $table) {
            $table->dropIndex(['pubblicata']);
            $table->dropColumn(['pubblicata', 'titolo_pubblico', 'testo_pubblico', 'link_pubblico', 'allegato_pubblico', 'pubblica_fino', 'pubblicata_il']);
        });

        Schema::dropIfExists('offerte');

        Schema::table('foto', function (Blueprint $table) {
            $table->dropIndex(['tipo']);
            $table->dropColumn(['tipo', 'video', 'youtube_id', 'durata']);
        });

        Schema::table('prestiti', function (Blueprint $table) {
            $table->dropColumn(['prenotato_il', 'sollecito_il']);
        });
    }
};
