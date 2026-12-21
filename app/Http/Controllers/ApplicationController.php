<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示する。管理者には全ユーザーの申請、一般ユーザーには自分の申請を表示する。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @return View 管理者は admin-application-list、一般ユーザーは user-application-list
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->admin_status) {
            // Blade が $application->AttendanceRecord で参照するため、同じ名前で eager load する
            return view('admin.admin-application-list', [
                'applications' => Application::with(['user', 'AttendanceRecord'])->latest()->get(),
            ]);
        }

        $formattedApplications = $user->applications()
            ->with('attendanceRecord')
            ->latest()
            ->get()
            ->map(fn (Application $application): array => [
                'id' => $application->id,
                'approval_status' => $application->approval_status,
                'date' => $application->attendanceRecord->date->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => $application->application_date->format('Y/m/d'),
            ]);

        return view('user.user-application-list', [
            'user' => $user,
            'formattedApplications' => $formattedApplications,
        ]);
    }

    /**
     * 申請一覧の「詳細」から、その申請の勤怠詳細へ遷移させる。他ユーザーの申請は 404。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  int  $id  修正申請 ID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクト
     */
    public function show(Request $request, int $id): RedirectResponse
    {
        $application = $request->user()->applications()->findOrFail($id);

        return redirect("/attendance/{$application->attendance_record_id}");
    }
}
