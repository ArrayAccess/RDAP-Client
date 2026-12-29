<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces;

use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

interface RdapClientInterface
{
    public const IPV4 = 'ipv4';
    public const IPV6 = 'ipv6';
    public const DOMAIN = 'domain';
    public const NS = 'ns';
    public const ASN = 'asn';

    /**
     * Get the PSR-3 logger the protocols send their messages to
     *
     * @return LoggerInterface a logger that discards every message when none was given
     */
    public function getLogger(): LoggerInterface;

    /**
     * Get the protocol of a type of target, as set on the client or else by default
     *
     * The same protocol is returned each time, so that its bootstrap file is loaded once.
     *
     * @param string $protocolType One of the constants of this interface
     * @return RdapProtocolInterface
     * @throws \ArrayAccess\RdapClient\Exceptions\UnsupportedProtocolException if the protocol is not supported
     */
    public function getProtocol(string $protocolType): RdapProtocolInterface;

    /**
     * Get the PSR-18 HTTP client
     *
     * @return ClientInterface
     */
    public function getHttpClient(): ClientInterface;

    /**
     * Get the PSR-16 cache used for the IANA bootstrap files
     *
     * @return CacheInterface|null null when the bootstrap files are not cached
     */
    public function getCache(): ?CacheInterface;

    /**
     * Fetch the body of the given URL
     *
     * Only the body of a successful response is returned: any other status, a redirection
     * the HTTP client did not follow included, throws.
     *
     * @param string $url
     * @return string
     * @throws \ArrayAccess\RdapClient\Exceptions\RdapResponseException if the server answers with an RDAP error
     *      response (RFC 9083 section 6)
     * @throws \ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException if the server answers with any other
     *      error or an empty body, or can not be reached
     */
    public function fetch(string $url): string;
}
