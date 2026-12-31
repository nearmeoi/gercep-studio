<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Project;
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
        $group = array_key_exists((string) $request->query('kelompok'), Client::GROUPS) ? $request->query('kelompok') : null;
        $interest = array_key_exists((string) $request->query('interest'), Client::INTERESTS) ? $request->query('interest') : null;
        $source = in_array($request->query('source'), array_keys(Client::SOURCES), true)
            ? $request->query('source')
            : null;
        $overdue = $request->boolean('overdue');

        $clients = Client::query()
            ->with('latestFollowUp.user:id,name')
            ->withSalesCounts()
            ->search($q)
            ->when($group, fn ($query) => $query->inGroup($group))
            ->when($interest, fn ($query) => $query->where('interest', $interest))
            ->when($source, fn ($query) => $query->where('source', $source))
            ->when($overdue, fn ($query) => $query->overdueFollowUp())
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        $counts = collect(Client::GROUPS)->map(fn (string $label, string $key): int => Client::query()->inGroup($key)->count());

        return view('clients.index', compact('clients', 'counts', 'q', 'group', 'interest', 'source', 'overdue'));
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
                'relation_id' => $relation?->id,
                'referred_by' => $source === Client::SOURCE_REFERRAL ? $relation?->full_name : null,
                'commission_eligible_to' => $source === Client::SOURCE_REFERRAL ? $relation?->full_name : null,
                'commission_rate' => 10,
            ]),
            'relations' => $this->relationOptions(),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $prospect = $request->validate(['prospect_title' => ['nullable', 'string', 'max:160']])['prospect_title'] ?? null;
        $data = $this->normalizeCommissionData($request->validated());

        $client = DB::transaction(function () use ($request, $data, $prospect): Client {
            $client = new Client($data + ['status' => Client::STATUS_BARU, 'created_by' => $request->user()->id]);
            $client->save();
            $client->syncStatus();

            if (filled($prospect)) {
                $this->addProspect($client, $prospect, $request);
            }

            return $client;
        });

        return redirect()->route('clients.show', $client)
            ->with('success', 'Klien berhasil ditambahkan.');
    }

    public function show(Request $request, Client $client): View
    {
        $this->authorize('view', $client);

        $client->loadCount(['projects as hidden_projects_count' => fn ($query) => $query
            ->whereNotIn('id', Project::query()->visibleTo($request->user())->select('id'))]);
        $client->load([
            'relation:id,relation_code,full_name,company',
            'followUps.user:id,name',
            'latestFollowUp.user:id,name',
            'quotes.client',
            'projects' => fn ($query) => $query->visibleTo($request->user()),
        ]);

        return view('clients.show', compact('client'));
    }

    /** Calon proyek baru cukup judulnya; harga dan RAB menyusul di halaman penawaran. */
    public function storeProspect(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $title = $request->validate(
            ['prospect_title' => ['required', 'string', 'max:160']],
            ['prospect_title.required' => 'Tulis nama calon proyeknya.'],
        )['prospect_title'];

        $this->addProspect($client, $title, $request);

        return redirect()->route('clients.show', $client)->with('success', 'Calon proyek ditambahkan.');
    }

    private function addProspect(Client $client, string $title, Request $request): void
    {
        $client->quotes()->create([
            'title' => $title,
            'issue_date' => today(),
            'items' => [],
            'created_by' => $request->user()->id,
        ]);
    }

    public function edit(Client $client): View
    {
        $this->authorize('update', $client);

        return view('clients.edit', [
            'client' => $client,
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

        $client->fill($data);
        $client->syncStatus();

        return redirect()->route('clients.show', $client)
            ->with('success', 'Data klien berhasil diperbarui.');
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
            return back()->with('error', 'Klien masih memiliki penawaran atau tagihan, jadi riwayatnya perlu disimpan. Pilih "Tidak tertarik" bila sudah tidak aktif.');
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
            // Relasi tetap tertaut bila klien ini orang yang sama dengan relasinya.
            $data['relation_id'] = $client?->isReferral() === false ? $client->relation_id : null;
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
