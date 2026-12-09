<?php

declare(strict_types=1);

namespace Toutye;

/** 429: too many requests; wait `retryAfter` seconds. */
class RateLimitError extends ToutyeError
{
    /**
     * @param float|null $retryAfter Seconds to wait, from the Retry-After header, when sent.
     */
    public function __construct(
        string $message,
        ?int $status = null,
        ?string $errorCode = null,
        ?string $field = null,
        ?string $requestId = null,
        public readonly ?float $retryAfter = null,
    ) {
        parent::__construct($message, $status, $errorCode, $field, $requestId);
    }
}
