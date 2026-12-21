<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\Application;
use App\Models\ApplicationBreak;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceDetailController extends Controller
{
    /**
     * 勤怠詳細画面を表示する。
     * 管理者には実際の勤怠を、一般ユーザーには承認待ちの申請があれば申請中の内容を閲覧専用で表示する。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  int  $id  勤怠 ID
     * @return View 管理者は admin-detail、一般ユーザーは user-detail
     */
    public function show(Request $request, int $id): View
    {
        $attendanceRecord = AttendanceRecord::with(['user', 'breaks', 'pendingApplication.proposalBreaks'])->findOrFail($id);
        $this->authorize('view', $attendanceRecord);

        if ($request->user()->admin_status) {
            return view('admin.admin-detail', [
                'user' => $attendanceRecord->user,
                'attendanceRecord' => $this->detailData($attendanceRecord),
            ]);
        }

        return view('user.user-detail', [
            'user' => $attendanceRecord->user,
            'data' => $this->userDetailData($attendanceRecord),
        ]);
    }

    /**
     * 管理者は勤怠を直接修正し、一般ユーザーは修正申請（承認待ち）を作成する。
     * 一般ユーザーは、承認待ちの申請がすでにある場合は申請できない。
     *
     * @param  AttendanceCorrectionRequest  $request  修正後の出勤・退勤・休憩・備考
     * @param  int  $id  勤怠 ID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクト
     */
    public function update(AttendanceCorrectionRequest $request, int $id): RedirectResponse
    {
        $attendanceRecord = AttendanceRecord::with('pendingApplication')->findOrFail($id);
        $this->authorize('view', $attendanceRecord);
        $correction = $request->correction();

        if ($request->user()->admin_status) {
            $attendanceRecord->applyCorrection(
                $correction['clock_in'],
                $correction['clock_out'],
                $correction['comment'],
                $correction['breaks'],
            );

            return redirect("/attendance/{$attendanceRecord->id}");
        }

        if ($attendanceRecord->pendingApplication !== null) {
            return redirect("/attendance/{$attendanceRecord->id}");
        }

        DB::transaction(function () use ($attendanceRecord, $correction, $request): void {
            $application = Application::create([
                'attendance_record_id' => $attendanceRecord->id,
                'user_id' => $request->user()->id,
                'new_date' => $attendanceRecord->date->toDateString(),
                'new_clock_in' => $correction['clock_in'],
                'new_clock_out' => $correction['clock_out'],
                'comment' => $correction['comment'],
                'status' => Application::STATUS_PENDING,
            ]);
            $application->proposalBreaks()->createMany($correction['breaks']);
        });

        return redirect("/attendance/{$attendanceRecord->id}");
    }

    /**
     * 勤怠詳細の Blade に渡す、実際の勤怠の配列を作る。
     *
     * @return array<string, mixed>
     */
    private function detailData(AttendanceRecord $attendanceRecord): array
    {
        return [
            'id' => $attendanceRecord->id,
            'year' => $attendanceRecord->date->format('Y年'),
            'date' => $attendanceRecord->date->format('n月j日'),
            'clock_in' => $this->formatTime($attendanceRecord->clock_in),
            'clock_out' => $this->formatTime($attendanceRecord->clock_out),
            'breaks' => $this->formatBreaks($attendanceRecord->breaks),
            'comment' => $attendanceRecord->comment,
        ];
    }

    /**
     * 一般ユーザー向けの配列を作る。承認待ちの申請があれば、時刻・休憩・備考を申請中の内容に置き換える。
     *
     * @return array<string, mixed>
     */
    private function userDetailData(AttendanceRecord $attendanceRecord): array
    {
        $pendingApplication = $attendanceRecord->pendingApplication;
        $detail = [...$this->detailData($attendanceRecord), 'application' => $pendingApplication];

        if ($pendingApplication === null) {
            return $detail;
        }

        return [
            ...$detail,
            'clock_in' => $this->formatTime($pendingApplication->new_clock_in),
            'clock_out' => $this->formatTime($pendingApplication->new_clock_out),
            'breaks' => $this->formatBreaks($pendingApplication->proposalBreaks),
            'comment' => $pendingApplication->comment,
        ];
    }

    /**
     * 休憩（実際の休憩または申請中の休憩）を、Blade に渡す 'HH:MM' の配列にする。
     *
     * @param  Collection<int, AttendanceBreak|ApplicationBreak>  $breaks
     * @return array<int, array{break_in: string, break_out: string}>
     */
    private function formatBreaks(Collection $breaks): array
    {
        return $breaks
            ->map(fn (AttendanceBreak|ApplicationBreak $break): array => [
                'break_in' => $this->formatTime($break->break_in),
                'break_out' => $this->formatTime($break->break_out),
            ])
            ->values()
            ->all();
    }

    /**
     * 'HH:MM:SS' の時刻を画面表示用の 'HH:MM' にする。null は空文字。
     */
    private function formatTime(?string $time): string
    {
        return $time === null ? '' : substr($time, 0, 5);
    }
}
