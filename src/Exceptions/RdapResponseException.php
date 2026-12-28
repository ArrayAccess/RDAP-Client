<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use Psr\Http\Message\ResponseInterface;

use function array_filter;
use function implode;
use function is_array;
use function is_numeric;
use function is_string;

/**
 * Thrown when the remote RDAP server returns an error response payload.
 *
 * The exception message is assembled from the `title` and `description`
 * properties supplied by the server.  The exception code contains the
 * numeric `errorCode` value.  The full decoded response is available via
 * {@see getResponse()}, and the HTTP response, when there is one, via
 * {@see getHttpResponse()}.
 */
class RdapResponseException extends RdapRemoteRequestException
{
    /**
     * Construct from a previously prepared message.
     *
     * Use the named factory if possible.
     *
     * @param string                  $message  human readable description
     * @param int                     $code     errorCode from the payload
     * @param array<array-key, mixed> $response original decoded response
     * @param \Throwable|null         $previous previous exception
     * @param ResponseInterface|null  $httpResponse the HTTP response that carried the payload, if any
     */
    public function __construct(
        string $message = "",
        int $code = 0,
        /**
         * Full decoded payload returned by the server.
         *
         * Keeping the entire array allows callers to inspect additional
         * properties without having to parse/reconstruct them from the message
         * or code.
         */
        private readonly array $response = [],
        ?\Throwable $previous = null,
        ?ResponseInterface $httpResponse = null,
    ) {
        parent::__construct($message, $code, $previous, $httpResponse);
    }

    /**
     * Create an exception instance from a decoded RDAP error response.
     *
     * @param array<array-key, mixed> $response
     * @param ResponseInterface|null $httpResponse the HTTP response that carried the payload, if any
     * @return self
     */
    public static function fromResponse(array $response, ?ResponseInterface $httpResponse = null): self
    {
        $errorCode = $response['errorCode'] ?? null;
        $code = is_numeric($errorCode) ? (int) $errorCode : 0;
        $title = is_string($response['title'] ?? null) ? $response['title'] : '';
        $description = '';
        if (isset($response['description'])) {
            if (is_string($response['description'])) {
                $description = $response['description'];
            } elseif (is_array($response['description'])) {
                $description = implode(' ', array_filter($response['description'], is_string(...)));
            }
        }

        $parts = array_filter([$title, $description], static fn(string $part): bool => $part !== '');
        $message = $parts !== [] ? implode(' - ', $parts) : 'RDAP error response';

        return new self($message, $code, $response, null, $httpResponse);
    }

    /**
     * Get the raw response array that triggered the exception.
     *
     * @return array<array-key, mixed>
     */
    public function getResponse(): array
    {
        return $this->response;
    }
}
