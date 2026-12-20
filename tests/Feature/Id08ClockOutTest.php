<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 8: 退勤機能
 */
class Id08ClockOutTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('退勤ボタンが正しく機能する')]
    public function test_clock_out_button_works(): void
    {
        Carbon::setTestNow('2026-12-21 18:00:00');
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->for($user)->create();

        $this->actingAs($user)->get('/attendance')->assertSee('value="clock_out">退勤</button>', false);

        $this->post('/attendance', ['action' => 'clock_out'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">退勤済</p>', false);
    }

    #[TestDox('退勤時刻が勤怠一覧画面で確認できる')]
    public function test_clock_out_time_is_displayed_on_attendance_list(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow('2026-12-21 09:00:00');
        $this->actingAs($user)->post('/attendance', ['action' => 'clock_in']);
        Carbon::setTestNow('2026-12-21 18:30:00');
        $this->post('/attendance', ['action' => 'clock_out']);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-21',
            'clock_out' => '18:30:00',
        ]);
        $this->get('/attendance/list')->assertSeeInOrder(['12/21(月)', '09:00', '18:30']);
    }
}
