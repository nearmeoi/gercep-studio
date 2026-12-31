<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Setting;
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

        $quotes = Quote::query()
            ->with(['client:id,name,company', 'creator:id,name'])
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
            'title' => (string) $client?->prospective_project_name,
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
        $quote->load(['client', 'project', 'creator:id,name']);

        return view('quotes.show', compact('quote'));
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

        $quote->update($this->validated($request));

        return redirect()->route('quotes.show', $quote)->with('success', 'Penawaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $quote->created_by === $request->user()->id, 403);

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

        if ($quote->total === 0) {
            return back()->with('error', 'Penawaran masih Rp 0. Isi harganya lebih dulu.');
        }

        $deal = false;

        DB::transaction(function () use ($quote, $status, &$deal): void {
            $quote->update(['status' => $status]);

            if ($status === Quote::STATUS_DITERIMA && $quote->client->status !== Client::STATUS_DEAL) {
                $quote->client->update(['status' => Client::STATUS_DEAL]);
                $deal = true;
            }
        });

        return back()
            ->with('success', match ($status) {
                Quote::STATUS_TERKIRIM => 'Penawaran ditandai terkirim.',
                Quote::STATUS_DITERIMA => $deal ? 'Penawaran diterima dan klien menjadi Deal. Selamat!' : 'Penawaran diterima. Selamat!',
                default => 'Penawaran ditandai ditolak. Coba lagi di kesempatan berikutnya.',
            })
            ->with('celebrate', $status === Quote::STATUS_DITERIMA);
    }

    /** Ubah penawaran yang diterima menjadi proyek berjalan. */
    public function convert(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $user = $request->user();

        $project = DB::transaction(function () use ($quote, $user): ?Project {
            $locked = Quote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($locked->status !== Quote::STATUS_DITERIMA || $locked->project_id !== null) {
                return null;
            }

            $project = Project::create([
                'client_id' => $locked->client_id,
                'manager_id' => $user->id,
                'name' => $locked->title,
                'in_scope' => $locked->lines()->pluck('description')->implode("\n"),
                'start_date' => today(),
                'status' => Project::STATUS_BERJALAN,
                'progress_percent' => 0,
                // Proyek pertama klien menandai konversinya, sama seperti tombol di halaman klien.
                'is_conversion' => ! $locked->client->convertedProject()->exists(),
                // Hanya tim keuangan yang boleh menetapkan nilai kontrak.
                'nilai_kontrak' => $user->isFinanceTeam() ? $locked->total : 0,
                'created_by' => $user->id,
            ]);

            if (! $user->isAdmin()) {
                $project->members()->attach($user->id, ['project_role' => 'Project Manager']);
            }

            $locked->update(['project_id' => $project->id]);

            return $project;
        });

        if ($project === null) {
            return back()->with('error', 'Hanya penawaran yang diterima dan belum menjadi proyek yang bisa diubah.');
        }

        return redirect()->route('projects.show', $project)->with('success', $user->isFinanceTeam()
            ? 'Proyek dibuat dengan nilai kontrak dari penawaran.'
            : 'Proyek dibuat. Nilai kontraknya akan dikonfirmasi tim keuangan.');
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
