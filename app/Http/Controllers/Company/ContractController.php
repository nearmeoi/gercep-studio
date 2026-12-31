<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Setting;
use App\Support\PrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Contract::FILTERS) ? (string) $request->query('status') : '';
        $term = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return view('company.contracts.index', [
            'status' => $status,
            'term' => $term,
            'contracts' => Contract::query()
                ->when($status !== '', fn ($query) => $query->displayStatus($status))
                ->when($term !== '', fn ($query) => $query->whereAny(['number', 'title', 'party_name'], 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->orderByRaw('CASE WHEN end_date IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('end_date')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Contract(['party_type' => 'klien', 'start_date' => today()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $contract = Contract::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('contracts.show', $contract)->with('success', 'Kontrak '.$contract->number.' tersimpan.');
    }

    public function show(Contract $contract): View
    {
        return view('company.contracts.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        return $this->form($contract);
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $oldFile = $contract->file_path;
        $contract->update($this->validated($request));

        if ($oldFile && $oldFile !== $contract->file_path) {
            PrivateStorage::disk()->delete($oldFile);
        }

        return redirect()->route('contracts.show', $contract)->with('success', 'Kontrak diperbarui.');
    }

    /** Unggah kontrak yang sudah ditandatangani; statusnya ikut berubah. */
    public function sign(Request $request, Contract $contract): RedirectResponse
    {
        $file = $request->validate([
            'signed_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'signed_file.required' => 'Pilih foto atau PDF kontraknya.',
            'signed_file.uploaded' => 'Berkas gagal diunggah. Ukuran maksimal 10 MB.',
            'signed_file.mimes' => 'Berkas harus berupa PDF atau foto (JPG, PNG, WebP).',
            'signed_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ])['signed_file'];

        $oldFile = $contract->file_path;
        $contract->update($this->stored($file));

        if ($oldFile) {
            PrivateStorage::disk()->delete($oldFile);
        }

        return redirect()->route('contracts.show', $contract)->with('success', 'Kontrak sudah ditandatangani. Berkasnya tersimpan.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $contract->delete();

        return redirect()->route('contracts.index')->with('success', 'Kontrak dihapus.');
    }

    /** Perjanjian siap cetak untuk ditandatangani di atas meterai. */
    public function print(Contract $contract): View
    {
        abort_unless($contract->isClient(), 404);

        return view('company.contracts.print', [
            'contract' => $contract->load(['project.client', 'project.quote', 'signer']),
            'company' => Setting::values(),
        ]);
    }

    public function file(Contract $contract): StreamedResponse
    {
        abort_unless($contract->file_path && PrivateStorage::disk()->exists($contract->file_path), 404);

        return PrivateStorage::disk()->download($contract->file_path, $contract->file_name);
    }

    private function form(Contract $contract): View
    {
        return view('company.contracts.form', [
            'contract' => $contract,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:160'],
            'party_type' => ['required', Rule::in(array_keys(Contract::PARTY_TYPES))],
            'party_name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'value' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ], [
            'end_date.after_or_equal' => 'Tanggal berakhir harus setelah tanggal mulai.',
            'file.mimes' => 'Berkas harus berupa PDF, Word, atau gambar.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $file = $data['file'] ?? null;
        unset($data['file']);

        return $file === null ? $data : $data + $this->stored($file);
    }

    /** @return array{file_path: string|false, file_name: string} */
    private function stored(UploadedFile $file): array
    {
        return [
            'file_path' => $file->store('contracts', PrivateStorage::diskName()),
            'file_name' => mb_substr($file->getClientOriginalName(), -190),
        ];
    }
}
