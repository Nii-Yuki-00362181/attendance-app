<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationBreak;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\SplitsApplicationListTabs;
use Tests\TestCase;

/**
 * テストケース ID 15: 勤怠情報修正機能（管理者）
 */
class Id15AdminApplicationApprovalTest extends TestCase
{
    use RefreshDatabase;
    use SplitsApplicationListTabs;

    private User $admin;

    private User $firstUser;

    private User $secondUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->firstUser = User::factory()->create(['name' => '山田 太郎']);
        $this->secondUser = User::factory()->create(['name' => '佐藤 花子']);
    }

    #[TestDox('承認待ちの修正申請が全て表示されている')]
    public function test_all_pending_requests_are_displayed(): void
    {
        $this->createCorrectionApplication($this->firstUser, '2026-12-10', '電車遅延のため');
        $this->createCorrectionApplication($this->secondUser, '2026-12-11', '打刻漏れのため');
        $this->createCorrectionApplication($this->secondUser, '2026-12-12', '客先対応のため', approved: true);

        $pendingTab = $this->pendingTabHtml($this->actingAs($this->admin)->get('/stamp_correction_request/list'));

        $this->assertSame(2, substr_count($pendingTab, '<p class="table__description--item">承認待ち</p>'));
        $this->assertStringContainsString('山田 太郎', $pendingTab);
        $this->assertStringContainsString('2026/12/10', $pendingTab);
        $this->assertStringContainsString('電車遅延のため', $pendingTab);
        $this->assertStringContainsString('佐藤 花子', $pendingTab);
        $this->assertStringContainsString('2026/12/11', $pendingTab);
        $this->assertStringContainsString('打刻漏れのため', $pendingTab);
        $this->assertStringNotContainsString('客先対応のため', $pendingTab);
    }

    #[TestDox('承認済みの修正申請が全て表示されている')]
    public function test_all_approved_requests_are_displayed(): void
    {
        $this->createCorrectionApplication($this->firstUser, '2026-12-10', '電車遅延のため', approved: true);
        $this->createCorrectionApplication($this->secondUser, '2026-12-11', '打刻漏れのため', approved: true);
        $this->createCorrectionApplication($this->secondUser, '2026-12-12', '客先対応のため');

        $approvedTab = $this->approvedTabHtml($this->actingAs($this->admin)->get('/stamp_correction_request/list'));

        $this->assertSame(2, substr_count($approvedTab, '<p class="table__description--item">承認済み</p>'));
        $this->assertStringContainsString('山田 太郎', $approvedTab);
        $this->assertStringContainsString('2026/12/10', $approvedTab);
        $this->assertStringContainsString('電車遅延のため', $approvedTab);
        $this->assertStringContainsString('佐藤 花子', $approvedTab);
        $this->assertStringContainsString('2026/12/11', $approvedTab);
        $this->assertStringContainsString('打刻漏れのため', $approvedTab);
        $this->assertStringNotContainsString('客先対応のため', $approvedTab);
    }

    #[TestDox('修正申請の詳細内容が正しく表示されている')]
    public function test_request_detail_is_displayed(): void
    {
        $application = $this->createCorrectionApplication($this->firstUser, '2026-12-10', '電車遅延のため');
        $approveUrl = url('/stamp_correction_request/approve/'.$application->id);

        $this->actingAs($this->admin)->get('/stamp_correction_request/list')->assertSee('href="'.$approveUrl.'"', false);

        $response = $this->get($approveUrl);

        $response->assertOk();
        $response->assertSee('value="山田 太郎"', false);
        $response->assertSee('value="2026年"', false);
        $response->assertSee('value="12月10日"', false);
        $response->assertSeeInOrder(['value="10:00"', 'value="19:00"', 'value="12:30"', 'value="13:15"'], false);
        $response->assertSeeText('電車遅延のため');
        $response->assertSee('承認</button>', false);
    }

    #[TestDox('修正申請の承認処理が正しく行われる')]
    public function test_request_is_approved(): void
    {
        $application = $this->createCorrectionApplication($this->firstUser, '2026-12-10', '電車遅延のため');
        $approveUrl = '/stamp_correction_request/approve/'.$application->id;

        $this->actingAs($this->admin)->post($approveUrl)->assertRedirect($approveUrl);

        $application->refresh();
        $this->assertSame(Application::STATUS_APPROVED, $application->status);
        $this->assertNotNull($application->approved_at);

        $attendanceRecord = $application->attendanceRecord()->with('breaks')->first();
        $this->assertSame('10:00:00', $attendanceRecord->clock_in);
        $this->assertSame('19:00:00', $attendanceRecord->clock_out);
        $this->assertSame('電車遅延のため', $attendanceRecord->comment);
        $this->assertCount(1, $attendanceRecord->breaks);
        $this->assertSame('12:30:00', $attendanceRecord->breaks->first()->break_in);
        $this->assertSame('13:15:00', $attendanceRecord->breaks->first()->break_out);

        $response = $this->get($approveUrl);
        $response->assertSee('<p class="applied-form__item">承認済み</p>', false);
        $response->assertDontSee('承認</button>', false);
    }

    /**
     * 9:00〜18:00（休憩 12:00〜13:00）の勤怠に対して、10:00〜19:00（休憩 12:30〜13:15）への修正申請を作る。
     */
    private function createCorrectionApplication(User $user, string $date, string $comment, bool $approved = false): Application
    {
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['date' => $date]);
        AttendanceBreak::factory()->for($attendanceRecord)->create();

        $factory = Application::factory()->for($attendanceRecord)->state([
            'new_clock_in' => '10:00:00',
            'new_clock_out' => '19:00:00',
            'comment' => $comment,
        ]);
        $application = ($approved ? $factory->approved() : $factory)->create();
        ApplicationBreak::factory()->for($application)->create(['break_in' => '12:30:00', 'break_out' => '13:15:00']);

        return $application;
    }
}
