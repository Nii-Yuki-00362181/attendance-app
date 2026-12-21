<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class AttendanceRecordController extends Controller
{
    private const DEFAULT_PER_PAGE = 20;

    /**
     * 勤怠一覧を、user_id・date・month で絞り込み、日付の新しい順にページネーションして返す。
     * ユーザーと休憩は eager load して N+1 を防ぐ。
     *
     * @param  IndexAttendanceRecordRequest  $request  絞り込み条件と page・per_page（既定20、最大100）
     * @return AnonymousResourceCollection data・links・meta を含む JSON
     */
    public function index(IndexAttendanceRecordRequest $request): AnonymousResourceCollection
    {
        $month = $request->validated('month');

        $attendanceRecords = AttendanceRecord::with(['user', 'breaks'])
            ->when($request->validated('user_id'), fn (Builder $query, int|string $userId): Builder => $query->where('user_id', $userId))
            ->when($request->validated('date'), fn (Builder $query, string $date): Builder => $query->whereDate('date', $date))
            ->when($month, function (Builder $query, string $month): Builder {
                $firstDay = Carbon::createFromFormat('Y-m-d', $month.'-01');

                return $query->whereBetween('date', [$firstDay->toDateString(), $firstDay->copy()->endOfMonth()->toDateString()]);
            })
            ->latest('date')
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', self::DEFAULT_PER_PAGE))
            ->withQueryString();

        return AttendanceRecordResource::collection($attendanceRecords);
    }

    /**
     * 勤怠詳細を、ユーザー・休憩・修正申請とあわせて返す。存在しない ID は Handler が 404 JSON にする。
     *
     * @param  AttendanceRecord  $attendanceRecord  ルートモデルバインディングで解決した勤怠
     * @return AttendanceRecordResource 勤怠詳細の JSON
     */
    public function show(AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        return new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks', 'applications']));
    }

    /**
     * 認証ユーザーの勤怠を登録し、201 で返す。
     *
     * @param  StoreAttendanceRecordRequest  $request  date・clock_in・clock_out・comment
     * @return JsonResponse 登録した勤怠の JSON（201）
     */
    public function store(StoreAttendanceRecordRequest $request): JsonResponse
    {
        $attendanceRecord = $request->user()->attendanceRecords()->create($request->validated());

        return (new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * 勤怠を更新する（送信された項目のみ）。本人または管理者のみ操作できる。
     *
     * @param  UpdateAttendanceRecordRequest  $request  更新する項目
     * @param  AttendanceRecord  $attendanceRecord  ルートモデルバインディングで解決した勤怠
     * @return AttendanceRecordResource 更新後の勤怠の JSON
     */
    public function update(UpdateAttendanceRecordRequest $request, AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        $this->authorize('update', $attendanceRecord);

        $attendanceRecord->update($request->validated());

        return new AttendanceRecordResource($attendanceRecord->load(['user', 'breaks']));
    }

    /**
     * 勤怠を削除し、204 を返す。休憩・修正申請は外部キーの ON DELETE CASCADE で削除される。
     *
     * @param  AttendanceRecord  $attendanceRecord  ルートモデルバインディングで解決した勤怠
     * @return Response ボディなしの 204
     */
    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}
