<?php

namespace Tests\Feature;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * テストケース ID 14: ユーザー情報取得機能（管理者）
 */
class Id14AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 10:00:00');
        $this->admin = User::factory()->admin()->create(['name' => '鈴木 一郎', 'email' => 'admin@example.com']);
        $this->staff = User::factory()->create(['name' => '山田 太郎', 'email' => 'user1@example.com']);
    }

    #[TestDox('管理者ユーザーが全一般ユーザーの「氏名」「メールアドレス」を確認できる')]
    public function test_admin_can_see_names_and_emails_of_all_general_users(): void
    {
        User::factory()->create(['name' => '佐藤 花子', 'email' => 'user2@example.com']);

        $response = $this->actingAs($this->admin)->get('/admin/staff/list');

        $response->assertOk();
        $response->assertSeeInOrder(['山田 太郎', 'user1@example.com']);
        $response->assertSeeInOrder(['佐藤 花子', 'user2@example.com']);
        $response->assertDontSee('admin@example.com');
    }

    #[TestDox('ユーザーの勤怠情報が正しく表示される')]
    public function test_staff_attendance_is_displayed(): void
    {
        $attendanceRecord = $this->createRecord('2026-12-10', '09:00:00', '18:30:00');
        AttendanceBreak::factory()->for($attendanceRecord)->create(['break_in' => '12:00:00', 'break_out' => '13:00:00']);
        AttendanceRecord::factory()->create(['date' => '2026-12-11', 'clock_in' => '07:07:00', 'clock_out' => '16:07:00']);

        $this->actingAs($this->admin)->get('/admin/staff/list')
            ->assertSee('href="'.url('/admin/attendance/staff/'.$this->staff->id).'"', false);

        $response = $this->get('/admin/attendance/staff/'.$this->staff->id);

        $response->assertOk();
        $response->assertSeeText('山田 太郎さんの勤怠');
        $response->assertSee('<p class="current-month">2026/12</p>', false);
        $response->assertSeeInOrder(['12/10(木)', '09:00', '18:30', '1:00', '8:30']);
        $response->assertDontSee('07:07');
    }

    #[TestDox('前月を押下した時に表示月の前月の情報が表示される')]
    public function test_previous_month_is_displayed_when_previous_link_is_clicked(): void
    {
        $this->createRecord('2026-11-10', '08:11:00', '17:11:00');
        $this->createRecord('2026-12-10', '08:12:00', '17:12:00');
        $staffUrl = '/admin/attendance/staff/'.$this->staff->id;

        $this->actingAs($this->admin)->get($staffUrl)->assertSee('href="?date=2026-11"', false);

        $response = $this->get($staffUrl.'?date=2026-11');

        $response->assertSee('<p class="current-month">2026/11</p>', false);
        $response->assertSeeInOrder(['11/10(火)', '08:11', '17:11']);
        $response->assertDontSee('08:12');
    }

    #[TestDox('翌月を押下した時に表示月の翌月の情報が表示される')]
    public function test_next_month_is_displayed_when_next_link_is_clicked(): void
    {
        $this->createRecord('2026-12-10', '08:12:00', '17:12:00');
        $this->createRecord('2027-01-05', '08:01:00', '17:01:00');
        $staffUrl = '/admin/attendance/staff/'.$this->staff->id;

        $this->actingAs($this->admin)->get($staffUrl)->assertSee('href="?date=2027-01"', false);

        $response = $this->get($staffUrl.'?date=2027-01');

        $response->assertSee('<p class="current-month">2027/01</p>', false);
        $response->assertSeeInOrder(['01/05(火)', '08:01', '17:01']);
        $response->assertDontSee('08:12');
    }

    #[TestDox('詳細を押下すると、その日の勤怠詳細画面に遷移する')]
    public function test_detail_link_opens_attendance_detail_of_the_day(): void
    {
        $attendanceRecord = $this->createRecord('2026-12-10', '09:00:00', '18:00:00');
        $detailUrl = url('/attendance/'.$attendanceRecord->id);

        $this->actingAs($this->admin)->get('/admin/attendance/staff/'.$this->staff->id)
            ->assertSee('href="'.$detailUrl.'"', false);

        $response = $this->get($detailUrl);

        $response->assertOk();
        $response->assertViewIs('admin.admin-detail');
        $response->assertSee('name="name" value="山田 太郎"', false);
        $response->assertSee('name="new_date" value="12月10日"', false);
    }

    private function createRecord(string $date, string $clockIn, string $clockOut): AttendanceRecord
    {
        return AttendanceRecord::factory()->for($this->staff)->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
    }
}
