<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\CarbonInterface;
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
        $recordsByDate = $this->monthlyRecords($user, $month)
            ->keyBy(fn (AttendanceRecord $attendanceRecord): string => $attendanceRecord->date->toDateString());

        return collect(CarbonPeriod::create($month->copy()->startOfMonth(), $month->copy()->endOfMonth()))
            ->map(function (CarbonInterface $date) use ($recordsByDate): array {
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
     * 指定月の CSV 出力用の行データを作成する（勤怠のある日だけ。時間の表記は画面に合わせる）。
     *
     * @return Collection<int, array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    public function monthlyCsvRows(User $user, Carbon $month): Collection
    {
        return $this->monthlyRecords($user, $month)
            ->map(fn (AttendanceRecord $attendanceRecord): array => [
                $attendanceRecord->date->isoFormat('YYYY/MM/DD(ddd)'),
                $this->formatTime($attendanceRecord->clock_in),
                $this->formatTime($attendanceRecord->clock_out),
                $this->formatDuration($attendanceRecord->total_break_time),
                $this->formatDuration($attendanceRecord->total_time),
            ])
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

    /**
     * 指定ユーザーの指定月の勤怠を、休憩とあわせて日付順に取得する。
     *
     * @return Collection<int, AttendanceRecord>
     */
    private function monthlyRecords(User $user, Carbon $month): Collection
    {
        return $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->get();
    }

    /**
     * 'HH:MM' の時間を画面と同じ 'G:i' 表記（例: 01:00 → 1:00）にする。
     */
    private function formatDuration(?string $duration): string
    {
        if ($duration === null) {
            return '';
        }

        [$hours, $minutes] = explode(':', $duration);

        return (int) $hours.':'.$minutes;
    }

    /**
     * 'HH:MM:SS' の時刻を画面表示用の 'HH:MM' にする。null は空文字。
     */
    private function formatTime(?string $time): string
    {
        return $time === null ? '' : substr($time, 0, 5);
    }
}
