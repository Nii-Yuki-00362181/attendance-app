<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SplitsApplicationListTabs;
use Tests\TestCase;

/**
 * テストケース ID 11: 勤怠詳細情報修正機能（一般ユーザー）
 */
class Id11UserAttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;
    use SplitsApplicationListTabs;

    private User $user;

    private User $admin;

    private AttendanceRecord $attendanceRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => '山田 太郎']);
        $this->admin = User::factory()->admin()->create();
        $this->attendanceRecord = $this->createRecord('2026-12-10');
    }

    public function test_出勤時間が退勤時間より後になっている場合_エラーメッセージが表示される(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_clock_in' => '19:00', 'new_clock_out' => '18:00'],
            'new_clock_in',
            '出勤時間もしくは退勤時間が不適切な値です',
        );
    }

    public function test_休憩開始時間が退勤時間より後になっている場合_エラーメッセージが表示される(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_break_in' => ['19:00'], 'new_break_out' => ['19:30']],
            'new_break_in.0',
            '休憩時間が不適切な値です',
        );
    }

    public function test_休憩終了時間が退勤時間より後になっている場合_エラーメッセージが表示される(): void
    {
        $this->assertCorrectionErrorIsShown(
            ['new_break_in' => ['17:00'], 'new_break_out' => ['19:00']],
            'new_break_out.0',
            '休憩時間もしくは退勤時間が不適切な値です',
        );
    }

    public function test_備考欄が未入力の場合のエラーメッセージが表示される(): void
    {
        $this->assertCorrectionErrorIsShown(['comment' => ''], 'comment', '備考を記入してください');
    }

    public function test_修正申請処理が実行される(): void
    {
        $this->submitCorrection($this->attendanceRecord, ['comment' => '電車遅延のため'])
            ->assertRedirect('/attendance/'.$this->attendanceRecord->id);

        $application = Application::with('proposalBreaks')->sole();
        $this->assertSame(Application::STATUS_PENDING, $application->status);
        $this->assertSame('10:00', $application->new_clock_in);
        $this->assertSame('19:00', $application->new_clock_out);
        $this->assertSame('12:30:00', $application->proposalBreaks->sole()->break_in);

        $listResponse = $this->actingAs($this->admin)->get('/stamp_correction_request/list');
        $pendingTab = $this->pendingTabHtml($listResponse);
        $this->assertStringContainsString('山田 太郎', $pendingTab);
        $this->assertStringContainsString('2026/12/10', $pendingTab);
        $this->assertStringContainsString('電車遅延のため', $pendingTab);

        $approveResponse = $this->get('/stamp_correction_request/approve/'.$application->id);
        $approveResponse->assertOk();
        $approveResponse->assertSee('value="山田 太郎"', false);
        $approveResponse->assertSee('value="10:00"', false);
        $approveResponse->assertSee('value="19:00"', false);
        $approveResponse->assertSee('value="12:30"', false);
        $approveResponse->assertSeeText('電車遅延のため');
        $approveResponse->assertSee('承認</button>', false);
    }

    public function test_承認待ちにログインユーザーが行った申請が全て表示されていること(): void
    {
        $secondRecord = $this->createRecord('2026-12-11');
        $this->submitCorrection($this->attendanceRecord, ['comment' => '電車遅延のため']);
        $this->submitCorrection($secondRecord, ['comment' => '打刻漏れのため']);

        $pendingTab = $this->pendingTabHtml($this->get('/stamp_correction_request/list'));

        $this->assertSame(2, substr_count($pendingTab, '<p class="table__description--item">承認待ち</p>'));
        $this->assertStringContainsString('2026/12/10', $pendingTab);
        $this->assertStringContainsString('電車遅延のため', $pendingTab);
        $this->assertStringContainsString('2026/12/11', $pendingTab);
        $this->assertStringContainsString('打刻漏れのため', $pendingTab);
    }

    public function test_承認済みに管理者が承認した修正申請が全て表示されている(): void
    {
        $secondRecord = $this->createRecord('2026-12-11');
        $this->submitCorrection($this->attendanceRecord, ['comment' => '電車遅延のため']);
        $this->submitCorrection($secondRecord, ['comment' => '打刻漏れのため']);

        Application::all()->each(
            fn (Application $application) => $this->actingAs($this->admin)
                ->post('/stamp_correction_request/approve/'.$application->id)
        );

        $response = $this->actingAs($this->user)->get('/stamp_correction_request/list');
        $approvedTab = $this->approvedTabHtml($response);

        $this->assertSame(2, substr_count($approvedTab, '<p class="table__description--item">承認済み</p>'));
        $this->assertStringContainsString('2026/12/10', $approvedTab);
        $this->assertStringContainsString('電車遅延のため', $approvedTab);
        $this->assertStringContainsString('2026/12/11', $approvedTab);
        $this->assertStringContainsString('打刻漏れのため', $approvedTab);
        $this->assertStringNotContainsString('2026/12/10', $this->pendingTabHtml($response));
    }

    public function test_各申請の詳細を押下すると勤怠詳細画面に遷移する(): void
    {
        $this->submitCorrection($this->attendanceRecord, ['comment' => '電車遅延のため']);
        $applicationUrl = url('/application/'.Application::sole()->id);

        $this->get('/stamp_correction_request/list')->assertSee('href="'.$applicationUrl.'"', false);

        $this->get($applicationUrl)->assertRedirect('/attendance/'.$this->attendanceRecord->id);

        $response = $this->get('/attendance/'.$this->attendanceRecord->id);
        $response->assertOk();
        $response->assertViewIs('user.user-detail');
        $response->assertSee('value="12月10日"', false);
        $response->assertSeeText('承認待ちのため修正はできません。');
    }

    private function createRecord(string $date): AttendanceRecord
    {
        $attendanceRecord = AttendanceRecord::factory()->for($this->user)->create(['date' => $date]);
        AttendanceBreak::factory()->for($attendanceRecord)->create();

        return $attendanceRecord;
    }

    /**
     * 正常な修正内容の一部を差し替えて、ログインユーザーとして修正申請を送信する。
     *
     * @param  array<string, mixed>  $overrides
     */
    private function submitCorrection(AttendanceRecord $attendanceRecord, array $overrides = []): TestResponse
    {
        $detailUrl = '/attendance/'.$attendanceRecord->id;

        return $this->actingAs($this->user)->from($detailUrl)->post($detailUrl, [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'new_break_in' => ['12:30'],
            'new_break_out' => ['13:30'],
            'comment' => '電車遅延のため',
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function assertCorrectionErrorIsShown(array $overrides, string $field, string $message): void
    {
        $overrides = [...['new_clock_in' => '09:00', 'new_clock_out' => '18:00'], ...$overrides];
        $response = $this->submitCorrection($this->attendanceRecord, $overrides);

        $response->assertRedirect('/attendance/'.$this->attendanceRecord->id);
        $response->assertSessionHasErrors([$field => $message]);
        $this->get('/attendance/'.$this->attendanceRecord->id)->assertSeeText($message);
        $this->assertDatabaseCount('applications', 0);
    }
}
