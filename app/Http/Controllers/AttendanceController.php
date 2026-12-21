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
     * 勤怠登録（打刻）画面を、現在の日時とログインユーザーの勤務ステータスとあわせて表示する。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @return View 勤怠登録画面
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
     * 出勤・休憩入・休憩戻・退勤のうち、現在のステータスで許される打刻だけを分単位の時刻で記録する。
     *
     * @param  StampRequest  $request  打刻の種類（action）を含むリクエスト
     * @return RedirectResponse 勤怠登録画面へのリダイレクト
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
     * ログインユーザーの月次勤怠一覧を表示する。
     *
     * @param  Request  $request  表示月（?date=YYYY-MM、省略時は当月）を含むリクエスト
     * @param  AttendanceListService  $attendanceListService  一覧の行データの作成
     * @return View 勤怠一覧画面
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

    /**
     * 勤怠の休憩のうち、休憩戻がまだの休憩を返す。
     */
    private function ongoingBreak(AttendanceRecord $attendanceRecord): AttendanceBreak
    {
        return $attendanceRecord->breaks->first(fn (AttendanceBreak $break): bool => $break->break_out === null);
    }
}
