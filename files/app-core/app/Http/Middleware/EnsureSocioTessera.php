<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lascia passare solo i soci CRAL con tessera (e l'amministratore). Gli
 * iscritti al sito vengono riportati alla loro area con un avviso chiaro.
 */
class EnsureSocioTessera
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSocioCral()) {
            $avviso = $user?->tesseraInAttesaPagamento()
                ? 'La tua tessera si attiva appena verifichiamo il pagamento della quota: poi potrai usare questa sezione.'
                : 'Questa sezione è riservata ai soci CRAL con tessera.';

            return redirect()->route('account.show')->with('avviso', $avviso);
        }

        return $next($request);
    }
}
