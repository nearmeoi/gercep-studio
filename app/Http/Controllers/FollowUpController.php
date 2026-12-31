<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFollowUpRequest;
use App\Models\Client;
use App\Models\FollowUp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FollowUpController extends Controller
{
    public function store(StoreFollowUpRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $request->validated();
        $isClosed = in_array($data['status'], Client::CLOSED_STATUSES, true);

        DB::transaction(function () use ($client, $data, $isClosed) {
            FollowUp::create([
                'client_id' => $client->id,
                'user_id' => auth()->id(),
                'follow_up_date' => $data['follow_up_date'],
                'note' => $data['note'],
                'next_follow_up_date' => $isClosed ? null : ($data['next_follow_up_date'] ?? null),
                'status' => $data['status'],
            ]);

            $client->update([
                'status' => $data['status'],
                'next_follow_up_date' => $isClosed ? null : ($data['next_follow_up_date'] ?? null),
            ]);
        });

        $message = $data['status'] === Client::STATUS_DEAL
            ? 'Follow-up tersimpan. Status klien kini Deal — buat proyek untuk mulai mengeksekusi.'
            : 'Follow-up berhasil ditambahkan.';

        return redirect()->route('clients.show', $client)->with('success', $message)
            ->with('celebrate', $client->wasChanged('status') && $client->status === Client::STATUS_DEAL);
    }
}
