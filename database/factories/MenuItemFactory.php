<?php

namespace Database\Factories;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_menu' => fake()->randomElement([
                'Nasi Goreng Ayam',
                'Mie Ayam Bakso',
                'Sate Ayam',
                'Ayam Geprek',
                'Nasi Campur',
                'Bakso Sapi',
                'Tahu Goreng',
                'Pisang Goreng',
                'Kentang Goreng',
                'Es Teh Manis',
                'Es Jeruk',
                'Kopi Hitam',
            ]),
            'kategori' => fake()->randomElement(MenuCategory::cases()),
            'harga' => fake()->numberBetween(5, 40) * 1000,
            'stok' => fake()->numberBetween(1, 40),
            'aktif' => true,
        ];
    }

    public function tersedia(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => fake()->numberBetween(1, 40),
            'aktif' => true,
        ]);
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => 0,
            'aktif' => true,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'aktif' => false,
        ]);
    }
}
