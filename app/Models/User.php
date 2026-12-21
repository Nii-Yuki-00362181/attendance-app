<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    public const STATUS_OFF_DUTY = '勤務外';

    public const STATUS_WORKING = '出勤中';

    public const STATUS_ON_BREAK = '休憩中';

    public const STATUS_FINISHED = '退勤済';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'admin_status' => 'boolean',
    ];

    /**
     * ユーザーの勤怠。
     *
     * @return HasMany<AttendanceRecord>
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * ユーザーが行った修正申請。
     *
     * @return HasMany<Application>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * 当日の勤怠から勤務ステータス（勤務外 / 出勤中 / 休憩中 / 退勤済）を返す。
     *
     * @return Attribute<string, never>
     */
    protected function attendanceStatus(): Attribute
    {
        return Attribute::get(function (): string {
            $todayRecord = $this->attendanceRecords()
                ->with('breaks')
                ->whereDate('date', today())
                ->first();

            if ($todayRecord === null) {
                return self::STATUS_OFF_DUTY;
            }

            if ($todayRecord->clock_out !== null) {
                return self::STATUS_FINISHED;
            }

            return $todayRecord->breaks->contains(fn (AttendanceBreak $break): bool => $break->break_out === null)
                ? self::STATUS_ON_BREAK
                : self::STATUS_WORKING;
        });
    }
}
