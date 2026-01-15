<?php
declare(strict_types=1);

namespace exception;

use Webman\Http\Request;
use Webman\Http\Response;
use Throwable;
use Respect\Validation\Exceptions\ValidationException;

class Handler extends \support\exception\Handler
{
    /**
     * 异常信息
     * @param Request $request
     * @param Throwable $exception
     * @return Response
     */
    public function render(Request $request, Throwable $exception): Response
    {
        if (method_exists($exception, 'render') && $response = $exception->render($request)) {
            return $response;
        }
        $msg = $exception->getMessage();
        if ($exception instanceof ValidationException) {
            return error(BusinessException::VALIDATION_ERROR, $exception->getMessage(), $exception->getParams());
        }
        if (IS_DEV && $exception instanceof \Illuminate\Database\QueryException) {
            try {
                $rawSql = $exception->getRawSql();
            } catch (\Exception $e) {
            }
            return error(BusinessException::SQL_ERROR, $exception->getMessage(), [
                'sql' => $exception->getSql(),
                'bind' => $exception->getBindings(),
                'rawSql' => $rawSql ?? null,
                'trace' => explode("\n", $exception->getTraceAsString()),
            ]);
        }
        return error(IS_PROD ? '' : $msg, BusinessException::SYSTEM_ERROR, [
            'msg' => $msg,
            'type' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'code' => $exception->getCode(),
            'previous' => $exception->getPrevious(),
            'trace' => explode("\n", $exception->getTraceAsString()),
        ]);
    }
}
