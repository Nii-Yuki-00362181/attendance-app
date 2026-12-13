<?php

namespace App\Http\Controllers;

use App\Http\Requests\StampRequest;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * 勤怠登録（打刻）画面を表示する。
     */
    public function index(Request $request): View
    {
        return view('user.attendance-register', [
            'user' => $request->user(),
            'formattedDate' => now()->isoFormat('YYYY年M月D日(ddd)'),
            'formattedTime' => now()->format('H:i'),
        ]);
    }

    /**
     * 現在のステータスで許される打刻だけを記録する。
     */
    public function store(StampRequest $request): RedirectResponse
    {
        $user = $request->user();
        $status = $user->attendance_status;
        $todayRecord = $user->attendanceRecords()->with('breaks')->whereDate('date', today())->first();
        $currentTime = now()->format('H:i');

        match ([$request->input('action'), $status]) {
            ['clock_in', User::STATUS_OFF_DUTY] => $user->attendanceRecords()->create([
                'date' => today()->toDateString(),
                'clock_in' => $currentTime,
            ]),
            ['break_in', User::STATUS_WORKING] => $todayRecord->breaks()->create(['break_in' => $currentTime]),
            ['break_out', User::STATUS_ON_BREAK] => $this->ongoingBreak($todayRecord)->update(['break_out' => $currentTime]),
            ['clock_out', User::STATUS_WORKING] => $todayRecord->update(['clock_out' => $currentTime]),
            default => null,
        };

        return redirect('/attendance');
    }

    /**
     * 自分の月次勤怠一覧を表示する。
     */
    public function list(Request $request, AttendanceListService $attendanceListService): View
    {
        $month = $attendanceListService->resolveMonth($request->query('date'));

        return view('user.user-attendance-list', [
            'date' => $month,
            'previousMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'formattedAttendanceRecords' => $attendanceListService->monthlyRows($request->user(), $month),
        ]);
    }

    private function ongoingBreak(AttendanceRecord $attendanceRecord): AttendanceBreak
    {
        return $attendanceRecord->breaks->first(fn (AttendanceBreak $break): bool => $break->break_out === null);
    }
}
