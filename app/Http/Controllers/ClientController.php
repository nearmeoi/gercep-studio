<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Client::class);

        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), array_keys(Client::STATUSES), true)
            ? $request->query('status')
            : null;
        $source = in_array($request->query('source'), array_keys(Client::SOURCES), true)
            ? $request->query('source')
            : null;
        $overdue = $request->boolean('overdue');

        $clients = Client::query()
            ->with('latestFollowUp')
            ->withCount(['projects' => fn ($query) => $query->visibleTo($request->user())])
            ->search($q)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($source, fn ($query) => $query->where('source', $source))
            ->when($overdue, fn ($query) => $query->overdueFollowUp())
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('clients.index', compact('clients', 'q', 'status', 'source', 'overdue'));
    }

    public function create(): View
    {
        $this->authorize('create', Client::class);

        return view('clients.create', [
            'client' => new Client([
                'source' => Client::SOURCE_DIRECT,
                'status' => Client::STATUS_BARU,
                'commission_rate' => 10,
                'commission_status' => Client::COMMISSION_BELUM,
            ]),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $data = $this->normalizeCommissionData($request->validated());
        $data['created_by'] = $request->user()->id;

        $client = Client::create($data);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Klien berhasil ditambahkan.');
    }

    public function show(Request $request, Client $client): View
    {
        $this->authorize('view', $client);

        $user = $request->user();
        $hasConvertedProject = $client->convertedProject()->exists();

        $client->load([
            'followUps.user',
            'latestFollowUp',
            'convertedProject' => fn ($query) => $query->visibleTo($user),
            'projects' => fn ($query) => $query
                ->visibleTo($user)
                ->withCount([
                    'tasks',
                    'tasks as done_tasks_count' => fn ($taskQuery) => $taskQuery->where('status', 'done'),
                ]),
        ]);

        return view('clients.show', compact('client', 'hasConvertedProject'));
    }

    public function edit(Request $request, Client $client): View
    {
        $this->authorize('update', $client);

        $hasConvertedProject = $client->convertedProject()->exists();
        $client->load([
            'convertedProject' => fn ($query) => $query->visibleTo($request->user()),
        ]);

        return view('clients.edit', compact('client', 'hasConvertedProject'));
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $this->normalizeCommissionData($request->validated());
        $client->update($data);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Data klien berhasil diperbarui.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        if ($client->projects()->exists()) {
            return back()->with('error', 'Klien masih memiliki proyek terhubung. Hapus atau pindahkan proyek terlebih dahulu.');
        }

        DB::transaction(fn () => $client->delete());

        return redirect()->route('clients.index')
            ->with('success', 'Klien berhasil dihapus.');
    }

    private function normalizeCommissionData(array $data): array
    {
        if ($data['source'] === Client::SOURCE_REFERRAL) {
            $data['commission_rate'] = $data['commission_rate'] ?? 10;
            $data['commission_status'] = $data['commission_status'] ?? Client::COMMISSION_BELUM;
        } else {
            $data['referred_by'] = null;
            $data['commission_eligible_to'] = null;
            $data['commission_rate'] = null;
            $data['commission_status'] = null;
        }

        return $data;
    }
}
