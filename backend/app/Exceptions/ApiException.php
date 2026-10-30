<?php

namespace App\Exceptions;

use Exception;

/**
 * Predictable API error: invalid / unauthorized / conflict / unavailable paths.
 * Always renders as {"error": {"code": "...", "message": "..."}}.
 */
class ApiException extends Exception
{
    public function __construct(
        public string $errorCode,
        string $message,
        public int $status = 400,
        public array $extra = []
    ) {
        parent::__construct($message);
    }

    public function render($request)
    {
        return response()->json([
            'error' => ['code' => $this->errorCode, 'message' => $this->getMessage()] + $this->extra,
        ], $this->status);
    }
}
