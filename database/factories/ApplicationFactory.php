<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\AttendanceRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'attendance_record_id' => AttendanceRecord::factory(),
            'user_id' => fn (array $attributes) => AttendanceRecord::find($attributes['attendance_record_id'])->user_id,
            'new_date' => fn (array $attributes) => AttendanceRecord::find($attributes['attendance_record_id'])->date->format('Y-m-d'),
            'new_clock_in' => '09:00:00',
            'new_clock_out' => '18:00:00',
            'comment' => fake()->randomElement(['電車遅延のため', '打刻漏れのため', '直行のため', '客先対応のため']),
            'status' => Application::STATUS_PENDING,
            'approved_at' => null,
        ];
    }

    /**
     * 承認済みの申請にする。
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Application::STATUS_APPROVED,
            'approved_at' => now(),
        ]);
    }
}
