<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 17: 公開API 読み取り系
 */
class Id17ApiReadTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('GET /api/v1/attendance-records で勤怠一覧が JSON で取得できる')]
    public function test_attendance_records_can_be_listed_as_json(): void
    {
        $this->seed(DatabaseSeeder::class);
        $total = AttendanceRecord::count();

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [['id', 'user_id', 'user_name', 'date', 'clock_in', 'clock_out', 'total_time', 'total_break_time', 'comment']],
            'links',
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ]);
        $response->assertJsonCount(20, 'data');
        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonPath('meta.total', $total);
        $response->assertJsonPath('meta.last_page', (int) ceil($total / 20));
    }

    #[TestDox('GET /api/v1/attendance-records/{attendanceRecord} で勤怠詳細が JSON で取得できる')]
    public function test_attendance_record_detail_can_be_shown_as_json(): void
    {
        $user = User::factory()->create(['name' => '山田 太郎']);
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['date' => '2026-12-10', 'comment' => '直行のため']);
        $attendanceBreak = AttendanceBreak::factory()->for($attendanceRecord)->create();
        $application = Application::factory()->for($attendanceRecord)->create(['comment' => '電車遅延のため']);

        $response = $this->getJson('/api/v1/attendance-records/'.$attendanceRecord->id);

        $response->assertOk();
        $response->assertJson([
            'data' => [
                'id' => $attendanceRecord->id,
                'user' => ['id' => $user->id, 'name' => '山田 太郎'],
                'date' => '2026-12-10',
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
                'total_time' => '08:00',
                'total_break_time' => '01:00',
                'comment' => '直行のため',
                'breaks' => [
                    ['id' => $attendanceBreak->id, 'break_in' => '12:00:00', 'break_out' => '13:00:00'],
                ],
                'applications' => [
                    ['id' => $application->id, 'status' => 'pending', 'comment' => '電車遅延のため'],
                ],
            ],
        ]);
    }

    #[TestDox('存在しない ID では 404 とエラー JSON が返る')]
    public function test_not_found_error_json_is_returned_for_missing_id(): void
    {
        $response = $this->getJson('/api/v1/attendance-records/99999');

        $response->assertNotFound();
        $response->assertExactJson(['error' => '勤怠情報が見つかりませんでした。']);
    }
}
