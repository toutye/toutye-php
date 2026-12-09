<?php

declare(strict_types=1);

namespace Toutye;

/**
 * Every error the library throws is a ToutyeError.
 */
class ToutyeError extends \RuntimeException
{
    /**
     * @param int|null $status The HTTP status, or null when no answer came back.
     * @param string|null $errorCode The API's stable error code, like `to_missing` or `rate_limited`.
     * @param string|null $field The request field at fault, when there is one.
     * @param string|null $requestId The request id, when the API sends one (X-Request-Id).
     */
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $field = null,
        public readonly ?string $requestId = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }
}
