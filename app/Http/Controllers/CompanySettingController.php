<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySettingController extends Controller
{
    public function edit(): View
    {
        return view('company.settings', ['settings' => Setting::values()]);
    }

    public function update(Request $request): RedirectResponse
    {
        Setting::write($request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'company_email' => ['nullable', 'email', 'max:160'],
            'company_tax_id' => ['nullable', 'string', 'max:40'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'invoice_due_days' => ['required', 'integer', 'between:0,365'],
            'contract_terms' => ['nullable', 'string', 'max:10000'],
            'leave_quota' => ['sometimes', 'required', 'integer', 'between:0,365'],
        ]));

        return back()->with('success', 'Pengaturan perusahaan berhasil disimpan.');
    }
}
