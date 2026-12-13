<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceListService
{
    /**
     * 指定月の全日について、勤怠一覧の1行分のデータを作成する（勤怠の無い日は空欄）。
     *
     * @return Collection<int, array{id: int|null, date: string, clock_in: string, clock_out: string, total_break_time: string, total_time: string}>
     */
    public function monthlyRows(User $user, Carbon $month): Collection
    {
        $recordsByDate = $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $attendanceRecord): string => $attendanceRecord->date->toDateString());

        return collect(CarbonPeriod::create($month->copy()->startOfMonth(), $month->copy()->endOfMonth()))
            ->map(function ($date) use ($recordsByDate): array {
                $attendanceRecord = $recordsByDate->get($date->toDateString());

                return [
                    'id' => $attendanceRecord?->id,
                    'date' => $date->isoFormat('MM/DD(ddd)'),
                    'clock_in' => $this->formatTime($attendanceRecord?->clock_in),
                    'clock_out' => $this->formatTime($attendanceRecord?->clock_out),
                    'total_break_time' => $attendanceRecord?->total_break_time ?? '',
                    'total_time' => $attendanceRecord?->total_time ?? '',
                ];
            })
            ->values();
    }

    /**
     * ?date=YYYY-MM の値を月初の日付にする。指定が無い・不正なときは当月。
     */
    public function resolveMonth(?string $month): Carbon
    {
        if ($month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        }

        return now()->startOfMonth();
    }

    private function formatTime(?string $time): string
    {
        return $time === null ? '' : substr($time, 0, 5);
    }
}
