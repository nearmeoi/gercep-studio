<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Relation;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

    public function create(Request $request): View
    {
        $this->authorize('create', Client::class);

        $source = in_array($request->query('source'), array_keys(Client::SOURCES), true)
            ? $request->query('source')
            : Client::SOURCE_DIRECT;

        $relationId = (int) $request->query('relation_id') ?: null;
        $relation = $relationId ? Relation::query()->find($relationId) : null;

        return view('clients.create', [
            'client' => new Client([
                'source' => $source,
                'status' => Client::STATUS_BARU,
                'relation_id' => $relation?->id,
                'referred_by' => $source === Client::SOURCE_REFERRAL ? $relation?->full_name : null,
                'commission_eligible_to' => $source === Client::SOURCE_REFERRAL ? $relation?->full_name : null,
                'commission_rate' => 10,
                'commission_status' => Client::COMMISSION_BELUM,
            ]),
            'relations' => $this->relationOptions(),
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
            'relation:id,relation_code,full_name,company',
            'followUps.user',
            'latestFollowUp',
            'quotes',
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

        return view('clients.edit', [
            'client' => $client,
            'hasConvertedProject' => $hasConvertedProject,
            'relations' => $this->relationOptions(),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $data = $this->normalizeCommissionData($request->validated(), $client);

        if ($data['source'] === Client::SOURCE_DIRECT && $client->commissionEntries()->exists()) {
            throw ValidationException::withMessages(['source' => 'Komisi klien ini sudah pernah dibayar, jadi sumbernya tidak bisa diubah menjadi Direct.']);
        }

        if ($client->commission_proof_path && $data['source'] === Client::SOURCE_DIRECT) {
            PrivateStorage::disk()->delete($client->commission_proof_path);
        }

        $client->update($data);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Data klien berhasil diperbarui.')
            ->with('celebrate', $client->wasChanged('status') && $client->status === Client::STATUS_DEAL);
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        if ($client->projects()->exists()) {
            return back()->with('error', 'Klien masih memiliki proyek terhubung. Hapus atau pindahkan proyek terlebih dahulu.');
        }

        if ($client->commissionEntries()->exists()) {
            return back()->with('error', 'Komisi klien ini sudah tercatat di keuangan, jadi datanya perlu disimpan.');
        }

        if ($client->quotes()->exists() || $client->invoices()->exists()) {
            return back()->with('error', 'Klien masih memiliki penawaran atau tagihan, jadi riwayatnya perlu disimpan. Tandai klien sebagai Gagal bila sudah tidak aktif.');
        }

        DB::transaction(fn () => $client->delete());

        return redirect()->route('clients.index')
            ->with('success', 'Klien berhasil dihapus.');
    }

    private function normalizeCommissionData(array $data, ?Client $client = null): array
    {
        if ($data['source'] === Client::SOURCE_REFERRAL) {
            $data['commission_rate'] = $data['commission_rate'] ?? 10;
            // Status bayar hanya diubah dari halaman Komisi referral.
            $data['commission_status'] = $client?->commission_status ?? Client::COMMISSION_BELUM;
        } else {
            $data['relation_id'] = null;
            $data['referral_code'] = null;
            $data['referred_by'] = null;
            $data['commission_eligible_to'] = null;
            $data['commission_rate'] = null;
            $data['commission_status'] = null;
            $data['commission_paid_date'] = null;
            $data['commission_proof_path'] = null;
        }

        return $data;
    }

    private function relationOptions()
    {
        return Relation::query()
            ->orderBy('full_name')
            ->get(['id', 'relation_code', 'full_name', 'company']);
    }
}
