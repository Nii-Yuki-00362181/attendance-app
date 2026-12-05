<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'user2@example.com')->firstOrFail();

        $recentRecords = $user->attendanceRecords()
            ->with('breaks')
            ->orderByDesc('date')
            ->take(3)
            ->get();

        $recentRecords->take(2)->each(fn (AttendanceRecord $attendanceRecord) => $this->createPendingApplication($attendanceRecord));
        $recentRecords->slice(2)->each(fn (AttendanceRecord $attendanceRecord) => $this->createApprovedApplication($attendanceRecord));
    }

    /**
     * 9:00〜18:00 への修正を求める承認待ちの申請を作成する。
     */
    private function createPendingApplication(AttendanceRecord $attendanceRecord): void
    {
        $application = $this->createApplication($attendanceRecord, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '電車遅延のため',
            'status' => Application::STATUS_PENDING,
        ]);

        $application->proposalBreaks()->create(['break_in' => '12:00', 'break_out' => '13:00']);
    }

    /**
     * 承認済みの申請を作成する。勤怠は承認後の状態（申請内容と同じ）にそろえる。
     */
    private function createApprovedApplication(AttendanceRecord $attendanceRecord): void
    {
        $comment = '退勤の打刻漏れのため';
        $attendanceRecord->update(['comment' => $comment]);

        $application = $this->createApplication($attendanceRecord, [
            'new_clock_in' => $attendanceRecord->clock_in,
            'new_clock_out' => $attendanceRecord->clock_out,
            'comment' => $comment,
            'status' => Application::STATUS_APPROVED,
            'approved_at' => $attendanceRecord->date->copy()->addDays(2)->setTime(10, 0)->min(now()),
        ]);

        $application->proposalBreaks()->createMany(
            $attendanceRecord->breaks
                ->map(fn ($break) => ['break_in' => $break->break_in, 'break_out' => $break->break_out])
                ->all()
        );
    }

    /**
     * 勤怠日の翌日に申請した扱いで申請を作成する（現在時刻は超えない）。
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createApplication(AttendanceRecord $attendanceRecord, array $attributes): Application
    {
        $application = new Application([
            'attendance_record_id' => $attendanceRecord->id,
            'user_id' => $attendanceRecord->user_id,
            'new_date' => $attendanceRecord->date->format('Y-m-d'),
            ...$attributes,
        ]);
        $application->created_at = $attendanceRecord->date->copy()->addDay()->setTime(9, 30)->min(now());
        $application->save();

        return $application;
    }
}
