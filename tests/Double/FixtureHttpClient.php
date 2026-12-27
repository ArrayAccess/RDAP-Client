<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Double;

use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * PSR-18 client that answers each URL with a recorded response
 */
final class FixtureHttpClient implements ClientInterface
{
    private const string FIXTURES = __DIR__ . '/../Fixtures';

    /**
     * @var array<string, array{int, string, array<string, string>}|ClientExceptionInterface> response or error by URL
     */
    private array $responses = [];

    /**
     * @var list<RequestInterface>
     */
    private array $requests = [];

    public function __construct(
        private readonly Psr17Factory $factory = new Psr17Factory(),
    ) {}

    /**
     * Answers the given URL with a fixture file, relative to tests/Fixtures
     */
    /**
     * @param array<string, string> $headers
     */
    public function withFile(string $url, string $file, int $status = 200, array $headers = []): self
    {
        $body = file_get_contents(self::FIXTURES . '/' . $file);
        if ($body === false) {
            throw new LogicException(sprintf('Fixture "%s" cannot be read', $file));
        }

        return $this->withBody($url, $body, $status, $headers);
    }

    /**
     * Answers the given URL with the given body
     *
     * @param array<string, string> $headers
     */
    public function withBody(string $url, string $body, int $status = 200, array $headers = []): self
    {
        $this->responses[$url] = [$status, $body, $headers];

        return $this;
    }

    /**
     * Fails on the given URL as if the server could not be reached
     */
    public function withNetworkError(string $url, string $message): self
    {
        $this->responses[$url] = new class ($message) extends RuntimeException implements ClientExceptionInterface {};

        return $this;
    }

    /**
     * Answers the IANA bootstrap URLs with the recorded bootstrap files
     */
    public function withBootstrapFiles(): self
    {
        foreach (['asn', 'dns', 'ipv4', 'ipv6'] as $name) {
            $this->withFile("https://data.iana.org/rdap/$name.json", "iana/$name.json");
        }

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $url = (string) $request->getUri();
        if (!isset($this->responses[$url])) {
            throw new LogicException(sprintf('Unexpected request to "%s"', $url));
        }

        if ($this->responses[$url] instanceof ClientExceptionInterface) {
            throw $this->responses[$url];
        }

        [$status, $body, $headers] = $this->responses[$url];
        $response = $this->factory->createResponse($status)->withBody($this->factory->createStream($body));
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    /**
     * Returns the URLs requested so far, in order
     *
     * @return list<string>
     */
    public function getRequestedUrls(): array
    {
        return array_map(static fn(RequestInterface $request): string => (string) $request->getUri(), $this->requests);
    }
}
