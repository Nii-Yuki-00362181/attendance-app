<?php

namespace App\Http\Controllers;

use App\Services\AttendanceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * ログインユーザーのマイ勤怠レポート（過去6ヶ月の統計）を表示する。
     * JSON を要求された場合は、同じ集計結果を summary / monthly_trend / anomalies のキーで返す。
     *
     * @param  Request  $request  ログインユーザーを含むリクエスト
     * @param  AttendanceReportService  $attendanceReportService  レポートの集計
     * @return View|JsonResponse マイ勤怠レポート画面、または集計結果の JSON
     */
    public function index(Request $request, AttendanceReportService $attendanceReportService): View|JsonResponse
    {
        $report = $attendanceReportService->build($request->user(), today());

        if ($request->wantsJson()) {
            return response()->json($report);
        }

        return view('reports.index', [
            'summary' => $report['summary'],
            'monthlyTrend' => $report['monthly_trend'],
            'anomalies' => $report['anomalies'],
        ]);
    }
}
