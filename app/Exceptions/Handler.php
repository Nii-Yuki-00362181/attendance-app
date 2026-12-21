<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * バリデーションエラー時にセッションへ保持しない入力項目。
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * 公開API（api/*）のエラーレスポンスを JSON に統一する。
     * ModelNotFoundException・AuthorizationException は、描画前にそれぞれ
     * NotFoundHttpException・AccessDeniedHttpException へ変換されるため、変換後の例外で判定する。
     */
    public function register(): void
    {
        $this->renderable(function (NotFoundHttpException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') || ! $exception->getPrevious() instanceof ModelNotFoundException) {
                return null;
            }

            return response()->json(['error' => '勤怠情報が見つかりませんでした。'], 404);
        });

        $this->renderable(function (AccessDeniedHttpException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['error' => 'この操作を実行する権限がありません。'], 403);
        });
    }

    /**
     * 公開API は Accept ヘッダーに関わらず、未認証・バリデーションエラーも JSON で返す。
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }
}
