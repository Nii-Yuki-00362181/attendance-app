<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * テストケース ID 10: 勤怠詳細情報取得機能（一般ユーザー）
 */
class Id10UserAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private AttendanceRecord $attendanceRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => '山田 太郎']);
        $this->attendanceRecord = AttendanceRecord::factory()->for($this->user)->create([
            'date' => '2026-12-10',
            'clock_in' => '08:45:00',
            'clock_out' => '17:30:00',
        ]);
        AttendanceBreak::factory()->for($this->attendanceRecord)->create(['break_in' => '12:00:00', 'break_out' => '12:50:00']);
        AttendanceBreak::factory()->for($this->attendanceRecord)->create(['break_in' => '15:00:00', 'break_out' => '15:10:00']);
    }

    public function test_勤怠詳細画面の名前がログインユーザーの氏名になっている(): void
    {
        $this->openDetail()->assertSee('name="name" value="山田 太郎"', false);
    }

    public function test_勤怠詳細画面の日付が選択した日付になっている(): void
    {
        $response = $this->openDetail();

        $response->assertSee('value="2026年"', false);
        $response->assertSee('name="new_date" value="12月10日"', false);
    }

    public function test_出勤・退勤にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $response = $this->openDetail();

        $response->assertSee('name="new_clock_in" value="08:45"', false);
        $response->assertSee('name="new_clock_out" value="17:30"', false);
    }

    public function test_休憩にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $response = $this->openDetail();

        $response->assertSee('name="new_break_in[0]" value="12:00"', false);
        $response->assertSee('name="new_break_out[0]" value="12:50"', false);
        $response->assertSee('name="new_break_in[1]" value="15:00"', false);
        $response->assertSee('name="new_break_out[1]" value="15:10"', false);
    }

    private function openDetail(): TestResponse
    {
        $response = $this->actingAs($this->user)->get('/attendance/'.$this->attendanceRecord->id);
        $response->assertOk();

        return $response;
    }
}
