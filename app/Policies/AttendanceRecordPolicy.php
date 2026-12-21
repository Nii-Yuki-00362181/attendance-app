<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者はすべての勤怠を操作できる。
     */
    public function before(User $user): ?bool
    {
        return $user->admin_status ? true : null;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ閲覧できる。
     */
    public function view(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ更新できる。
     */
    public function update(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 一般ユーザーは自分の勤怠だけ削除できる。
     */
    public function delete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }
}
