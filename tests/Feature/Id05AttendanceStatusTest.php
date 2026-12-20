<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * テストケース ID 5: ステータス確認機能
 */
class Id05AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_勤務外の場合_勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();

        $this->assertStatusIsShown($user, '勤務外');
    }

    public function test_出勤中の場合_勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->for($user)->create();

        $this->assertStatusIsShown($user, '出勤中');
    }

    public function test_休憩中の場合_勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = AttendanceRecord::factory()->working()->for($user)->create();
        AttendanceBreak::factory()->ongoing()->for($attendanceRecord)->create();

        $this->assertStatusIsShown($user, '休憩中');
    }

    public function test_退勤済の場合_勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create();

        $this->assertStatusIsShown($user, '退勤済');
    }

    private function assertStatusIsShown(User $user, string $status): void
    {
        $response = $this->actingAs($user)->get('/attendance');

        $response->assertOk();
        $response->assertSee('<p class="attendance__status--item">'.$status.'</p>', false);
    }
}
