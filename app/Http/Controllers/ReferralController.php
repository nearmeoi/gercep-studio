<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReferralCommissionRequest;
use App\Models\Client;
use App\Models\FinanceAccount;
use App\Models\Relation;
use App\Services\FinanceService;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->withSum('projects', 'nilai_kontrak')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $all = (clone $base)->withSum('projects', 'nilai_kontrak')->get();

        $summary = [
            'count' => $all->count(),
            'project_value' => (float) $all->sum(fn (Client $client): float => (float) $client->commissionBase()),
            'commission' => (float) $all->sum(fn (Client $client): float => (float) $client->commissionAmount()),
            'unpaid' => (float) $all->sum(fn (Client $client): int => $client->commissionOutstanding()),
        ];

        $relations = Relation::query()
            ->orderBy('full_name')
            ->get(['id', 'relation_code', 'full_name', 'company']);

        $accounts = FinanceAccount::active()->orderBy('id')->get(['id', 'name']);

        return view('referrals.index', compact('clients', 'relations', 'filters', 'summary', 'accounts'));
    }

    public function update(UpdateReferralCommissionRequest $request, Client $client, FinanceService $finance): RedirectResponse
    {
        $this->authorize('update', $client);

        abort_unless($client->isReferral(), 404);

        $data = $request->validated();

        if ($request->hasFile('commission_proof')) {
            if ($client->commission_proof_path) {
                PrivateStorage::disk()->delete($client->commission_proof_path);
            }

            $data['commission_proof_path'] = $request->file('commission_proof')->store('commission-proofs', PrivateStorage::diskName());
        }

        $accountId = $data['account_id'] ?? null;
        unset($data['commission_proof'], $data['account_id']);

        $data['commission_rate'] = $data['commission_rate'] ?? $client->commission_rate ?? 10;

        if ($data['commission_status'] === Client::COMMISSION_SUDAH) {
            $data['commission_paid_date'] = $data['commission_paid_date'] ?? now()->toDateString();
        } elseif ($data['commission_status'] === Client::COMMISSION_BELUM) {
            $data['commission_paid_date'] = null;
        }

        $client->fill($data);
        $client->syncCommissionPaidAmount();
        $client->save();

        if ($client->commission_status === Client::COMMISSION_BELUM) {
            $client->commissionEntries()->get()->each->delete();
        } elseif ($accountId) {
            $finance->recordCommission($client, (int) $accountId, $request->user());
        }

        return back()->with('success', "Data komisi referral {$client->referral_code} berhasil diperbarui.");
    }

    public function proof(Request $request, Client $client): StreamedResponse
    {
        $this->authorize('view', $client);

        abort_unless($client->isReferral() && $client->commission_proof_path, 404);
        abort_unless(PrivateStorage::disk()->exists($client->commission_proof_path), 404);

        $extension = pathinfo($client->commission_proof_path, PATHINFO_EXTENSION) ?: 'pdf';
        $name = 'bukti-komisi-'.($client->referral_code ?: $client->id).'.'.$extension;

        return PrivateStorage::disk()->download($client->commission_proof_path, $name);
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
            ->withSum('projects', 'nilai_kontrak')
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
                        $client->commissionBase(),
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
                    $query->whereLike('name', $term)
                        ->orWhereLike('company', $term)
                        ->orWhereLike('whatsapp', $term)
                        ->orWhereLike('email', $term)
                        ->orWhereLike('referral_code', $term)
                        ->orWhereLike('referred_by', $term)
                        ->orWhereHas('relation', fn (Builder $relation) => $relation
                            ->whereLike('full_name', $term)
                            ->orWhereLike('company', $term));
                });
            })
            ->when($filters['status'], fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['commission_status'], fn (Builder $query, string $value) => $query->where('commission_status', $value))
            ->when($filters['relation_id'], fn (Builder $query, int $value) => $query->where('relation_id', $value));
    }
}
