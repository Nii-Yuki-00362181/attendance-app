<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    private const REPORT_MONTHS = 6;

    private const REGULAR_WORK_MINUTES = 8 * 60;

    private const LONG_WORK_MINUTES = 10 * 60;

    private const WORK_START_TIME = '09:00:00';

    private const WORK_END_TIME = '18:00:00';

    /**
     * 当月を含む過去6ヶ月の勤怠から、基本サマリー・月次推移・当月の異常検知を集計する。
     * 当月は今日までではなく月末までを対象にする。
     *
     * @return array{
     *     summary: array{total_work_minutes: int, total_overtime_minutes: int, avg_work_minutes: int},
     *     monthly_trend: array<int, array{month: string, work_minutes: int, overtime_minutes: int}>,
     *     anomalies: array{late_count: int, early_leave_count: int, long_work_count: int}
     * }
     */
    public function build(User $user, Carbon $today): array
    {
        $currentMonth = $today->copy()->startOfMonth();
        $firstMonth = $currentMonth->copy()->subMonthsNoOverflow(self::REPORT_MONTHS - 1);

        $finishedRecords = $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$firstMonth->toDateString(), $currentMonth->copy()->endOfMonth()->toDateString()])
            ->whereNotNull('clock_out')
            ->orderBy('date')
            ->get();

        return [
            'summary' => $this->summary($finishedRecords),
            'monthly_trend' => $this->monthlyTrend($finishedRecords, $firstMonth),
            'anomalies' => $this->anomalies($finishedRecords->filter(
                fn (AttendanceRecord $attendanceRecord): bool => $attendanceRecord->date->isSameMonth($currentMonth)
            )),
        ];
    }

    /**
     * 総労働時間・総残業時間（1日8時間を超えた分）・1日あたりの平均労働時間を分単位で返す。
     *
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array{total_work_minutes: int, total_overtime_minutes: int, avg_work_minutes: int}
     */
    private function summary(Collection $records): array
    {
        $totalWorkMinutes = $this->totalWorkMinutes($records);

        return [
            'total_work_minutes' => $totalWorkMinutes,
            'total_overtime_minutes' => $this->totalOvertimeMinutes($records),
            'avg_work_minutes' => $records->isEmpty() ? 0 : (int) round($totalWorkMinutes / $records->count()),
        ];
    }

    /**
     * 6ヶ月分の月別の労働時間・残業時間を古い月から返す。データの無い月は 0 にする。
     *
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array<int, array{month: string, work_minutes: int, overtime_minutes: int}>
     */
    private function monthlyTrend(Collection $records, Carbon $firstMonth): array
    {
        $recordsByMonth = $records->groupBy(fn (AttendanceRecord $attendanceRecord): string => $attendanceRecord->date->format('Y-m'));

        return collect(range(0, self::REPORT_MONTHS - 1))
            ->map(function (int $offset) use ($firstMonth, $recordsByMonth): array {
                $month = $firstMonth->copy()->addMonthsNoOverflow($offset);
                $monthRecords = $recordsByMonth->get($month->format('Y-m'), collect());

                return [
                    'month' => $month->format('Y/m'),
                    'work_minutes' => $this->totalWorkMinutes($monthRecords),
                    'overtime_minutes' => $this->totalOvertimeMinutes($monthRecords),
                ];
            })
            ->all();
    }

    /**
     * 遅刻（出勤が 9:00 より後）・早退（退勤が 18:00 より前）・長時間労働（労働時間が10時間超）の回数を返す。
     *
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array{late_count: int, early_leave_count: int, long_work_count: int}
     */
    private function anomalies(Collection $records): array
    {
        return [
            'late_count' => $records->filter(fn (AttendanceRecord $attendanceRecord): bool => $attendanceRecord->clock_in > self::WORK_START_TIME)->count(),
            'early_leave_count' => $records->filter(fn (AttendanceRecord $attendanceRecord): bool => $attendanceRecord->clock_out < self::WORK_END_TIME)->count(),
            'long_work_count' => $records->filter(fn (AttendanceRecord $attendanceRecord): bool => $attendanceRecord->workingMinutes() > self::LONG_WORK_MINUTES)->count(),
        ];
    }

    /**
     * 勤怠の労働時間の合計を返す。
     *
     * @param  Collection<int, AttendanceRecord>  $records
     * @return int 労働時間の合計（分）
     */
    private function totalWorkMinutes(Collection $records): int
    {
        return $records->sum(fn (AttendanceRecord $attendanceRecord): int => $attendanceRecord->workingMinutes());
    }

    /**
     * 勤怠ごとに1日8時間を超えた分を合計して返す。
     *
     * @param  Collection<int, AttendanceRecord>  $records
     * @return int 残業時間の合計（分）
     */
    private function totalOvertimeMinutes(Collection $records): int
    {
        return $records->sum(fn (AttendanceRecord $attendanceRecord): int => max(0, $attendanceRecord->workingMinutes() - self::REGULAR_WORK_MINUTES));
    }
}
