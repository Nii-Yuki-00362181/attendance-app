<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_休憩ボタンが正しく機能する(): void
    {
        $this->actingAs($this->user)->get('/attendance')->assertSee(self::BREAK_IN_BUTTON, false);

        $this->post('/attendance', ['action' => 'break_in'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">休憩中</p>', false);
    }

    public function test_休憩は一日に何回でもできる(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);

        $this->get('/attendance')->assertSee(self::BREAK_IN_BUTTON, false);
    }

    public function test_休憩戻ボタンが正しく機能する(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee(self::BREAK_OUT_BUTTON, false);

        $this->post('/attendance', ['action' => 'break_out'])->assertRedirect('/attendance');

        $this->get('/attendance')->assertSee('<p class="attendance__status--item">出勤中</p>', false);
    }

    public function test_休憩戻は一日に何回でもできる(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);
        $this->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee(self::BREAK_OUT_BUTTON, false);
    }

    public function test_休憩時刻が勤怠一覧画面で確認できる(): void
    {
        $this->actingAs($this->user)->post('/attendance', ['action' => 'break_in']);
        Carbon::setTestNow('2026-12-21 12:45:00');
        $this->post('/attendance', ['action' => 'break_out']);

        $this->assertDatabaseHas('breaks', ['break_in' => '12:00:00', 'break_out' => '12:45:00']);
        $this->get('/attendance/list')->assertSeeInOrder(['12/21(月)', '09:00', '0:45']);
    }
}
