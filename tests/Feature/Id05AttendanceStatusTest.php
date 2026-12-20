<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 5: ステータス確認機能
 */
class Id05AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('勤務外の場合、勤怠ステータスが正しく表示される')]
    public function test_off_duty_status_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->assertStatusIsShown($user, '勤務外');
    }

    #[TestDox('出勤中の場合、勤怠ステータスが正しく表示される')]
    public function test_working_status_is_displayed(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->for($user)->create();

        $this->assertStatusIsShown($user, '出勤中');
    }

    #[TestDox('休憩中の場合、勤怠ステータスが正しく表示される')]
    public function test_on_break_status_is_displayed(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = AttendanceRecord::factory()->working()->for($user)->create();
        AttendanceBreak::factory()->ongoing()->for($attendanceRecord)->create();

        $this->assertStatusIsShown($user, '休憩中');
    }

    #[TestDox('退勤済の場合、勤怠ステータスが正しく表示される')]
    public function test_finished_status_is_displayed(): void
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
