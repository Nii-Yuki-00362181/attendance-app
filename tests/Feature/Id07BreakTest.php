<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 7: 休憩機能
 */
class Id07BreakTest extends TestCase
{
    use RefreshDatabase;

    private const BREAK_IN_BUTTON = 'value="break_in">休憩入</button>';

    private const BREAK_OUT_BUTTON = 'value="break_out">休憩戻</button>';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 12:00:00');
        $this->user = User::factory()->create();
        AttendanceRecord::factory()->working()->for($this->user)->create(['clock_in' => '09:00:00']);
    }

    #[TestDox('休憩ボタンが正しく機能する')]
    public function test_break_in_button_works(): void
    {
        $this->actingAs($this->user)->get('/attendance')->assertSee(self::BREAK_IN_BUTTON, false);

        $this->post('/attendance', ['action' => 'break_in'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">休憩中</p>', false);
    }

    #[TestDox('休憩は一日に何回でもできる')]
    public function test_user_can_take_breaks_many_times_a_day(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);

        $this->get('/attendance')->assertSee(self::BREAK_IN_BUTTON, false);
    }

    #[TestDox('休憩戻ボタンが正しく機能する')]
    public function test_break_out_button_works(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee(self::BREAK_OUT_BUTTON, false);

        $this->post('/attendance', ['action' => 'break_out'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">出勤中</p>', false);
    }

    #[TestDox('休憩戻は一日に何回でもできる')]
    public function test_user_can_end_breaks_many_times_a_day(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);
        $this->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee(self::BREAK_OUT_BUTTON, false);
    }

    #[TestDox('休憩時刻が勤怠一覧画面で確認できる')]
    public function test_break_time_is_displayed_on_attendance_list(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        Carbon::setTestNow('2026-12-21 12:45:00');
        $this->post('/attendance', ['action' => 'break_out']);

        $this->assertDatabaseHas('breaks', ['break_in' => '12:00:00', 'break_out' => '12:45:00']);
        $this->get('/attendance/list')->assertSeeInOrder(['12/21(月)', '09:00', '0:45']);
    }
}
