<?php

namespace App\Models;

use App\Enums\MenuCategory;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama_menu', 'kategori', 'harga', 'stok', 'aktif'])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => MenuCategory::class,
            'harga' => 'decimal:2',
            'stok' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Status turunan dari aktif dan stok (D-012), bukan kolom database.
     */
    protected function statusKetersediaan(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->aktif && $this->stok > 0 ? 'Tersedia' : 'Habis',
        );
    }

    /**
     * Menu yang tampil di katalog pemesan. Stok 0 tetap tampil dengan badge Habis.
     */
    public function scopeTampilDiKatalog(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
