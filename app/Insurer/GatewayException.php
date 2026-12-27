<?php
declare(strict_types=1);

namespace OneClick\Insurer;

/**
 * Something went wrong talking to an insurer.
 *
 * $retryable says whether calling again could plausibly succeed. It is false for a
 * validation rejection and true for a timeout or a 5xx — the service layer uses it to
 * decide, and never guesses from the message text.
 */
class GatewayException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $retryable = false,
        public readonly ?string $insurerCode = null,
        public readonly ?string $traceId = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** A message safe to show a customer: never the insurer's raw text, never a stack trace. */
    public function customerMessage(): string
    {
        return $this->retryable
            ? 'The insurer did not respond in time. Your details are saved — please try again.'
            : 'The insurer could not process these details. Please check them and try again.';
    }
}
