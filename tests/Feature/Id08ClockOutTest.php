<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * テストケース ID 8: 退勤機能
 */
class Id08ClockOutTest extends TestCase
{
    use RefreshDatabase;

    public function test_退勤ボタンが正しく機能する(): void
    {
        Carbon::setTestNow('2026-12-21 18:00:00');
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->for($user)->create();

        $this->actingAs($user)->get('/attendance')->assertSee('value="clock_out">退勤</button>', false);

        $this->post('/attendance', ['action' => 'clock_out'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">退勤済</p>', false);
    }

    public function test_退勤時刻が勤怠一覧画面で確認できる(): void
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
