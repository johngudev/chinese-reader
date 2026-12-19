<?php

namespace App\Services\Storybook;

use RuntimeException;

/**
 * A failure the browser can be told about.
 *
 * Carries a short machine code, an HTTP status and a message that is safe
 * to show. It never carries story text, the prompt or the vocabulary list,
 * so it is safe to log.
 */
class StorybookException extends RuntimeException
{
    public string $errorCode;

    public int $status;

    /** Optional detail for the admin running the pilot (provider status, error type). */
    public ?string $detail;

    /** Seconds the browser should wait before trying again, when the provider said so. */
    public ?int $retryAfter;

    public function __construct(string $errorCode, string $message, int $status = 502, ?string $detail = null, ?int $retryAfter = null)
    {
        parent::__construct($message);

        $this->errorCode  = $errorCode;
        $this->status     = $status;
        $this->detail     = $detail;
        $this->retryAfter = $retryAfter;
    }
}
