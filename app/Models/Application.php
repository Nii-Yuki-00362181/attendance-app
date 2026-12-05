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

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function proposalBreaks(): HasMany
    {
        return $this->hasMany(ApplicationBreak::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    protected function newClockIn(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    protected function newClockOut(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    /**
     * 画面表示用の承認状態（承認待ち / 承認済み）を返す。
     */
    protected function approvalStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->isPending() ? '承認待ち' : '承認済み');
    }

    protected function applicationDate(): Attribute
    {
        return Attribute::get(fn (): ?Carbon => $this->created_at);
    }
}
