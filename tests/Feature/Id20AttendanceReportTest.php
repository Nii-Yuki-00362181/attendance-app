<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 20: マイ勤怠レポート機能
 */
class Id20AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 20:00:00');
        $this->user = User::factory()->create();
    }

    #[TestDox('ゲストはレポートページにアクセスできない')]
    public function test_guest_cannot_access_report(): void
    {
        $this->get('/attendance/report')->assertRedirect('/login');
    }

    #[TestDox('認証ユーザーの統計情報が正しく計算される')]
    public function test_statistics_are_calculated_correctly(): void
    {
        // 当月: 通常 8h / 残業 10h / 遅刻 7.5h / 早退 7h / 長時間 12h（すべて休憩 1h を含む）
        $this->createRecord('2026-12-01', '09:00:00', '18:00:00');
        $this->createRecord('2026-12-02', '09:00:00', '20:00:00');
        $this->createRecord('2026-12-03', '09:30:00', '18:00:00');
        $this->createRecord('2026-12-04', '09:00:00', '17:00:00');
        $this->createRecord('2026-12-07', '08:00:00', '21:00:00');
        // 前月: 通常 8h × 2日
        $this->createRecord('2026-11-02', '09:00:00', '18:00:00');
        $this->createRecord('2026-11-03', '09:00:00', '18:00:00');
        // 集計対象外: 6ヶ月より前の勤怠、退勤前の勤怠、他ユーザーの勤怠
        $this->createRecord('2026-06-30', '09:00:00', '18:00:00');
        AttendanceRecord::factory()->working()->for($this->user)->create(['date' => '2026-12-21', 'clock_in' => '10:00:00']);
        AttendanceRecord::factory()->create(['date' => '2026-12-01', 'clock_in' => '07:00:00', 'clock_out' => '22:00:00']);

        $expectedSummary = [
            'total_work_minutes' => 3630,
            'total_overtime_minutes' => 360,
            'avg_work_minutes' => 519,
        ];
        $expectedMonthlyTrend = [
            ['month' => '2026/07', 'work_minutes' => 0, 'overtime_minutes' => 0],
            ['month' => '2026/08', 'work_minutes' => 0, 'overtime_minutes' => 0],
            ['month' => '2026/09', 'work_minutes' => 0, 'overtime_minutes' => 0],
            ['month' => '2026/10', 'work_minutes' => 0, 'overtime_minutes' => 0],
            ['month' => '2026/11', 'work_minutes' => 960, 'overtime_minutes' => 0],
            ['month' => '2026/12', 'work_minutes' => 2670, 'overtime_minutes' => 360],
        ];
        $expectedAnomalies = [
            'late_count' => 1,
            'early_leave_count' => 1,
            'long_work_count' => 1,
        ];

        $this->actingAs($this->user)->getJson('/attendance/report')
            ->assertOk()
            ->assertExactJson([
                'summary' => $expectedSummary,
                'monthly_trend' => $expectedMonthlyTrend,
                'anomalies' => $expectedAnomalies,
            ]);

        $response = $this->get('/attendance/report');
        $response->assertOk();
        $response->assertViewIs('reports.index');
        $response->assertViewHas('summary', $expectedSummary);
        $response->assertViewHas('monthlyTrend', $expectedMonthlyTrend);
        $response->assertViewHas('anomalies', $expectedAnomalies);
        $response->assertSeeInOrder(['60h 30m', '6h 0m', '8h 39m', '1 回', '1 回', '1 日']);
    }

    #[TestDox('勤怠記録がないユーザーで安全に処理される')]
    public function test_user_without_records_is_handled_safely(): void
    {
        $response = $this->actingAs($this->user)->getJson('/attendance/report');

        $response->assertOk();
        $response->assertJsonPath('summary', [
            'total_work_minutes' => 0,
            'total_overtime_minutes' => 0,
            'avg_work_minutes' => 0,
        ]);
        $response->assertJsonPath('anomalies', [
            'late_count' => 0,
            'early_leave_count' => 0,
            'long_work_count' => 0,
        ]);
        $response->assertJsonCount(6, 'monthly_trend');
        collect($response->json('monthly_trend'))->each(function (array $row): void {
            $this->assertSame(0, $row['work_minutes']);
            $this->assertSame(0, $row['overtime_minutes']);
        });

        $this->get('/attendance/report')->assertOk()->assertSeeInOrder(['0h 0m', '0h 0m', '0h 0m', '0 回', '0 回', '0 日']);
    }

    /**
     * 休憩 12:00〜13:00 付きの退勤済みの勤怠を作る。
     */
    private function createRecord(string $date, string $clockIn, string $clockOut): void
    {
        $attendanceRecord = AttendanceRecord::factory()->for($this->user)->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
        AttendanceBreak::factory()->for($attendanceRecord)->create();
    }
}
