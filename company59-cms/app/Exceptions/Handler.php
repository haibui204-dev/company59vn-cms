<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $levels = [];
    protected $dontReport = [];
    protected $dontFlash = ['current_password', 'password', 'password_confirmation'];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                return $this->renderApiException($e, $request);
            }
        });
    }

    /**
     * Render standardized API error responses.
     */
    protected function renderApiException(Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return ApiResponse::error(
                'VALIDATION_FAILED',
                'Dữ liệu gửi lên không hợp lệ.',
                $e->errors(),
                422
            );
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error(
                'UNAUTHENTICATED',
                'Vui lòng đăng nhập để tiếp tục.',
                null,
                401
            );
        }

        if ($e instanceof AuthorizationException) {
            return ApiResponse::error(
                'PERMISSION_DENIED',
                $e->getMessage() ?: 'Bạn không có quyền thực hiện thao tác này.',
                null,
                403
            );
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return ApiResponse::error(
                'RESOURCE_NOT_FOUND',
                'Không tìm thấy tài nguyên yêu cầu.',
                null,
                404
            );
        }

        if ($e instanceof ThrottleRequestsException) {
            return ApiResponse::error(
                'RATE_LIMIT_EXCEEDED',
                'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau ít phút.',
                null,
                429
            );
        }

        $statusCode = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        $isProduction = !config('app.debug', false);

        $message = $isProduction && $statusCode === 500
            ? 'Đã xảy ra lỗi nội bộ máy chủ. Vui lòng thử lại sau.'
            : $e->getMessage();

        $details = $isProduction ? null : [
            'exception' => get_class($e),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
        ];

        return ApiResponse::error(
            $statusCode === 500 ? 'INTERNAL_SERVER_ERROR' : 'HTTP_ERROR',
            $message,
            $details,
            $statusCode
        );
    }
}
