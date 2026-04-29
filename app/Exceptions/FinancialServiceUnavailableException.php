<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Integração financeira remota indisponível — sem processamento local alternativo.
 */
final class FinancialServiceUnavailableException extends HttpException
{
    public function __construct(string $message = 'Serviço financeiro indisponível.', ?\Throwable $previous = null)
    {
        parent::__construct(503, $message, $previous, [], 503);
    }

    public function render(Request $request): ?\Symfony\Component\HttpFoundation\Response
    {
        if ($request->is('api/*')) {
            return response()->json([
                'error' => 'financial_service_unavailable',
                'message' => $this->getMessage(),
            ], 503);
        }

        return null;
    }
}
