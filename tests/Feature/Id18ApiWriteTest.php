<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 18: 公開API 書き込み系
 */
class Id18ApiWriteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user, ['*']);
    }

    #[TestDox('POST /api/v1/attendance-records で勤怠が作成される')]
    public function test_attendance_record_is_created(): void
    {
        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => 'API から登録',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.user_id', $this->user->id);
        $response->assertJsonPath('data.date', '2026-12-10');
        $this->assertDatabaseHas('attendance_records', [
            'id' => $response->json('data.id'),
            'user_id' => $this->user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => 'API から登録',
        ]);
    }

    #[TestDox('バリデーションエラー時に 422 と日本語エラーメッセージが返る')]
    public function test_validation_errors_are_returned_in_japanese(): void
    {
        AttendanceRecord::factory()->for($this->user)->create(['date' => '2026-12-10']);

        $this->postJson('/api/v1/attendance-records', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date' => '勤怠日は必須です。',
                'clock_in' => '出勤時刻は必須です。',
            ]);

        $this->postJson('/api/v1/attendance-records', [
            'date' => '2026/12/11',
            'clock_in' => '9:00',
            'clock_out' => '18:00',
            'comment' => str_repeat('あ', 256),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date' => '勤怠日は YYYY-MM-DD 形式で指定してください。',
                'clock_in' => '出勤時刻は HH:MM:SS 形式で指定してください。',
                'clock_out' => '退勤時刻は HH:MM:SS 形式で指定してください。',
                'comment' => '備考は 255 文字以内で入力してください。',
            ]);

        $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-10',
            'clock_in' => '18:00:00',
            'clock_out' => '09:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date' => 'この日付の勤怠は既に登録されています。',
                'clock_out' => '退勤時刻は出勤時刻より後の時刻を指定してください。',
            ]);

        $this->assertDatabaseCount('attendance_records', 1);
    }

    #[TestDox('PUT /api/v1/attendance-records/{attendanceRecord} で勤怠が更新される')]
    public function test_attendance_record_is_updated(): void
    {
        $attendanceRecord = AttendanceRecord::factory()->for($this->user)->create(['date' => '2026-12-10']);

        $response = $this->putJson('/api/v1/attendance-records/'.$attendanceRecord->id, [
            'clock_in' => '10:00:00',
            'clock_out' => '19:30:00',
            'comment' => '打刻修正',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.clock_in', '10:00:00');
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'date' => '2026-12-10',
            'clock_in' => '10:00:00',
            'clock_out' => '19:30:00',
            'comment' => '打刻修正',
        ]);

        $this->putJson('/api/v1/attendance-records/99999', ['comment' => '打刻修正'])
            ->assertNotFound()
            ->assertExactJson(['error' => '勤怠情報が見つかりませんでした。']);
    }

    #[TestDox('DELETE /api/v1/attendance-records/{attendanceRecord} で勤怠が削除される')]
    public function test_attendance_record_is_deleted(): void
    {
        $attendanceRecord = AttendanceRecord::factory()->for($this->user)->create();
        AttendanceBreak::factory()->for($attendanceRecord)->create();

        $this->deleteJson('/api/v1/attendance-records/'.$attendanceRecord->id)->assertNoContent();

        $this->assertModelMissing($attendanceRecord);
        $this->assertDatabaseCount('breaks', 0);

        $this->deleteJson('/api/v1/attendance-records/99999')
            ->assertNotFound()
            ->assertExactJson(['error' => '勤怠情報が見つかりませんでした。']);
    }
}
