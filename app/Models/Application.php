<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Application extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    protected $fillable = [
        'attendance_record_id',
        'user_id',
        'new_date',
        'new_clock_in',
        'new_clock_out',
        'comment',
        'status',
        'approved_at',
    ];

    protected $casts = [
        'new_date' => 'date:Y-m-d',
        'approved_at' => 'datetime',
    ];

    /**
     * 申請対象の勤怠。
     *
     * @return BelongsTo<AttendanceRecord, Application>
     */
    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    /**
     * 申請したユーザー。
     *
     * @return BelongsTo<User, Application>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 申請された修正後の休憩。
     *
     * @return HasMany<ApplicationBreak>
     */
    public function proposalBreaks(): HasMany
    {
        return $this->hasMany(ApplicationBreak::class);
    }

    /**
     * 承認待ちかどうかを返す。
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * 申請された出勤時刻を画面表示用の 'HH:MM' で返す。
     *
     * @return Attribute<string|null, never>
     */
    protected function newClockIn(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    /**
     * 申請された退勤時刻を画面表示用の 'HH:MM' で返す。
     *
     * @return Attribute<string|null, never>
     */
    protected function newClockOut(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    /**
     * 画面表示用の承認状態（承認待ち / 承認済み）を返す。
     *
     * @return Attribute<string, never>
     */
    protected function approvalStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->isPending() ? '承認待ち' : '承認済み');
    }

    /**
     * 申請日時（申請を作成した日時）を返す。
     *
     * @return Attribute<Carbon|null, never>
     */
    protected function applicationDate(): Attribute
    {
        return Attribute::get(fn (): ?Carbon => $this->created_at);
    }
}
