<?php

namespace App\Http\Controllers;

use App\Models\BusinessCategory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminBusinessCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.business-categories.index', [
            'categories' => BusinessCategory::withCount('listings')->orderBy('sort_order')->orderBy('name')->paginate(10)->withQueryString(),
            'categoriesCount' => BusinessCategory::count(),
            'activeCategoriesCount' => BusinessCategory::where('is_active', true)->count(),
            'editing' => request()->filled('editar') ? BusinessCategory::findOrFail(request()->integer('editar')) : null,
            'types' => MarketplaceBusinessController::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        $base = substr(Str::slug($data['name']) ?: 'categoria', 0, 50);
        for ($suffix = 1; ; $suffix++) {
            $code = $suffix === 1 ? $base : $base.'-'.$suffix;
            try {
                BusinessCategory::create($data + ['code' => $code]);
                break;
            } catch (UniqueConstraintViolationException $exception) {
                if (! BusinessCategory::where('code', $code)->exists()) {
                    throw $exception;
                }
            }
        }

        return redirect()->route('admin.business-categories.index')->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, BusinessCategory $category): RedirectResponse
    {
        $category->update($this->data($request));

        return redirect()->route('admin.business-categories.index')->with('success', 'Categoría actualizada.');
    }

    public function destroy(BusinessCategory $category): RedirectResponse
    {
        if ($category->listings()->exists()) {
            return back()->withErrors(['category' => 'No se puede eliminar una categoría utilizada. Desactívala para conservar el historial.']);
        }
        $category->delete();

        return back()->with('success', 'Categoría eliminada.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'listing_type' => ['required', Rule::in(array_keys(MarketplaceBusinessController::TYPES))],
            'name' => ['required', 'string', 'max:100'],
            'icon' => ['required', Rule::in(array_keys(BusinessCategory::ICONS))],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
