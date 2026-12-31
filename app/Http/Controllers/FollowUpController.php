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
            $followUp = $client->followUps()->create([
                'user_id' => $request->user()->id,
                'follow_up_date' => $data['follow_up_date'],
                'note' => $data['note'],
                'status' => $client->status,
            ]);

            $client->interest = $data['interest'] ?? $client->interest;
            $client->next_follow_up_date = $data['next_follow_up_date'] ?? null;
            $client->syncStatus();

            $followUp->update($client->only(['interest', 'status', 'next_follow_up_date']));
        });

        return redirect()->route('clients.show', $client)->with('success', $client->next_follow_up_date
            ? 'Tercatat. Diingatkan lagi '.$client->next_follow_up_date->translatedFormat('l, d F').'.'
            : 'Tercatat di riwayat klien.');
    }
}
