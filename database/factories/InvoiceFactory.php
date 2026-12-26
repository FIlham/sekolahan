<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'fee_type_id' => FeeType::factory(),
            'period' => '2026-12',
            'amount' => 150000,
            'due_date' => '2026-12-10',
        ];
    }
}
