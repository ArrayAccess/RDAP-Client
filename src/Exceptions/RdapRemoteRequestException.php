<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

use function max;
use function preg_match;
use function time;
use function trim;

/**
 * Thrown when a remote server answers with an error or can not be reached
 *
 * The HTTP response, when there is one, gives the status and the `Retry-After` header.
 */
class RdapRemoteRequestException extends RuntimeException implements RdapExceptionInterface
{
    /**
     * HTTP-date formats a `Retry-After` header may use (RFC 9110 section 5.6.7)
     */
    private const array HTTP_DATE_FORMATS = [
        'D, d M Y H:i:s \G\M\T',
        'l, d-M-y H:i:s \G\M\T',
        'D M j H:i:s Y',
    ];

    /**
     * @var DateTimeImmutable|null $retryAt The moment the `Retry-After` header points to
     */
    private readonly ?DateTimeImmutable $retryAt;

    /**
     * Constructor
     *
     * @param string $message
     * @param int $code
     * @param Throwable|null $previous
     * @param ResponseInterface|null $httpResponse the HTTP response that carried the error, if any
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        private readonly ?ResponseInterface $httpResponse = null,
    ) {
        parent::__construct($message, $code, $previous);
        $this->retryAt = self::parseRetryAfter($httpResponse?->getHeaderLine('Retry-After') ?? '');
    }

    /**
     * Get the HTTP response that carried the error
     *
     * @return ResponseInterface|null null when the server could not be reached
     */
    public function getHttpResponse(): ?ResponseInterface
    {
        return $this->httpResponse;
    }

    /**
     * Get the HTTP status of the response
     *
     * @return int 0 when the server could not be reached
     */
    public function getStatusCode(): int
    {
        return $this->httpResponse?->getStatusCode() ?? 0;
    }

    /**
     * Get the moment the `Retry-After` header of the response points to
     *
     * @return DateTimeImmutable|null null when the response has no valid `Retry-After` header
     */
    public function getRetryAt(): ?DateTimeImmutable
    {
        return $this->retryAt;
    }

    /**
     * Get the number of seconds left before the moment the `Retry-After` header points to
     *
     * @return int|null 0 once that moment has passed, null when the response has no valid `Retry-After` header
     */
    public function getRetryAfter(): ?int
    {
        if ($this->retryAt === null) {
            return null;
        }

        return max(0, $this->retryAt->getTimestamp() - time());
    }

    /**
     * Read a `Retry-After` header, given as a number of seconds or as an HTTP-date
     *
     * @param string $value
     * @return DateTimeImmutable|null
     */
    private static function parseRetryAfter(string $value): ?DateTimeImmutable
    {
        $value = trim($value);
        if (preg_match('~^[0-9]+$~', $value) === 1) {
            return new DateTimeImmutable()->setTimestamp(time() + (int) $value);
        }

        foreach (self::HTTP_DATE_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
            if ($date !== false && DateTimeImmutable::getLastErrors() === false) {
                return $date;
            }
        }

        return null;
    }
}
