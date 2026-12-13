<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示する。
     */
    public function index(Request $request): View
    {
        $user = $request->user();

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
     * 申請一覧の「詳細」から、その申請の勤怠詳細へ遷移させる。
     */
    public function show(Request $request, int $id): RedirectResponse
    {
        $application = $request->user()->applications()->findOrFail($id);

        return redirect("/attendance/{$application->attendance_record_id}");
    }
}
