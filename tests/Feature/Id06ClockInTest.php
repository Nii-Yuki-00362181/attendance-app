<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 6: 出勤機能
 */
class Id06ClockInTest extends TestCase
{
    use RefreshDatabase;

    private const CLOCK_IN_BUTTON = 'value="clock_in">出勤</button>';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 09:00:00');
    }

    #[TestDox('出勤ボタンが正しく機能する')]
    public function test_clock_in_button_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/attendance')->assertSee(self::CLOCK_IN_BUTTON, false);

        $this->post('/attendance', ['action' => 'clock_in'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">出勤中</p>', false);
    }

    #[TestDox('出勤は一日一回のみできる')]
    public function test_user_can_clock_in_only_once_a_day(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('<p class="attendance__status--item">退勤済</p>', false);
        $response->assertDontSee(self::CLOCK_IN_BUTTON, false);
    }

    #[TestDox('出勤時刻が勤怠一覧画面で確認できる')]
    public function test_clock_in_time_is_displayed_on_attendance_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/attendance', ['action' => 'clock_in']);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-21',
            'clock_in' => '09:00:00',
        ]);
        $this->get('/attendance/list')->assertSeeInOrder(['12/21(月)', '09:00']);
    }
}
