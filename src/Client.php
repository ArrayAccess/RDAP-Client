<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient;

use ArrayAccess\RdapClient\Exceptions\EmptyArgumentException;
use ArrayAccess\RdapClient\Exceptions\InvalidTargetException;
use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Exceptions\RdapResponseException;
use ArrayAccess\RdapClient\Exceptions\UnsupportedProtocolException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapProtocolInterface;
use ArrayAccess\RdapClient\Protocols\AsnProtocol;
use ArrayAccess\RdapClient\Protocols\DomainProtocol;
use ArrayAccess\RdapClient\Protocols\IPv4Protocol;
use ArrayAccess\RdapClient\Protocols\IPv6Protocol;
use ArrayAccess\RdapClient\Protocols\NsProtocol;
use ArrayAccess\RdapClient\Services\AsnService;
use InvalidArgumentException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use Wikimedia\IPUtils;

use function explode;
use function idn_to_ascii;
use function is_a;
use function is_array;
use function is_int;
use function is_object;
use function json_decode;
use function preg_match;
use function sprintf;
use function str_contains;
use function strlen;
use function strtolower;
use function trim;

class Client implements RdapClientInterface, LoggerAwareInterface
{
    /**
     * @var string Version
     */
    public const VERSION = '1.1.0';

    /**
     * @var array<string, class-string<RdapProtocolInterface>>
     */
    final public const array PROTOCOLS = [
        self::IPV4 => IPv4Protocol::class,
        self::IPV6 => IPv6Protocol::class,
        self::ASN => AsnProtocol::class,
        self::DOMAIN => DomainProtocol::class,
        self::NS => NsProtocol::class,
    ];

    /**
     * @var array<class-string<RdapProtocolInterface>|RdapProtocolInterface>
     */
    protected array $protocols = self::PROTOCOLS;

    /**
     * @var array<string, string> Protocol type aliases, kept for backwards compatibility
     */
    private const array PROTOCOL_ALIASES = [
        'ipv46' => self::IPV6,
    ];

    /**
     * @var RequestFactoryInterface $requestFactory The PSR-17 request factory
     */
    protected RequestFactoryInterface $requestFactory;

    /**
     * Constructor
     *
     * @param ClientInterface $httpClient PSR-18 client used for bootstrap and RDAP requests
     * @param RequestFactoryInterface|null $requestFactory PSR-17 request factory,
     *      optional when the HTTP client also implements RequestFactoryInterface
     * @param CacheInterface|null $cache PSR-16 cache for the IANA bootstrap files
     * @param LoggerInterface|null $logger PSR-3 logger the protocols send their messages to
     * @throws InvalidArgumentException if no request factory is given and the HTTP client is not one
     */
    public function __construct(
        protected ClientInterface $httpClient,
        ?RequestFactoryInterface $requestFactory = null,
        protected ?CacheInterface $cache = null,
        protected ?LoggerInterface $logger = null,
    ) {
        if ($requestFactory === null && $httpClient instanceof RequestFactoryInterface) {
            $requestFactory = $httpClient;
        }
        if ($requestFactory === null) {
            throw new InvalidArgumentException(
                'A PSR-17 request factory is required when the PSR-18 HTTP client is not one',
            );
        }
        $this->requestFactory = $requestFactory;
    }

    /**
     * @inheritDoc
     */
    public function getHttpClient(): ClientInterface
    {
        return $this->httpClient;
    }

    /**
     * Get the PSR-17 request factory
     *
     * @return RequestFactoryInterface
     */
    public function getRequestFactory(): RequestFactoryInterface
    {
        return $this->requestFactory;
    }

    /**
     * @inheritDoc
     */
    public function getCache(): ?CacheInterface
    {
        return $this->cache;
    }

    /**
     * @inheritDoc
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger ??= new NullLogger();
    }

    /**
     * Set the PSR-3 logger the protocols send their messages to
     *
     * @param LoggerInterface $logger
     * @return void
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function fetch(string $url): string
    {
        $request = $this->requestFactory
            ->createRequest('GET', $url)
            ->withHeader('Accept', 'application/rdap+json,application/json;q=0.9,*/*;q=0.8')
            ->withHeader('User-Agent', 'Rdap-Client/' . self::VERSION);
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new RdapRemoteRequestException(
                $e->getMessage(),
                (int) $e->getCode(),
                $e,
            );
        }

        $status = $response->getStatusCode();
        $content = (string) $response->getBody();
        if ($status >= 200 && $status < 300) {
            if ($content === '') {
                throw new RdapRemoteRequestException(
                    sprintf('Could not get RDAP response from %s', $url),
                    $status,
                    null,
                    $response,
                );
            }

            return $content;
        }

        $decoded = json_decode($content, true);
        if (is_array($decoded) && isset($decoded['errorCode'])) {
            /** @var array<string, mixed> $decoded */
            throw RdapResponseException::fromResponse($decoded, $response);
        }

        throw new RdapRemoteRequestException(
            sprintf(
                '%s answered %s%s',
                $url,
                trim($status . ' ' . $response->getReasonPhrase()),
                $status >= 300 && $status < 400 ? ', a redirection the HTTP client did not follow' : '',
            ),
            $status,
            null,
            $response,
        );
    }

    /**
     * Check if protocol is supported
     *
     * @param string $protocolType
     * @return bool
     */
    public function hasProtocol(string $protocolType): bool
    {
        return isset($this->protocols[self::PROTOCOL_ALIASES[$protocolType] ?? $protocolType]);
    }

    /**
     * Set Protocol
     *
     * @param RdapProtocolInterface $protocol
     * @return void
     * @throws InvalidServiceDefinitionException if protocol is not supported
     */
    public function setProtocol(RdapProtocolInterface $protocol): void
    {
        foreach (self::PROTOCOLS as $protocolVersion => $obj) {
            if (is_a($protocol, $obj)) {
                $this->protocols[$protocolVersion] = $protocol;
                return;
            }
        }
        throw new InvalidServiceDefinitionException(
            sprintf(
                'Service protocol "%s" is not supported',
                $protocol::class,
            ),
        );
    }

    /**
     * Get Protocol
     *
     * @param string $protocolType
     * @return RdapProtocolInterface
     * @throws UnsupportedProtocolException if protocol is not supported
     */
    public function getProtocol(string $protocolType): RdapProtocolInterface
    {
        if (!isset($this->protocols[$protocolType])
            && isset($this->protocols[strtolower(trim($protocolType))])
        ) {
            $protocolType = strtolower(trim($protocolType));
        }
        $protocolType = self::PROTOCOL_ALIASES[strtolower(trim($protocolType))] ?? $protocolType;
        if (isset($this->protocols[$protocolType])) {
            if (!is_object($this->protocols[$protocolType])) {
                $this->protocols[$protocolType] = new $this->protocols[$protocolType]($this);
            }
            return $this->protocols[$protocolType];
        }
        throw new UnsupportedProtocolException($protocolType);
    }

    /**
     * Guess type of target
     *
     * An IP address or network is returned in its compact lowercase form, but a network off its
     * prefix boundary is left there, so that its protocol can tell when it brings it back.
     * A target that looks like an IP address without being a valid one is not taken for a domain.
     *
     * @param string $target
     * @return ?array{0:string, 1:string}
     */
    public function guessType(string $target): ?array
    {
        $target = trim($target);
        if ($target === '') {
            return null;
        }
        if (IPUtils::isIPv4($target)) {
            return [self::IPV4, IPUtils::prettifyIP($target) ?? $target];
        }
        if (IPUtils::isIPv6($target)) {
            return [self::IPV6, IPUtils::prettifyIP($target) ?? $target];
        }
        if (preg_match('~^(?:ASN?)?([0-9]+)$~i', $target, $match) === 1) {
            return $match[1] > 0 && $match[1] <= AsnService::MAX_INTEGER
                ? [self::ASN, $match[1]]
                : null;
        }
        // a domain has neither slash nor colon, and no top-level domain is all-numeric
        if (!str_contains($target, '.')
            || str_contains($target, '/')
            || str_contains($target, ':')
            || preg_match('~\.[0-9]+$~', $target) === 1
        ) {
            return null;
        }
        $target = idn_to_ascii($target);
        if ($target === false || $target === '') {
            return null;
        }
        if (strlen($target) > 255) {
            return null;
        }
        foreach (explode('.', $target) as $part) {
            if ($part === '' || strlen($part) > 63) {
                return null;
            }
        }

        // just to try to get nameserver if domains started with ns[0-9]* or name.ns[0-9]*
        if (preg_match('~^((?:[^.]+\.)?ns[0-9]*)\.[^.]+\.~', $target) === 1) {
            return [self::NS, $target];
        }

        return [self::DOMAIN, $target];
    }

    /**
     * Get RDAP Request
     *
     * @param string|int $target
     * @param string|null $protocol
     * @return Interfaces\RdapRequestInterface|null
     * @throws EmptyArgumentException if the target is empty
     * @throws InvalidTargetException if no protocol is given and the type of the target can not be guessed
     */
    public function request(string|int $target, ?string $protocol = null): ?Interfaces\RdapRequestInterface
    {
        if (is_int($target)) {
            $target = (string) $target;
            return $this->getProtocol(self::ASN)->find($target);
        }

        $target = trim($target);
        if ($target === '') {
            throw new EmptyArgumentException(
                'Argument target could not be empty',
            );
        }
        if ($protocol === null) {
            $definitions = $this->guessType($target);
            if (is_array($definitions)) {
                [$protocol, $target] = $definitions;
            }
        }

        if ($protocol === null || $protocol === '') {
            throw new InvalidTargetException(
                sprintf('Target %s is not valid', $target),
            );
        }

        $object = $this->getProtocol($protocol);
        return $object->find($target);
    }

    /**
     * Get Domain Request
     *
     * @param string $target
     * @return Interfaces\RdapRequestInterface|null
     */
    public function domain(string $target): ?Interfaces\RdapRequestInterface
    {
        return $this->request($target, self::DOMAIN);
    }

    /**
     * Get ASN Request
     *
     * @param string|int $target
     * @return Interfaces\RdapRequestInterface|null
     */
    public function asn(string|int $target): ?Interfaces\RdapRequestInterface
    {
        return $this->request($target, self::ASN);
    }

    /**
     * Get ipv4 Request
     *
     * @param string $target
     * @return Interfaces\RdapRequestInterface|null
     */
    public function ipv4(string $target): ?Interfaces\RdapRequestInterface
    {
        return $this->request($target, self::IPV4);
    }

    /**
     * Get IPv6 Request
     *
     * @param string $target
     * @return Interfaces\RdapRequestInterface|null
     */
    public function ipv6(string $target): ?Interfaces\RdapRequestInterface
    {
        return $this->request($target, self::IPV6);
    }

    /**
     * Get nameserver Request
     *
     * @param string $target
     * @return Interfaces\RdapRequestInterface|null
     */
    public function nameserver(string $target): ?Interfaces\RdapRequestInterface
    {
        return $this->request($target, self::NS);
    }
}
