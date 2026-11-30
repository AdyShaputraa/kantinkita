<?php

namespace App\Http\Controllers;

use App\Enums\MenuCategory;
use App\Enums\PaymentMethod;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $category = MenuCategory::tryFrom((string) $request->query('kategori', ''));

        $menus = MenuItem::query()
            ->tampilDiKatalog()
            ->when($search !== '', fn (Builder $query) => $query->where('nama_menu', 'like', '%'.$search.'%'))
            ->when($category, fn (Builder $query, MenuCategory $value) => $query->where('kategori', $value->value))
            ->orderBy('nama_menu')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'menus' => $menus,
            'categories' => MenuCategory::cases(),
            'paymentMethods' => PaymentMethod::available(),
            'search' => $search,
            'selectedCategory' => $category?->value,
            'hasFilters' => $search !== '' || $category !== null,
        ]);
    }
}
