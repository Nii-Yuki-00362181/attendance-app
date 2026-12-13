<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\Application;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceDetailController extends Controller
{
    /**
     * 勤怠詳細画面を表示する。承認待ちの申請があれば、申請中の内容を閲覧専用で表示する。
     */
    public function show(int $id): View
    {
        $attendanceRecord = AttendanceRecord::with(['user', 'breaks', 'pendingApplication.proposalBreaks'])->findOrFail($id);
        $this->authorize('view', $attendanceRecord);

        return view('user.user-detail', [
            'user' => $attendanceRecord->user,
            'data' => $this->detailData($attendanceRecord),
        ]);
    }

    /**
     * 修正申請（承認待ち）を作成する。承認待ちの申請がすでにある場合は受け付けない。
     */
    public function update(AttendanceCorrectionRequest $request, int $id): RedirectResponse
    {
        $attendanceRecord = AttendanceRecord::with('pendingApplication')->findOrFail($id);
        $this->authorize('view', $attendanceRecord);

        if ($attendanceRecord->pendingApplication !== null) {
            return redirect("/attendance/{$attendanceRecord->id}");
        }

        $correction = $request->correction();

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
     * 勤怠詳細の Blade に渡す配列を作る。
     *
     * @return array<string, mixed>
     */
    private function detailData(AttendanceRecord $attendanceRecord): array
    {
        $pendingApplication = $attendanceRecord->pendingApplication;
        $breaks = $pendingApplication?->proposalBreaks ?? $attendanceRecord->breaks;

        return [
            'id' => $attendanceRecord->id,
            'application' => $pendingApplication,
            'year' => $attendanceRecord->date->format('Y年'),
            'date' => $attendanceRecord->date->format('n月j日'),
            'clock_in' => substr($pendingApplication?->new_clock_in ?? $attendanceRecord->clock_in, 0, 5),
            'clock_out' => substr($pendingApplication?->new_clock_out ?? $attendanceRecord->clock_out ?? '', 0, 5),
            'breaks' => $breaks
                ->map(fn ($break): array => [
                    'break_in' => substr($break->break_in, 0, 5),
                    'break_out' => substr($break->break_out ?? '', 0, 5),
                ])
                ->values()
                ->all(),
            'comment' => $pendingApplication?->comment ?? $attendanceRecord->comment,
        ];
    }
}
