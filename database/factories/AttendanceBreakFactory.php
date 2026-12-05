<?php

namespace Database\Factories;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceBreak>
 */
class AttendanceBreakFactory extends Factory
{
    public function definition(): array
    {
        return [
            'attendance_record_id' => AttendanceRecord::factory(),
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ];
    }

    /**
     * 休憩中（休憩戻の前）にする。
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'break_out' => null,
        ]);
    }
}
