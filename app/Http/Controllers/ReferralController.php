<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReferralCommissionRequest;
use App\Models\Client;
use App\Models\Relation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReferralController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Client::class);

        $filters = $this->filters($request);
        $base = $this->filteredQuery($filters);

        $clients = (clone $base)
            ->with('relation:id,relation_code,full_name,company')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $commissionExpression = DB::raw('COALESCE(project_value, 0) * COALESCE(commission_rate, 0) / 100');

        $summary = [
            'count' => (clone $base)->count(),
            'project_value' => (float) ((clone $base)->sum('project_value') ?? 0),
            'commission' => (float) ((clone $base)->sum($commissionExpression) ?? 0),
            'unpaid' => (float) ((clone $base)
                ->where('commission_status', Client::COMMISSION_BELUM)
                ->sum($commissionExpression) ?? 0),
        ];

        $relations = Relation::query()
            ->orderBy('full_name')
            ->get(['id', 'relation_code', 'full_name', 'company']);

        return view('referrals.index', compact('clients', 'relations', 'filters', 'summary'));
    }

    public function update(UpdateReferralCommissionRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        abort_unless($client->isReferral(), 404);

        $data = $request->validated();

        if ($request->hasFile('commission_proof')) {
            if ($client->commission_proof_path) {
                Storage::disk('local')->delete($client->commission_proof_path);
            }

            $data['commission_proof_path'] = $request->file('commission_proof')->store('commission-proofs', 'local');
        }

        unset($data['commission_proof']);

        $data['commission_rate'] = $data['commission_rate'] ?? $client->commission_rate ?? 10;

        if ($data['commission_status'] === Client::COMMISSION_SUDAH) {
            $data['commission_paid_date'] = $data['commission_paid_date'] ?? now()->toDateString();
        } elseif ($data['commission_status'] === Client::COMMISSION_BELUM) {
            $data['commission_paid_date'] = null;
        }

        $client->update($data);

        return back()->with('success', "Data komisi referral {$client->referral_code} berhasil diperbarui.");
    }

    public function proof(Request $request, Client $client): StreamedResponse
    {
        $this->authorize('view', $client);

        abort_unless($client->isReferral() && $client->commission_proof_path, 404);
        abort_unless(Storage::disk('local')->exists($client->commission_proof_path), 404);

        $extension = pathinfo($client->commission_proof_path, PATHINFO_EXTENSION) ?: 'pdf';
        $name = 'bukti-komisi-'.($client->referral_code ?: $client->id).'.'.$extension;

        return Storage::disk('local')->download($client->commission_proof_path, $name);
    }

    public function slip(Client $client): View
    {
        $this->authorize('view', $client);

        abort_unless($client->isReferral(), 404);

        $client->load('relation:id,relation_code,full_name,company');

        return view('referrals.slip', compact('client'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Client::class);

        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters)
            ->with('relation:id,full_name,company')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $filename = 'pipeline-referral-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Kode Referral', 'Tanggal Masuk', 'Pemberi Referral', 'Perusahaan Perujuk',
                'Klien', 'Perusahaan Klien', 'WhatsApp', 'Email', 'Nilai Proyek',
                'Rate Komisi (%)', 'Nominal Komisi', 'Status Klien', 'Status Komisi',
                'Tanggal Komisi Dibayar', 'Kebutuhan / Catatan',
            ]);

            $query->chunk(200, function ($clients) use ($output): void {
                foreach ($clients as $client) {
                    fputcsv($output, [
                        $client->referral_code,
                        $client->created_at?->format('Y-m-d'),
                        $client->relation?->full_name ?: $client->referred_by,
                        $client->relation?->company,
                        $client->name,
                        $client->company,
                        $client->whatsapp,
                        $client->email,
                        $client->project_value,
                        $client->commission_rate,
                        $client->commissionAmount(),
                        $client->status_label,
                        $client->commission_status_label,
                        $client->commission_paid_date?->format('Y-m-d'),
                        $client->needs_notes,
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{q: string, status: ?string, commission_status: ?string, relation_id: ?int}
     */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('status');
        $commissionStatus = (string) $request->query('commission_status');
        $relationId = (int) $request->query('relation_id');

        return [
            'q' => trim((string) $request->query('q')),
            'status' => in_array($status, array_keys(Client::STATUSES), true) ? $status : null,
            'commission_status' => in_array($commissionStatus, array_keys(Client::COMMISSION_STATUSES), true) ? $commissionStatus : null,
            'relation_id' => $relationId > 0 ? $relationId : null,
        ];
    }

    private function filteredQuery(array $filters): Builder
    {
        return Client::query()
            ->referral()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('company', 'like', $term)
                        ->orWhere('whatsapp', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('referral_code', 'like', $term)
                        ->orWhere('referred_by', 'like', $term)
                        ->orWhereHas('relation', fn (Builder $relation) => $relation
                            ->where('full_name', 'like', $term)
                            ->orWhere('company', 'like', $term));
                });
            })
            ->when($filters['status'], fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['commission_status'], fn (Builder $query, string $value) => $query->where('commission_status', $value))
            ->when($filters['relation_id'], fn (Builder $query, int $value) => $query->where('relation_id', $value));
    }
}
