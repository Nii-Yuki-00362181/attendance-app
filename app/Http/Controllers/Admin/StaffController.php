<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExportRequest;
use App\Models\User;
use App\Services\AttendanceListService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * 指定スタッフの指定月の勤怠一覧を CSV でダウンロードさせる。
     * Excel で開いても文字化けしないよう先頭に UTF-8 の BOM を付け、日本語のファイル名を扱えない環境向けに英数字の代替名も付ける。
     */
    public function export(ExportRequest $request, AttendanceListService $attendanceListService): StreamedResponse
    {
        $user = User::findOrFail($request->validated('user_id'));
        $month = Carbon::createFromFormat('Y-m-d', $request->validated('year_month').'-01')->startOfDay();
        $rows = $attendanceListService->monthlyCsvRows($user, $month);
        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            "{$user->name}_{$month->format('Y年m月')}_勤怠.csv",
            "attendance_{$user->id}_{$month->format('Ym')}.csv",
        );

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}");
            fputcsv($output, ['日付', '出勤', '退勤', '休憩', '合計']);
            $rows->each(fn (array $row) => fputcsv($output, $row));
            fclose($output);
        }, null, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => $disposition,
        ]);
    }
}
