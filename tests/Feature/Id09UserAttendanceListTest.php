<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * テストケース ID 9: 勤怠一覧情報取得機能（一般ユーザー）
 */
class Id09UserAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 10:00:00');
        $this->user = User::factory()->create();
    }

    public function test_自分が行った勤怠情報が全て表示されている(): void
    {
        $this->createRecord('2026-12-01', '08:01:00', '17:01:00');
        $this->createRecord('2026-12-02', '08:02:00', '17:02:00');
        $this->createRecord('2026-12-03', '08:03:00', '17:03:00');
        AttendanceRecord::factory()->create(['date' => '2026-12-04', 'clock_in' => '07:07:00', 'clock_out' => '16:07:00']);

        $response = $this->actingAs($this->user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSeeInOrder([
            '12/01(火)', '08:01', '17:01',
            '12/02(水)', '08:02', '17:02',
            '12/03(木)', '08:03', '17:03',
        ]);
        $response->assertDontSee('07:07');
    }

    public function test_勤怠一覧画面に遷移した際に現在の月が表示される(): void
    {
        $response = $this->actingAs($this->user)->get('/attendance/list');

        $response->assertSee('<p class="current-month">2026/12</p>', false);
        $response->assertSeeInOrder(['12/01(火)', '12/31(木)']);
    }

    public function test_前月を押下した時に表示月の前月の情報が表示される(): void
    {
        $this->createRecord('2026-11-10', '08:11:00', '17:11:00');
        $this->createRecord('2026-12-10', '08:12:00', '17:12:00');

        $this->actingAs($this->user)->get('/attendance/list')->assertSee('href="?date=2026-11"', false);

        $response = $this->get('/attendance/list?date=2026-11');

        $response->assertSee('<p class="current-month">2026/11</p>', false);
        $response->assertSeeInOrder(['11/10(火)', '08:11', '17:11']);
        $response->assertDontSee('08:12');
    }

    public function test_翌月を押下した時に表示月の翌月の情報が表示される(): void
    {
        $this->createRecord('2026-12-10', '08:12:00', '17:12:00');
        $this->createRecord('2027-01-05', '08:01:00', '17:01:00');

        $this->actingAs($this->user)->get('/attendance/list')->assertSee('href="?date=2027-01"', false);

        $response = $this->get('/attendance/list?date=2027-01');

        $response->assertSee('<p class="current-month">2027/01</p>', false);
        $response->assertSeeInOrder(['01/05(火)', '08:01', '17:01']);
        $response->assertDontSee('08:12');
    }

    public function test_詳細を押下すると_その日の勤怠詳細画面に遷移する(): void
    {
        $attendanceRecord = $this->createRecord('2026-12-10', '09:00:00', '18:00:00');
        $detailUrl = url('/attendance/'.$attendanceRecord->id);

        $this->actingAs($this->user)->get('/attendance/list')->assertSee('href="'.$detailUrl.'"', false);

        $response = $this->get($detailUrl);

        $response->assertOk();
        $response->assertViewIs('user.user-detail');
        $response->assertSee('value="12月10日"', false);
    }

    private function createRecord(string $date, string $clockIn, string $clockOut): AttendanceRecord
    {
        return AttendanceRecord::factory()->for($this->user)->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
    }
}
