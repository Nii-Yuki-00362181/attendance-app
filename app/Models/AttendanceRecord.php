<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'comment',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    /**
     * 勤怠の持ち主のユーザー。
     *
     * @return BelongsTo<User, AttendanceRecord>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この勤怠の休憩。
     *
     * @return HasMany<AttendanceBreak>
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    /**
     * この勤怠に対する修正申請。
     *
     * @return HasMany<Application>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * この勤怠に対する承認待ちの修正申請（1件まで）。
     *
     * @return HasOne<Application>
     */
    public function pendingApplication(): HasOne
    {
        return $this->hasOne(Application::class)->where('status', Application::STATUS_PENDING);
    }

    /**
     * 終了済みの休憩の合計時間を返す。休憩は eager load 済みであることを想定する。
     *
     * @return int 休憩の合計時間（分）
     */
    public function breakMinutes(): int
    {
        return $this->breaks
            ->filter(fn (AttendanceBreak $break): bool => $break->break_out !== null)
            ->sum(fn (AttendanceBreak $break): int => Carbon::parse($break->break_in)->diffInMinutes(Carbon::parse($break->break_out)));
    }

    /**
     * 出勤から退勤までの時間から休憩を引いた労働時間を返す。
     *
     * @return int|null 労働時間（分）。退勤前は null
     */
    public function workingMinutes(): ?int
    {
        if ($this->clock_out === null) {
            return null;
        }

        $stayMinutes = Carbon::parse($this->clock_in)->diffInMinutes(Carbon::parse($this->clock_out));

        return max(0, $stayMinutes - $this->breakMinutes());
    }

    /**
     * 出勤・退勤・備考を更新し、休憩を指定の内容で作り直す（管理者の直接修正・申請の承認で使用）。
     *
     * @param  string  $clockIn  出勤時刻（HH:MM または HH:MM:SS）
     * @param  string  $clockOut  退勤時刻（HH:MM または HH:MM:SS）
     * @param  string|null  $comment  備考
     * @param  array<int, array{break_in: string, break_out: string}>  $breaks  作り直す休憩
     */
    public function applyCorrection(string $clockIn, string $clockOut, ?string $comment, array $breaks): void
    {
        DB::transaction(function () use ($clockIn, $clockOut, $comment, $breaks): void {
            $this->update([
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'comment' => $comment,
            ]);
            $this->breaks()->delete();
            $this->breaks()->createMany($breaks);
        });

        $this->load('breaks');
    }

    /**
     * 休憩の合計時間を 'HH:MM' で返す。
     *
     * @return Attribute<string, never>
     */
    protected function totalBreakTime(): Attribute
    {
        return Attribute::get(fn (): string => self::formatMinutes($this->breakMinutes()));
    }

    /**
     * 労働時間の合計を 'HH:MM' で返す。退勤前は null。
     *
     * @return Attribute<string|null, never>
     */
    protected function totalTime(): Attribute
    {
        return Attribute::get(function (): ?string {
            $workingMinutes = $this->workingMinutes();

            return $workingMinutes === null ? null : self::formatMinutes($workingMinutes);
        });
    }

    /**
     * 分を 'HH:MM' 形式の文字列にする。
     */
    private static function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
