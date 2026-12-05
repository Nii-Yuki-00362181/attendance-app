<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function pendingApplication(): HasOne
    {
        return $this->hasOne(Application::class)->where('status', Application::STATUS_PENDING);
    }

    /**
     * 終了済みの休憩の合計時間（分）を返す。
     */
    public function breakMinutes(): int
    {
        return $this->breaks
            ->filter(fn (AttendanceBreak $break): bool => $break->break_out !== null)
            ->sum(fn (AttendanceBreak $break): int => Carbon::parse($break->break_in)->diffInMinutes(Carbon::parse($break->break_out)));
    }

    /**
     * 労働時間（分）を返す。退勤前は null。
     */
    public function workingMinutes(): ?int
    {
        if ($this->clock_out === null) {
            return null;
        }

        $stayMinutes = Carbon::parse($this->clock_in)->diffInMinutes(Carbon::parse($this->clock_out));

        return max(0, $stayMinutes - $this->breakMinutes());
    }

    protected function totalBreakTime(): Attribute
    {
        return Attribute::get(fn (): string => self::formatMinutes($this->breakMinutes()));
    }

    protected function totalTime(): Attribute
    {
        return Attribute::get(function (): ?string {
            $workingMinutes = $this->workingMinutes();

            return $workingMinutes === null ? null : self::formatMinutes($workingMinutes);
        });
    }

    private static function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
