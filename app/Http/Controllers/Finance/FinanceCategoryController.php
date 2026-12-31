<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceCategoryController extends Controller
{
    public function index(): View
    {
        $categories = FinanceCategory::query()
            ->withCount('entries')
            ->withSum('entries', 'nominal')
            ->ordered()
            ->get();

        return view('finance.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        FinanceCategory::create($data);

        return redirect()
            ->route('finance.categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, FinanceCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()
            ->route('finance.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(FinanceCategory $category): RedirectResponse
    {
        if ($category->entries()->exists()) {
            return redirect()
                ->route('finance.categories.index')
                ->with('error', 'Kategori masih dipakai transaksi. Pindahkan transaksinya terlebih dahulu.');
        }

        $category->delete();

        return redirect()
            ->route('finance.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * @return array{name: string, kind: string}
     */
    private function validated(Request $request, ?FinanceCategory $category = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('finance_categories', 'name')->ignore($category?->id),
            ],
            'kind' => ['required', 'string', Rule::in(array_keys(FinanceCategory::KINDS))],
        ]);

        $data['name'] = trim($data['name']);
        $data['exclude_from_profit'] = $request->boolean('exclude_from_profit');

        return $data;
    }
}
