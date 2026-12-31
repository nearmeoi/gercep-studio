<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = array_key_exists($status, Quote::STATUSES) ? $status : '';
        $term = trim((string) $request->query('q', ''));
        $needsBudget = $request->boolean('rab');

        $quotes = Quote::query()
            ->with(['client:id,name,company', 'creator:id,name'])
            ->when($needsBudget, fn ($query) => $query->needsBudget())
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('number', "%{$term}%")
                ->orWhereLike('title', "%{$term}%")
                ->orWhereHas('client', fn ($client) => $client->whereLike('name', "%{$term}%")->orWhereLike('company', "%{$term}%"))))
            ->latest('issue_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $decided = Quote::query()->whereIn('status', [Quote::STATUS_DITERIMA, Quote::STATUS_DITOLAK])->count();
        $accepted = Quote::query()->where('status', Quote::STATUS_DITERIMA)->count();

        return view('quotes.index', [
            'quotes' => $quotes,
            'status' => $status,
            'term' => $term,
            'needsBudget' => $needsBudget,
            'stats' => [
                'waiting' => Quote::query()->where('status', Quote::STATUS_TERKIRIM)->count(),
                'waiting_total' => (int) Quote::query()->where('status', Quote::STATUS_TERKIRIM)->sum('total'),
                'accepted' => $accepted,
                'win_rate' => $decided > 0 ? (int) round($accepted / $decided * 100) : null,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $client = Client::query()->find($request->integer('client_id'));

        return $this->form(new Quote([
            'client_id' => $client?->id,
            'issue_date' => today(),
            'valid_until' => today()->addDays(14),
            'items' => [['description' => '', 'quantity' => 1, 'price' => 0]],
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $quote = Quote::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('quotes.show', $quote)->with('success', "Penawaran {$quote->number} tersimpan sebagai draf.");
    }

    public function show(Quote $quote): View
    {
        $quote->load(['client', 'project', 'creator:id,name', 'budgeter:id,name']);

        return view('quotes.show', [
            'quote' => $quote,
            'people' => User::query()
                ->where(fn ($query) => $query->active()->orWhereIn('id', $quote->budgetTeam()->pluck('user_id')))
                ->where('role', '!=', User::ROLE_SUPERADMIN)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function edit(Quote $quote): View|RedirectResponse
    {
        return $quote->isOpen() ? $this->form($quote) : $this->locked($quote);
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        if (! $quote->isOpen()) {
            return $this->locked($quote);
        }

        $quote->fill($this->validated($request));

        // RAB dihitung untuk harga dan klien tertentu; bila berubah, tim keuangan perlu memeriksanya lagi.
        $recheck = $quote->isBudgeted()
            && ! $request->user()->isFinanceTeam()
            && ($quote->lines()->sum('subtotal') !== $quote->total || $quote->isDirty('client_id'));

        if ($recheck) {
            $quote->budgeted_at = null;
        }

        $quote->save();

        return redirect()->route('quotes.show', $quote)->with('success', $recheck
            ? 'Harga berubah, jadi RAB menunggu dicek ulang tim keuangan.'
            : 'Penawaran berhasil diperbarui.');
    }

    /** Kunci RAB: bayaran tim dan biaya lain, sebelum harga disampaikan ke klien. */
    public function updateBudget(Request $request, Quote $quote): RedirectResponse
    {
        if (! $quote->isOpen() && $quote->isBudgeted()) {
            return back()->with('error', 'Klien sudah memutuskan, jadi RAB-nya tidak bisa diubah lagi.');
        }

        if ($quote->total === 0) {
            return back()->with('error', 'Isi harga untuk klien lebih dulu.');
        }

        $filled = fn (string $key, string $field): array => array_values(array_filter(
            (array) $request->input($key, []),
            fn ($row): bool => is_array($row) && (filled($row[$field] ?? null) || filled($row['role'] ?? null) || (int) ($row['amount'] ?? 0) > 0),
        ));
        $request->merge(['team' => $filled('team', 'user_id'), 'costs' => $filled('costs', 'description')]);

        $data = $request->validate([
            'team' => ['array', 'max:30'],
            'team.*.user_id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'team.*.role' => ['nullable', 'string', 'max:60'],
            'team.*.amount' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'costs' => ['array', 'max:50'],
            'costs.*.description' => ['required', 'string', 'max:160'],
            'costs.*.amount' => ['required', 'integer', 'min:0', 'max:9999999999'],
        ], [
            'team.*.user_id.required' => 'Pilih anggota pada setiap baris tim.',
            'team.*.user_id.distinct' => 'Setiap anggota cukup satu baris.',
            'costs.*.description.required' => 'Tulis nama biaya pada setiap baris.',
            'team.*.role.max' => 'Peran maksimal 60 karakter.',
            '*.*.amount.*' => 'Nominal harus berupa rupiah bulat.',
        ]);

        DB::transaction(function () use ($quote, $data, $request): void {
            $quote->fixBudget($data['team'] ?? [], $data['costs'] ?? [], $request->user());

            // Klien sudah setuju lebih dulu: suratnya menyusul begitu RAB terkunci.
            if ($quote->project) {
                $this->issueLetters($quote->project);
            }
        });

        return redirect()->route('quotes.show', $quote)->with('success', $quote->plannedProfit() < 0
            ? 'RAB terkunci, tetapi proyek ini akan rugi '.Rupiah::format(abs($quote->plannedProfit())).'.'
            : ($quote->project_id ? 'RAB terkunci. SPK tim dan kontrak klien sudah terbit.' : 'RAB terkunci. Penawaran siap dikirim.'));
    }

    public function destroy(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->canBeDeletedBy($request->user()), 403);

        if ($quote->status !== Quote::STATUS_DRAFT) {
            return $this->locked($quote);
        }

        $quote->delete();

        return redirect()->route('quotes.index')->with('success', 'Draf penawaran dihapus.');
    }

    public function updateStatus(Request $request, Quote $quote): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::in([Quote::STATUS_TERKIRIM, Quote::STATUS_DITERIMA, Quote::STATUS_DITOLAK])],
        ])['status'];

        abort_unless($quote->isOpen(), 404);

        if ($reason = $quote->statusBlocker($status)) {
            return back()->with('error', $reason);
        }

        $user = $request->user();
        $canStart = $user->hasModule('projects') && $user->can('create', Project::class);

        $project = DB::transaction(function () use ($quote, $status, $user, $canStart): ?Project {
            $quote->changeStatus($status, $user);

            return $status === Quote::STATUS_DITERIMA && $canStart ? $this->startProject($quote, $user) : null;
        });

        return ($project ? redirect()->route('projects.show', $project) : back())
            ->with('success', match (true) {
                $project !== null => 'Selamat! Proyek dibuat. SPK tim dan kontrak klien ada di tab Dokumen.',
                $status === Quote::STATUS_TERKIRIM => 'Penawaran ditandai terkirim.',
                $status === Quote::STATUS_DITERIMA => 'Klien setuju. Selamat!',
                default => 'Ditandai tidak jadi. Coba lagi di kesempatan berikutnya.',
            })
            ->with('celebrate', $status === Quote::STATUS_DITERIMA);
    }

    /** Mulai proyek dari penawaran yang sudah disetujui sebelumnya. */
    public function convert(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $project = DB::transaction(function () use ($quote, $request): ?Project {
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);

            return $locked->status === Quote::STATUS_DITERIMA && $locked->project_id === null
                ? $this->startProject($locked, $request->user())
                : null;
        });

        if ($project === null) {
            return back()->with('error', 'Hanya penawaran yang disetujui dan belum menjadi proyek yang bisa dimulai.');
        }

        return redirect()->route('projects.show', $project)->with('success', 'Proyek dibuat dari penawaran.');
    }

    private function startProject(Quote $quote, User $user): Project
    {
        $project = Project::create([
            'client_id' => $quote->client_id,
            'manager_id' => $user->id,
            'name' => $quote->title,
            'in_scope' => $quote->lines()->pluck('description')->implode("\n"),
            'start_date' => today(),
            'status' => Project::STATUS_BERJALAN,
            'progress_percent' => 0,
            // Proyek pertama klien menandai konversinya.
            'is_conversion' => ! $quote->client->projects()->exists(),
            // Harga yang RAB-nya sudah dikunci berarti sudah disetujui tim keuangan.
            'nilai_kontrak' => $quote->isBudgeted() || $user->isFinanceTeam() ? $quote->total : 0,
            'created_by' => $user->id,
        ]);

        // Tim di RAB langsung menjadi anggota proyek.
        $members = $quote->budgetTeam()->mapWithKeys(fn (array $row): array => [$row['user_id'] => ['project_role' => $row['role'] ?? 'Anggota']])->all();

        if (! $user->isAdmin()) {
            $members[$user->id] = ['project_role' => 'Project Manager'];
        }

        $project->members()->attach($members);
        $quote->update(['project_id' => $project->id]);
        $this->issueLetters($project);

        return $project;
    }

    /** Surat yang lahir dari kesepakatan: SPK untuk tim dan perjanjian untuk klien. */
    private function issueLetters(Project $project): void
    {
        WorkOrder::issueFor($project);
        Contract::issueFor($project);
    }

    public function print(Quote $quote): View
    {
        return view('quotes.print', ['quote' => $quote->load(['client', 'creator:id,name']), 'company' => Setting::values()]);
    }

    private function locked(Quote $quote): RedirectResponse
    {
        return redirect()->route('quotes.show', $quote)
            ->with('error', 'Penawaran ini sudah terkirim atau diputuskan, jadi tindakan itu tidak tersedia.');
    }

    private function form(Quote $quote): View
    {
        return view('quotes.form', [
            'quote' => $quote,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name', 'company']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:160'],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + Quote::lineItemRules(), [
            'client_id.required' => 'Pilih klien yang ditawari.',
            'valid_until.after_or_equal' => 'Masa berlaku tidak boleh sebelum tanggal penawaran.',
        ] + Quote::lineItemMessages());
    }
}
