<?php

namespace App\Http\Controllers;

use App\Http\Requests\LogInteractionRequest;
use App\Http\Requests\StoreRelationRequest;
use App\Http\Requests\UpdateRelationRequest;
use App\Models\Client;
use App\Models\InteractionLog;
use App\Models\Relation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RelationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Relation::class);

        $filters = $this->filters($request);

        $relations = $this->filteredQuery($filters)
            ->withCount([
                'clients as referrals_count' => fn (Builder $query) => $query->where('source', Client::SOURCE_REFERRAL),
            ])
            ->orderByRaw("CASE WHEN followup_status = 'Perlu Disapa Segera' THEN 0 WHEN next_followup_date IS NULL THEN 2 ELSE 1 END")
            ->orderBy('next_followup_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $attention = Relation::query()->needsGreeting()->count();

        return view('relations.index', compact('relations', 'filters', 'attention'));
    }

    public function create(): View
    {
        $this->authorize('create', Relation::class);

        return view('relations.create', [
            'relation' => new Relation([
                'introduction_source' => Relation::INTRODUCTION_SOURCES[0],
                'relation_category' => Relation::CATEGORIES[1],
                'closeness_level' => Relation::CLOSENESS_LEVELS[2],
                'followup_status' => Relation::FOLLOWUP_STATUSES[1],
            ]),
        ]);
    }

    public function store(StoreRelationRequest $request): RedirectResponse
    {
        $this->authorize('create', Relation::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $relation = Relation::create($data);

        return redirect()
            ->route('relations.show', $relation)
            ->with('success', "Relasi {$relation->relation_code} berhasil ditambahkan.");
    }

    public function show(Relation $relation): View
    {
        $this->authorize('view', $relation);

        $relation->load([
            'interactionLogs.user',
            'clients' => fn ($query) => $query->with('latestFollowUp')->withSum('projects', 'nilai_kontrak')->latest('updated_at')->latest('id'),
        ]);

        $referrals = $relation->clients
            ->where('source', Client::SOURCE_REFERRAL)
            ->values();

        $commissionTotal = $referrals->sum(fn (Client $client): float => (float) ($client->commissionAmount() ?? 0));

        return view('relations.show', compact('relation', 'referrals', 'commissionTotal'));
    }

    public function edit(Relation $relation): View
    {
        $this->authorize('update', $relation);

        return view('relations.edit', compact('relation'));
    }

    public function update(UpdateRelationRequest $request, Relation $relation): RedirectResponse
    {
        $this->authorize('update', $relation);

        $relation->update($request->validated());

        return redirect()
            ->route('relations.show', $relation)
            ->with('success', "Data relasi {$relation->full_name} berhasil diperbarui.");
    }

    public function destroy(Relation $relation): RedirectResponse
    {
        $this->authorize('delete', $relation);

        if ($relation->clients()->exists()) {
            return back()->with('error', 'Relasi masih terhubung ke klien. Lepaskan tautan klien terlebih dahulu sebelum menghapus relasi.');
        }

        $name = $relation->full_name;

        DB::transaction(fn () => $relation->delete());

        return redirect()->route('relations.index')
            ->with('success', "Relasi {$name} berhasil dihapus.");
    }

    public function logInteraction(LogInteractionRequest $request, Relation $relation): RedirectResponse
    {
        $this->authorize('update', $relation);

        $data = $request->validated();
        $nextFollowUp = $data['next_followup_date'] ?? now()->addDays(30)->toDateString();

        DB::transaction(function () use ($request, $relation, $data, $nextFollowUp): void {
            InteractionLog::create([
                'relation_id' => $relation->id,
                'user_id' => $request->user()->id,
                'interaction_date' => $data['interaction_date'],
                'interaction_type' => $data['interaction_type'],
                'summary' => $data['summary'],
                'next_followup_date' => $nextFollowUp,
            ]);

            $relation->update([
                'last_interaction_date' => $data['interaction_date'],
                'last_interaction_type' => $data['interaction_type'],
                'next_followup_date' => $nextFollowUp,
                'followup_status' => $data['followup_status'],
            ]);
        });

        return redirect()
            ->route('relations.show', $relation)
            ->with('success', "Aktivitas interaksi dengan {$relation->full_name} berhasil dicatat.");
    }

    /** Relasi yang mulai butuh jasa kita menjadi calon klien tanpa mengetik ulang. */
    public function makeClient(Request $request, Relation $relation): RedirectResponse
    {
        $this->authorize('view', $relation);
        $this->authorize('create', Client::class);

        $client = $relation->clients()->where('source', Client::SOURCE_DIRECT)->first();

        if ($client) {
            return redirect()->route('clients.show', $client)->with('success', "{$relation->full_name} sudah ada di daftar klien.");
        }

        $client = Client::create([
            'name' => mb_substr($relation->full_name, 0, 120),
            'company' => $relation->company,
            'whatsapp' => $relation->whatsapp_number,
            'email' => filter_var($relation->email_linkedin, FILTER_VALIDATE_EMAIL) ?: null,
            'needs_notes' => $relation->identified_needs,
            'source' => Client::SOURCE_DIRECT,
            'status' => Client::STATUS_BARU,
            'relation_id' => $relation->id,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('clients.show', $client)->with('success', "{$relation->full_name} kini menjadi calon klien.");
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Relation::class);

        $filters = $this->filters($request);

        $query = $this->filteredQuery($filters)
            ->withCount([
                'clients as referrals_count' => fn (Builder $query) => $query->where('source', Client::SOURCE_REFERRAL),
            ])
            ->orderBy('id');

        $filename = 'database-relasi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Kode Relasi', 'Nama Lengkap', 'Nama Panggilan', 'Perusahaan', 'Jabatan',
                'Industri / Keahlian', 'WhatsApp', 'Email / LinkedIn', 'Sumber Kenal',
                'Kategori Relasi', 'Tingkat Kedekatan', 'Interaksi Terakhir', 'Bentuk Interaksi',
                'Jadwal Follow-Up', 'Status Follow-Up', 'Total Referral',
                'Kebutuhan Teridentifikasi', 'Catatan Personal',
            ]);

            $query->chunk(200, function ($relations) use ($output): void {
                foreach ($relations as $relation) {
                    fputcsv($output, [
                        $relation->relation_code,
                        $relation->full_name,
                        $relation->nickname,
                        $relation->company,
                        $relation->position,
                        $relation->industry_expertise,
                        $relation->whatsapp_number,
                        $relation->email_linkedin,
                        $relation->introduction_source,
                        $relation->relation_category,
                        $relation->closeness_level,
                        $relation->last_interaction_date?->format('Y-m-d'),
                        $relation->last_interaction_type,
                        $relation->next_followup_date?->format('Y-m-d'),
                        $relation->followup_status,
                        $relation->referrals_count ?? 0,
                        $relation->identified_needs,
                        $relation->personal_notes,
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('viewAny', Relation::class);

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'nama_lengkap', 'nama_panggilan', 'perusahaan', 'jabatan', 'industri_keahlian',
                'whatsapp', 'email_linkedin', 'sumber_kenal', 'kategori_relasi', 'tingkat_kedekatan',
                'jadwal_followup', 'status_followup', 'kebutuhan_teridentifikasi', 'catatan_personal',
            ]);
            fputcsv($output, [
                'Rama Wijaya', 'Pak Rama', 'PT Sentosa Abadi', 'Head of Marketing', 'Manufaktur',
                '081234567899', 'rama@sentosa.co.id', 'Acara/Seminar', 'Potensial Referral / Connector',
                'Hangat / Sesekali Kontak', now()->addDays(14)->toDateString(), 'Terjadwal',
                'Butuh redesign web korporat Q3', 'Kenalan di acara Business Summit',
            ]);

            fclose($output);
        }, 'template-import-relasi.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $this->authorize('create', Relation::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas CSV yang akan diimpor.',
            'file.mimes' => 'Berkas impor harus berupa CSV atau TXT.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');

        if ($handle === false) {
            return back()->with('error', 'Berkas impor tidak dapat dibaca.');
        }

        $headers = fgetcsv($handle);
        $headers = is_array($headers)
            ? array_map(fn ($header) => Str::slug(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header), '_'), $headers)
            : [];

        if (! in_array('nama_lengkap', $headers, true) && ! in_array('full_name', $headers, true)) {
            fclose($handle);

            return back()->with('error', 'Header CSV tidak dikenali. Gunakan template impor relasi yang tersedia.');
        }

        $imported = 0;
        $skipped = 0;

        try {
            DB::transaction(function () use ($handle, $headers, &$imported, &$skipped): void {
                while (($row = fgetcsv($handle)) !== false) {
                    if ($row === [null] || $row === []) {
                        continue;
                    }

                    $row = array_pad($row, count($headers), null);
                    $data = array_combine($headers, array_slice($row, 0, count($headers))) ?: [];

                    $fullName = $this->value($data, ['nama_lengkap', 'full_name', 'nama']);

                    if ($fullName === null) {
                        $skipped++;

                        continue;
                    }

                    Relation::create([
                        'full_name' => $this->text($fullName, 160),
                        'nickname' => $this->text($this->value($data, ['nama_panggilan', 'nickname']), 100),
                        'company' => $this->text($this->value($data, ['perusahaan', 'company']), 160),
                        'position' => $this->text($this->value($data, ['jabatan', 'position']), 160),
                        'industry_expertise' => $this->text($this->value($data, ['industri_keahlian', 'industry_expertise', 'industri']), 160),
                        'whatsapp_number' => $this->text($this->value($data, ['whatsapp', 'whatsapp_number', 'no_whatsapp', 'nomor_whatsapp']), 30),
                        'email_linkedin' => $this->text($this->value($data, ['email_linkedin', 'email', 'linkedin']), 160),
                        'introduction_source' => $this->matchOption(
                            $this->value($data, ['sumber_kenal', 'introduction_source']),
                            Relation::INTRODUCTION_SOURCES,
                            Relation::INTRODUCTION_SOURCES[0],
                        ),
                        'relation_category' => $this->matchOption(
                            $this->value($data, ['kategori_relasi', 'relation_category']),
                            Relation::CATEGORIES,
                            Relation::CATEGORIES[1],
                        ),
                        'closeness_level' => $this->matchOption(
                            $this->value($data, ['tingkat_kedekatan', 'closeness_level']),
                            Relation::CLOSENESS_LEVELS,
                            Relation::CLOSENESS_LEVELS[2],
                        ),
                        'next_followup_date' => $this->parseDate($this->value($data, ['jadwal_followup', 'next_followup_date', 'tanggal_followup']))
                            ?? now()->addDays(14)->toDateString(),
                        'followup_status' => $this->matchOption(
                            $this->value($data, ['status_followup', 'followup_status']),
                            Relation::FOLLOWUP_STATUSES,
                            Relation::FOLLOWUP_STATUSES[1],
                        ),
                        'identified_needs' => $this->text($this->value($data, ['kebutuhan_teridentifikasi', 'identified_needs'])),
                        'personal_notes' => $this->text($this->value($data, ['catatan_personal', 'personal_notes'])),
                    ]);

                    $imported++;
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            fclose($handle);

            return back()->with('error', 'Impor relasi gagal. Periksa format dan isi berkas CSV.');
        }

        fclose($handle);

        $message = "Berhasil mengimpor {$imported} relasi.";

        if ($skipped > 0) {
            $message .= " ({$skipped} baris dilewati karena nama lengkap kosong).";
        }

        return redirect()->route('relations.index')->with('success', $message);
    }

    /**
     * @return array{q: string, jenis: ?string, closeness_level: ?string, sapa: ?int}
     */
    private function filters(Request $request): array
    {
        $kind = (string) $request->query('jenis');
        $closeness = (string) $request->query('closeness_level');

        return [
            'q' => trim((string) $request->query('q')),
            'jenis' => array_key_exists($kind, Relation::KINDS) ? $kind : null,
            'closeness_level' => in_array($closeness, Relation::CLOSENESS_LEVELS, true) ? $closeness : null,
            'sapa' => $request->boolean('sapa') ? 1 : null,
        ];
    }

    private function filteredQuery(array $filters): Builder
    {
        return Relation::query()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->search($filters['q']))
            ->when($filters['jenis'], fn (Builder $query, string $value) => $query->whereIn('relation_category', Relation::KINDS[$value][1]))
            ->when($filters['closeness_level'], fn (Builder $query, string $value) => $query->where('closeness_level', $value))
            ->when($filters['sapa'], fn (Builder $query) => $query->needsGreeting());
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  array<int, string>  $keys
     */
    private function value(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return null;
    }

    private function text(?string $value, int $limit = 5000): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function matchOption(?string $value, array $allowed, string $default): string
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return $default;
        }

        foreach ($allowed as $option) {
            if (strcasecmp($raw, $option) === 0) {
                return $option;
            }
        }

        foreach ($allowed as $option) {
            if (str_contains(Str::lower($option), Str::lower($raw))) {
                return $option;
            }
        }

        return $default;
    }

    private function parseDate(?string $value): ?string
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        try {
            if (ctype_digit($raw) && strlen($raw) === 5 && (int) $raw >= 20000 && (int) $raw <= 60000) {
                return Carbon::createFromTimestamp(((int) $raw - 25569) * 86400)->toDateString();
            }

            return Carbon::parse($raw)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
