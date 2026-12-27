<?php
declare(strict_types=1);

namespace OneClick\Insurer;

/**
 * The insurer's own JSON payload, carried between steps.
 *
 * IndusInd uses the same envelope shape for request and response at every step: the premium
 * response, with a nominee added, IS the proposal request. So we do not model their 200-odd
 * fields as PHP objects. We keep their JSON and read or write only the handful of paths we
 * actually care about.
 *
 * The practical payoff: a field we do not understand yet is carried through untouched
 * instead of being silently dropped by a mapper we wrote from an incomplete spec.
 *
 * This class deliberately does not validate. It carries.
 */
final class Envelope
{
    private function __construct(private array $data)
    {
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Envelope JSON must decode to an object.');
        }
        return new self($decoded);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function toJson(): string
    {
        return json_encode($this->data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Read a dotted path. Numeric segments index lists: 'InsuredDetailsList.0.FirstName'.
     * A missing path returns $default rather than throwing, because the insurer legitimately
     * omits nodes depending on the step.
     */
    public function get(string $path, mixed $default = null): mixed
    {
        $cursor = $this->data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }
        return $cursor ?? $default;
    }

    /** Read a path that the journey cannot continue without. */
    public function require(string $path): mixed
    {
        $value = $this->get($path);
        if ($value === null || $value === '') {
            throw new GatewayException("Insurer response is missing required field: {$path}");
        }
        return $value;
    }

    public function has(string $path): bool
    {
        return $this->get($path, '__absent__') !== '__absent__';
    }

    /** Returns a new Envelope; the original is left alone so a step can be retried cleanly. */
    public function with(string $path, mixed $value): self
    {
        $data = $this->data;
        $cursor = &$data;
        $segments = explode('.', $path);
        $last = array_pop($segments);

        foreach ($segments as $segment) {
            if (!isset($cursor[$segment]) || !is_array($cursor[$segment])) {
                $cursor[$segment] = [];
            }
            $cursor = &$cursor[$segment];
        }
        $cursor[$last] = $value;
        unset($cursor);

        return new self($data);
    }

    /** Apply several paths at once. */
    public function withAll(array $pathsToValues): self
    {
        $envelope = $this;
        foreach ($pathsToValues as $path => $value) {
            $envelope = $envelope->with($path, $value);
        }
        return $envelope;
    }

    /**
     * IndusInd reports business failures inside a 200 response, not as an HTTP error.
     * Anything that calls the API must check this before trusting the payload.
     */
    public function errorMessage(): ?string
    {
        foreach (['ErrorMessages.ErrMessages', 'ProposalDetails.ErrorMessages', 'ErrorMessages'] as $path) {
            $value = $this->get($path);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return null;
    }

    /** A referred proposal is not an error, but it is not a clean pass either. */
    public function referralMessage(): ?string
    {
        $value = $this->get('ErrorMessages.ReferalMessages');
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
