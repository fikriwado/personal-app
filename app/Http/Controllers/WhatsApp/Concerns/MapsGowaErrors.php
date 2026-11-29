<?php

namespace App\Http\Controllers\WhatsApp\Concerns;

use App\Services\WhatsApp\Exceptions\GowaAlreadyLoggedInException;
use App\Services\WhatsApp\Exceptions\GowaAuthenticationException;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\Exceptions\GowaUnavailableException;
use Illuminate\Http\JsonResponse;

trait MapsGowaErrors
{
    private function gowaError(GowaException $exception): JsonResponse
    {
        $status = match (true) {
            $exception instanceof GowaUnavailableException => 503,
            $exception instanceof GowaAuthenticationException => 502,
            $exception instanceof GowaAlreadyLoggedInException => 409,
            default => 422,
        };

        return response()->json(['message' => $exception->getMessage()], $status);
    }
}
