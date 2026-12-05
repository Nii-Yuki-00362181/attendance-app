<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceRecordSeeder extends Seeder
{
    private const SEED_MONTHS = 6;

    public function run(): void
    {
        $this->seedIntentionalRecords(User::where('email', 'user1@example.com')->firstOrFail());

        User::whereIn('email', ['user2@example.com', 'user3@example.com'])
            ->get()
            ->each(fn (User $user) => $this->seedRealisticRecords($user));
    }

    /**
     * user1 に、マイ勤怠レポートの予測値と一致する意図的なデータを作成する。
     */
    private function seedIntentionalRecords(User $user): void
    {
        $currentMonth = now()->startOfMonth();

        collect(range(self::SEED_MONTHS - 1, 1))
            ->flatMap(fn (int $monthsAgo) => $this->weekdaysOf($currentMonth->copy()->subMonthsNoOverflow($monthsAgo))->take(15))
            ->each(fn (Carbon $date) => $this->createRecord($user, $date, '09:00', '18:00', [['12:00', '13:00']]));

        $currentMonthPatterns = collect()
            ->concat(array_fill(0, 10, ['09:00', '18:00']))
            ->concat(array_fill(0, 3, ['09:00', '20:00']))
            ->concat(array_fill(0, 2, ['09:30', '18:00']))
            ->push(['09:00', '17:00'])
            ->push(['08:00', '21:00']);

        $this->weekdaysOf($currentMonth)
            ->take($currentMonthPatterns->count())
            ->values()
            ->each(function (Carbon $date, int $index) use ($user, $currentMonthPatterns) {
                [$clockIn, $clockOut] = $currentMonthPatterns[$index];
                $this->createRecord($user, $date, $clockIn, $clockOut, [['12:00', '13:00']]);
            });
    }

    /**
     * 過去5ヶ月〜当月の昨日までの平日に、ばらつきのある勤怠を作成する（一部の日は欠勤）。
     */
    private function seedRealisticRecords(User $user): void
    {
        $currentMonth = now()->startOfMonth();

        collect(range(self::SEED_MONTHS - 1, 0))
            ->flatMap(fn (int $monthsAgo) => $this->weekdaysOf($currentMonth->copy()->subMonthsNoOverflow($monthsAgo)))
            ->filter(fn (Carbon $date) => $date->lt(today()))
            ->reject(fn () => fake()->boolean(10))
            ->each(function (Carbon $date) use ($user) {
                $clockIn = Carbon::parse('08:45')->addMinutes(fake()->numberBetween(0, 30))->format('H:i');
                $clockOut = Carbon::parse('17:50')->addMinutes(fake()->numberBetween(0, 100))->format('H:i');
                $breaks = fake()->boolean(20)
                    ? [['12:00', '13:00'], ['15:00', '15:15']]
                    : [['12:00', '13:00']];

                $this->createRecord($user, $date, $clockIn, $clockOut, $breaks);
            });
    }

    /**
     * 指定月の平日の日付一覧を返す。
     */
    private function weekdaysOf(Carbon $month): Collection
    {
        return collect(CarbonPeriod::create($month->copy()->startOfMonth(), $month->copy()->endOfMonth()))
            ->map(fn ($date) => Carbon::instance($date))
            ->filter(fn (Carbon $date) => $date->isWeekday())
            ->values();
    }

    /**
     * 勤怠1日分と休憩を作成する。
     *
     * @param  array<int, array{0: string, 1: string}>  $breaks  休憩の [開始, 終了] の配列
     */
    private function createRecord(User $user, Carbon $date, string $clockIn, string $clockOut, array $breaks): void
    {
        $attendanceRecord = $user->attendanceRecords()->create([
            'date' => $date->format('Y-m-d'),
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        $attendanceRecord->breaks()->createMany(
            collect($breaks)->map(fn (array $break) => ['break_in' => $break[0], 'break_out' => $break[1]])->all()
        );
    }
}
