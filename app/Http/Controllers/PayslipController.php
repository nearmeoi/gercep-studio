<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayslipController extends Controller
{
    /** Pemilik hanya melihat slip yang sudah dibayar; tim keuangan melihat semuanya. */
    public function __invoke(Request $request, PayrollItem $item): View
    {
        $user = $request->user();
        $item->load(['run', 'user']);

        abort_unless($user->isFinanceTeam() || ($item->user_id === $user->id && ! $item->run->isDraft()), 403);

        return view('finance.payroll.slip', [
            'item' => $item,
            'company' => Setting::values(),
            'back' => $item->user_id === $user->id && ! $user->isFinanceTeam() ? route('profile.show') : route('finance.payroll.show', $item->run),
        ]);
    }
}
