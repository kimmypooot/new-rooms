<?php

namespace Database\Factories;

use App\Enums\IssuanceCategory;
use App\Models\Issuance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issuance>
 */
class IssuanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => IssuanceCategory::Orders,
            'title' => 'ROO No. '.fake()->numerify('###').', s. 2026 - '.fake()->sentence(4),
            'issued_on' => fake()->dateTimeBetween('2024-01-01', '2026-10-31')->format('Y-m-d'),
            'file_path' => 'rooms/seed/'.fake()->unique()->uuid().'.pdf',
        ];
    }

    public function in(IssuanceCategory $category): static
    {
        return $this->state(fn (array $attributes) => ['category' => $category]);
    }
}
