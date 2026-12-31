<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFollowUpRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FollowUpController extends Controller
{
    public function store(StoreFollowUpRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $request->validated();

        DB::transaction(function () use ($request, $client, $data): void {
            $client->recordFollowUp($request->user(), $data['note'], $data['interest'] ?? null, $data['next_follow_up_date'] ?? null, $data['follow_up_date']);
        });

        return redirect()->route('clients.show', $client)->with('success', $client->next_follow_up_date
            ? 'Tercatat. Diingatkan lagi '.$client->next_follow_up_date->translatedFormat('l, d F').'.'
            : 'Tercatat di riwayat klien.');
    }
}
