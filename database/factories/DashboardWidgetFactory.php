<?php

namespace Database\Factories;

use App\Models\DashboardWidget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardWidget>
 */
class DashboardWidgetFactory extends Factory
{
    protected $model = DashboardWidget::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'type' => $this->faker->randomElement(['kpi', 'bar_chart', 'line_chart', 'doughnut_chart']),
            'metric' => $this->faker->randomElement([
                'clients_total',
                'properties_total',
                'sales_total',
                'appointments_total',
            ]),
            'config' => [],
            'sort_order' => $this->faker->numberBetween(0, 100),
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }
}
