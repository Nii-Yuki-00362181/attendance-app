<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestDox;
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

    #[TestDox('勤怠詳細画面の名前がログインユーザーの氏名になっている')]
    public function test_name_is_logged_in_user_name(): void
    {
        $this->openDetail()->assertSee('name="name" value="山田 太郎"', false);
    }

    #[TestDox('勤怠詳細画面の日付が選択した日付になっている')]
    public function test_date_is_selected_date(): void
    {
        $response = $this->openDetail();

        $response->assertSee('value="2026年"', false);
        $response->assertSee('name="new_date" value="12月10日"', false);
    }

    #[TestDox('出勤・退勤にて記されている時間がログインユーザーの打刻と一致している')]
    public function test_clock_in_and_clock_out_match_user_stamps(): void
    {
        $response = $this->openDetail();

        $response->assertSee('name="new_clock_in" value="08:45"', false);
        $response->assertSee('name="new_clock_out" value="17:30"', false);
    }

    #[TestDox('休憩にて記されている時間がログインユーザーの打刻と一致している')]
    public function test_breaks_match_user_stamps(): void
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
