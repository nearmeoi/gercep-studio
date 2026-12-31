<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    /** SPK memuat bayaran, jadi hanya penerimanya dan tim keuangan yang bisa membuka. */
    public function __invoke(Request $request, WorkOrder $workOrder): View
    {
        abort_unless($request->user()->isFinanceTeam() || $workOrder->user_id === $request->user()->id, 403);

        return view('projects.work-order', [
            'order' => $workOrder->load(['project.client', 'project.manager', 'user', 'signer']),
            'company' => Setting::values(),
        ]);
    }
}
