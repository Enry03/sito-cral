<?php

namespace App\Http\Controllers;

use App\Models\Attivita;
use App\Models\Offerta;
use App\Models\Segnalazione;

class HomeController extends Controller
{
    public function index()
    {
        $prossimeAttivita = Attivita::where('pubblicata', true)
            ->inProgramma()
            ->get()
            ->sortBy(fn (Attivita $a) => $a->dataOrdinamento()?->timestamp ?? PHP_INT_MAX)
            ->take(3)
            ->values();

        $attivitaRecenti = Attivita::where('pubblicata', true)
            ->orderByDesc('data_ultima')
            ->orderByDesc('data_evento')
            ->take(8)
            ->get();

        // Iniziative in PDF e segnalazioni pubblicate: solo per chi ha un account approvato.
        $accesso = (bool) auth()->user()?->haAccessoSito();
        $offerte = $accesso ? Offerta::visibili()->take(12)->get() : collect();
        $segnalazioni = $accesso ? Segnalazione::pubblicate()->take(3)->get() : collect();

        return view('home', compact('prossimeAttivita', 'attivitaRecenti', 'offerte', 'segnalazioni'));
    }
}
