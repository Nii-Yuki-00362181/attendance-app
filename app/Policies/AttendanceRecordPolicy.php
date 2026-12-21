<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者はすべての勤怠を操作できる。
     *
     * @param  User  $user  操作するユーザー
     * @return bool|null 管理者なら true、一般ユーザーは null を返して各メソッドで判定する
     */
    public function before(User $user): ?bool
    {
        return $user->admin_status ? true : null;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ閲覧できる。
     *
     * @param  User  $user  操作するユーザー
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠
     * @return bool 自分の勤怠なら true
     */
    public function view(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ更新できる。
     *
     * @param  User  $user  操作するユーザー
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠
     * @return bool 自分の勤怠なら true
     */
    public function update(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ削除できる。
     *
     * @param  User  $user  操作するユーザー
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠
     * @return bool 自分の勤怠なら true
     */
    public function delete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }
}
