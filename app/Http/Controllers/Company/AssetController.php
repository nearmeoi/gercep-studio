<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $condition = array_key_exists((string) $request->query('kondisi'), Asset::CONDITIONS) ? (string) $request->query('kondisi') : '';
        $term = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $mine = $request->boolean('milik');

        return view('company.assets.index', [
            'condition' => $condition,
            'term' => $term,
            'mine' => $mine,
            'assets' => Asset::query()
                ->with('holder:id,name')
                ->when($mine, fn ($query) => $query->where('holder_id', $request->user()->id))
                ->when($condition !== '', fn ($query) => $query->where('condition', $condition), fn ($query) => $query->where('condition', '!=', 'dilepas'))
                ->when($term !== '', fn ($query) => $query->whereAny(['code', 'name', 'category', 'serial_number'], 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->orderBy('code')
                ->paginate(20)
                ->withQueryString(),
            'totalValue' => Gate::allows('manage-assets') ? (int) Asset::query()->where('condition', '!=', 'dilepas')->sum('purchase_price') : null,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Asset);
    }

    public function store(Request $request): RedirectResponse
    {
        $asset = DB::transaction(function () use ($request): Asset {
            $asset = Asset::create($this->validated($request) + $this->handover($request));
            $asset->record('Dicatat pertama kali', $request->user());

            return $asset;
        });

        return redirect()->route('assets.show', $asset)->with('success', $asset->code.' masuk daftar inventaris.');
    }

    public function show(Asset $asset): View
    {
        return view('company.assets.show', [
            'asset' => $asset->load('holder'),
            'logs' => $asset->logs()->with(['holder:id,name', 'creator:id,name'])->latest('id')->limit(50)->get(),
            'users' => User::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Asset $asset): View
    {
        return $this->form($asset);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $asset->update($this->validated($request));

        return redirect()->route('assets.show', $asset)->with('success', 'Data barang diperbarui.');
    }

    /** Pindah pemegang atau perubahan kondisi, selalu meninggalkan riwayat. */
    public function transfer(Request $request, Asset $asset): RedirectResponse
    {
        $data = $this->handover($request);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:255']])['note'] ?? null;

        DB::transaction(function () use ($asset, $data, $note, $request): void {
            $asset->update($data);
            $asset->record($note, $request->user());
        });

        return redirect()->route('assets.show', $asset)->with('success', 'Perubahan tercatat di riwayat.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $asset->delete();

        return redirect()->route('assets.index')->with('success', $asset->code.' dihapus.');
    }

    private function form(Asset $asset): View
    {
        return view('company.assets.form', [
            'asset' => $asset,
            'categories' => Asset::query()->distinct()->orderBy('category')->pluck('category')->merge(['Laptop', 'Monitor', 'Furnitur', 'Kendaraan'])->unique(),
            'users' => User::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_price' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @return array{holder_id: int|null, condition: string}
     */
    private function handover(Request $request): array
    {
        $data = $request->validate([
            'holder_id' => ['nullable', 'integer', 'exists:users,id'],
            'condition' => ['required', Rule::in(array_keys(Asset::CONDITIONS))],
        ]);

        return ['holder_id' => $data['holder_id'] ?? null, 'condition' => $data['condition']];
    }
}
