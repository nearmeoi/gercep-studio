<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\FinanceAccount;
use App\Models\Invoice;
use App\Services\FinanceService;
use Illuminate\View\View;

class FinanceDashboardController extends Controller
{
    public function __invoke(FinanceService $finance): View
    {
        return view('finance.index', [
            'monthly' => $finance->monthlySeries(6),
            'accounts' => FinanceAccount::active()->withBalance()->orderBy('name')->get(),
            'dueBills' => Bill::unpaid()->orderBy('due_date')->limit(4)->get(),
            'unpaidInvoices' => Invoice::unpaid()->with('client:id,name,company')->orderBy('due_date')->limit(4)->get(),
        ]);
    }
}
