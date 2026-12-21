<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationBreak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationApprovalController extends Controller
{
    /**
     * 修正申請の内容を表示する。
     *
     * @param  int  $applicationId  修正申請 ID
     * @return View 修正申請承認画面
     */
    public function show(int $applicationId): View
    {
        $application = Application::with(['user', 'proposalBreaks'])->findOrFail($applicationId);

        return view('admin.admin-application-detail', [
            'application' => $application,
            'user' => $application->user,
        ]);
    }

    /**
     * 修正申請を承認し、勤怠と休憩を申請内容で更新する。承認済みの申請には何もしない。
     *
     * @param  int  $applicationId  修正申請 ID
     * @return RedirectResponse 修正申請承認画面へのリダイレクト
     */
    public function approve(int $applicationId): RedirectResponse
    {
        $application = Application::with(['attendanceRecord', 'proposalBreaks'])->findOrFail($applicationId);

        if ($application->isPending()) {
            DB::transaction(function () use ($application): void {
                $application->attendanceRecord->applyCorrection(
                    $application->new_clock_in,
                    $application->new_clock_out,
                    $application->comment,
                    $application->proposalBreaks
                        ->map(fn (ApplicationBreak $break): array => ['break_in' => $break->break_in, 'break_out' => $break->break_out])
                        ->all(),
                );
                $application->update([
                    'status' => Application::STATUS_APPROVED,
                    'approved_at' => now(),
                ]);
            });
        }

        return redirect("/stamp_correction_request/approve/{$application->id}");
    }
}
