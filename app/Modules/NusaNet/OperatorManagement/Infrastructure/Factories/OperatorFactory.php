<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Factories;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

class OperatorFactory extends Factory
{
    protected $model = Operator::class;

    public function definition(): array
    {
        return ['code' => 'TEST-'.strtoupper(fake()->unique()->bothify('??######')), 'name' => fake()->company(), 'status' => 'DRAFT', 'timezone' => 'Asia/Jakarta'];
    }
}
