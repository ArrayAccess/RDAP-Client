<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Exceptions\RdapServerNotFoundException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapProtocolInterface;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapServiceInterface;
use ArrayAccess\RdapClient\Services\AbstractRdapService;

use function explode;
use function is_string;
use function md5;
use function sprintf;
use function str_contains;

abstract class AbstractRdapProtocol implements RdapProtocolInterface
{
    /**
     * @var string $name The name of the protocol, which each protocol defines
     */
    abstract protected string $name { get; }

    /**
     * @var RdapServiceInterface|null $services The RDAP service, loaded on first use when not given
     */
    protected ?RdapServiceInterface $services = null;

    /**
     * @inheritDoc
     */
    public function __construct(protected RdapClientInterface $client) {}

    /**
     * @inheritDoc
     */
    public function getClient(): RdapClientInterface
    {
        return $this->client;
    }

    /**
     * Load the service from an IANA bootstrap URL
     *
     * Uses the PSR-18 HTTP client of the client, and its PSR-16 cache when it has one.
     *
     * @template T of AbstractRdapService
     * @param class-string<T> $serviceClass
     * @param string $url
     * @return T
     * @throws RdapRemoteRequestException if the bootstrap file can not be fetched
     * @throws InvalidServiceDefinitionException if the bootstrap file is not valid
     */
    protected function loadService(string $serviceClass, string $url): AbstractRdapService
    {
        $client = $this->getClient();
        $cache = $client->getCache();
        $cacheKey = 'rdap-client.bootstrap.' . md5($url);
        $content = $cache?->get($cacheKey);
        if (is_string($content)) {
            try {
                return $serviceClass::fromJson($content, $url);
            } catch (InvalidServiceDefinitionException) {
                $cache->delete($cacheKey);
            }
        }

        $content = $client->fetch($url);
        $service = $serviceClass::fromJson($content, $url);
        $cache?->set($cacheKey, $content, $serviceClass::cacheExpirations());
        return $service;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    abstract public function getService(): RdapServiceInterface;

    /**
     * @inheritDoc
     */
    public function getFindURL(string $target): string
    {
        $normalize = $this->getService()->normalize($target);
        if ($normalize === null || $normalize === '') {
            $this->getService()->throwInvalidTarget($target);
        }
        $url = $this->findServerURL($normalize);
        if ($url === null || $url === '') {
            throw new RdapServerNotFoundException(
                sprintf('Could not get Rdap URL for %s', $target),
            );
        }

        if (str_contains($url, '#')) {
            [$url] = explode('#', $url);
        }
        if (str_contains($url, '?')) {
            [$url] = explode('?', $url);
        }
        $path = trim($this->getSearchPath(), '/');
        return rtrim($url, '/') . "/$path/$normalize";
    }

    /**
     * Find the base URL of the RDAP server that answers for the target
     *
     * @param string $target The normalized target
     * @return string|null null when no server is known for the target
     * @throws RdapRemoteRequestException if the bootstrap file can not be fetched
     * @throws InvalidServiceDefinitionException if the bootstrap file is not valid
     */
    protected function findServerURL(string $target): ?string
    {
        return $this->getService()->getRdapURL($target);
    }

    /**
     * @inheritDoc
     */
    public function find(string $target): RdapRequestInterface
    {
        return new RdapRequestProtocol($target, $this);
    }
}
