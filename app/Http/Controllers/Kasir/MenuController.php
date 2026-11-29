<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\MenuCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreMenuRequest;
use App\Http\Requests\Menu\UpdateMenuRequest;
use App\Http\Requests\Menu\UpdateStockRequest;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $category = MenuCategory::tryFrom((string) $request->query('kategori', ''));
        $status = $request->query('status');
        $status = in_array($status, ['aktif', 'nonaktif'], true) ? $status : null;

        $menus = MenuItem::query()
            ->when($search !== '', fn (Builder $query) => $query->where('nama_menu', 'like', '%'.$search.'%'))
            ->when($category, fn (Builder $query, MenuCategory $value) => $query->where('kategori', $value->value))
            ->when($status === 'aktif', fn (Builder $query) => $query->where('aktif', true))
            ->when($status === 'nonaktif', fn (Builder $query) => $query->where('aktif', false))
            ->orderBy('nama_menu')
            ->paginate(15)
            ->withQueryString();

        return view('kasir.menus.index', [
            'menus' => $menus,
            'categories' => MenuCategory::cases(),
            'search' => $search,
            'selectedCategory' => $category?->value,
            'selectedStatus' => $status,
            'hasFilters' => $search !== '' || $category !== null || $status !== null,
        ]);
    }

    public function create(): View
    {
        return view('kasir.menus.create', [
            'categories' => MenuCategory::cases(),
        ]);
    }

    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        MenuItem::create($data);

        return redirect()
            ->route('kasir.menus.index')
            ->with('success', __('Menu berhasil ditambahkan.'));
    }

    public function edit(MenuItem $menu): View
    {
        return view('kasir.menus.edit', [
            'menu' => $menu,
            'categories' => MenuCategory::cases(),
        ]);
    }

    public function update(UpdateMenuRequest $request, MenuItem $menu): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        $menu->update($data);

        return redirect()
            ->route('kasir.menus.index')
            ->with('success', __('Menu berhasil diperbarui.'));
    }

    public function updateStatus(MenuItem $menu): RedirectResponse
    {
        $menu->update(['aktif' => ! $menu->aktif]);

        return redirect()
            ->route('kasir.menus.index')
            ->with('success', $menu->aktif ? __('Menu berhasil diaktifkan.') : __('Menu berhasil dinonaktifkan.'));
    }

    public function updateStock(UpdateStockRequest $request, MenuItem $menu): RedirectResponse
    {
        $menu->update(['stok' => $request->integer('stok')]);

        return back()->with('success', __('Stok :name berhasil diperbarui.', ['name' => $menu->nama_menu]));
    }
}
