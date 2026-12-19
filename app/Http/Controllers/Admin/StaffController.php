<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AttendanceListService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    /**
     * 全一般ユーザーの氏名・メールアドレスの一覧を表示する。
     */
    public function index(): View
    {
        return view('admin.staff-list', [
            'users' => User::where('admin_status', false)->orderBy('id')->get(),
        ]);
    }

    /**
     * 指定スタッフの月次勤怠一覧を表示する。
     */
    public function attendance(Request $request, AttendanceListService $attendanceListService, int $id): View
    {
        $user = User::where('admin_status', false)->findOrFail($id);
        $month = $attendanceListService->resolveMonth($request->query('date'));

        return view('admin.staff-attendance-list', [
            'user' => $user,
            'date' => $month,
            'previousMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'formattedAttendanceRecords' => $attendanceListService->monthlyRows($user, $month),
        ]);
    }
}
