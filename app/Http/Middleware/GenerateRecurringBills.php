<?php

namespace App\Http\Middleware;

use App\Models\RecurringExpense;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server produksi belum tentu menjalankan scheduler, jadi tagihan rutin juga
 * dibuat saat tim keuangan membuka modulnya.
 */
class GenerateRecurringBills
{
    public function handle(Request $request, Closure $next): Response
    {
        RecurringExpense::generateDueBills();

        return $next($request);
    }
}
