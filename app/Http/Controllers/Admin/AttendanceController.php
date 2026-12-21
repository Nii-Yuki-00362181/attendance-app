<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * 指定日（既定は今日）の全一般ユーザーの勤怠一覧を表示する。休憩は eager load して N+1 を防ぐ。
     *
     * @param  Request  $request  表示日（?date=YYYY-MM-DD）を含むリクエスト
     * @return View 日次勤怠一覧画面
     */
    public function index(Request $request): View
    {
        $date = $this->resolveDate($request->query('date'));
        $users = User::where('admin_status', false)->orderBy('id')->get();

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->whereDate('date', $date)
            ->whereIn('user_id', $users->pluck('id'))
            ->get();

        return view('admin.admin-attendance-list', [
            'date' => $date,
            'previousDay' => $date->copy()->subDay()->toDateString(),
            'nextDay' => $date->copy()->addDay()->toDateString(),
            'users' => $users,
            'attendanceRecords' => $attendanceRecords,
        ]);
    }

    /**
     * ?date=YYYY-MM-DD を日付にする。指定が無い・不正なときは今日。
     */
    private function resolveDate(?string $date): Carbon
    {
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $date);

            if ($parsedDate !== false && $parsedDate->format('Y-m-d') === $date) {
                return $parsedDate->startOfDay();
            }
        }

        return today();
    }
}
