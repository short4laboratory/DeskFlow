<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A booking request that broke a business rule. These are expected user-facing outcomes, not bugs, so they
 * are never reported. JSON clients get the HTTP status; Inertia/HTML forms get a validation-style error.
 */
abstract class BookingException extends RuntimeException implements ShouldntReport
{
    abstract protected function status(): int;

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], $this->status());
        }

        return back()->withErrors(['starts_at' => $this->getMessage()])->withInput();
    }
}
