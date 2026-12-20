<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 13: 勤怠詳細情報取得・修正機能（管理者）
 */
class Id13AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AttendanceRecord $attendanceRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => '山田 太郎']);
        $this->attendanceRecord = AttendanceRecord::factory()->for($user)->create([
            'date' => '2026-12-10',
            'clock_in' => '08:45:00',
            'clock_out' => '17:30:00',
            'comment' => '直行のため',
        ]);
        AttendanceBreak::factory()->for($this->attendanceRecord)->create(['break_in' => '12:00:00', 'break_out' => '12:50:00']);
    }

    #[TestDox('勤怠詳細画面に表示されるデータが選択したものになっている')]
    public function test_selected_attendance_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/attendance/'.$this->attendanceRecord->id);

        $response->assertOk();
        $response->assertViewIs('admin.admin-detail');
        $response->assertSee('name="name" value="山田 太郎"', false);
        $response->assertSee('value="2026年"', false);
        $response->assertSee('name="new_date" value="12月10日"', false);
        $response->assertSeeInOrder([
            'name="new_clock_in"', 'value="08:45"',
            'name="new_clock_out"', 'value="17:30"',
            'name="new_break_in[0]"', 'value="12:00"',
            'name="new_break_out[0]"', 'value="12:50"',
        ], false);
        $response->assertSee('id="comment">直行のため</textarea>', false);
    }

    #[TestDox('出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される')]
    public function test_error_is_displayed_when_clock_in_is_after_clock_out(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_clock_in' => '19:00', 'new_clock_out' => '18:00'],
            'new_clock_in',
            '出勤時間もしくは退勤時間が不適切な値です',
        );
    }

    #[TestDox('休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される')]
    public function test_error_is_displayed_when_break_in_is_after_clock_out(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_break_in' => ['19:00'], 'new_break_out' => ['19:30']],
            'new_break_in.0',
            '休憩時間が不適切な値です',
        );
    }

    #[TestDox('休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される')]
    public function test_error_is_displayed_when_break_out_is_after_clock_out(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_break_in' => ['17:00'], 'new_break_out' => ['19:00']],
            'new_break_out.0',
            '休憩時間もしくは退勤時間が不適切な値です',
        );
    }

    #[TestDox('備考欄が未入力の場合のエラーメッセージが表示される')]
    public function test_error_is_displayed_when_comment_is_empty(): void
    {
        $this->assertCorrectionErrorIsShown(['comment' => ''], 'comment', '備考を記入してください');
    }

    /**
     * 正常な修正内容の一部を差し替えて管理者として保存し、エラーが表示され勤怠が変わらないことを確認する。
     *
     * @param  array<string, mixed>  $overrides
     */
    private function assertCorrectionErrorIsShown(array $overrides, string $field, string $message): void
    {
        $detailUrl = '/attendance/'.$this->attendanceRecord->id;

        $response = $this->actingAs($this->admin)->from($detailUrl)->post($detailUrl, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '打刻修正のため',
            ...$overrides,
        ]);

        $response->assertRedirect($detailUrl);
        $response->assertSessionHasErrors([$field => $message]);
        $this->get($detailUrl)->assertSeeText($message);
        $this->assertDatabaseHas('attendance_records', [
            'id' => $this->attendanceRecord->id,
            'clock_in' => '08:45:00',
            'clock_out' => '17:30:00',
        ]);
    }
}
