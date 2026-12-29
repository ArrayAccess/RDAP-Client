<?php
declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Response\DomainResponse;
use ArrayAccess\RdapClient\Services\DomainService;
use ArrayAccess\RdapClient\Services\ReverseZone;
use function get_class;
use function sprintf;

class DomainProtocol extends AbstractRdapProtocol
{
    /**
     * @var string $name The name of the protocol
     */
    protected string $name = RdapClientInterface::DOMAIN;

    /**
     * @param RdapClientInterface $client
     * @param DomainService|null $service
     */
    public function __construct(RdapClientInterface $client, ?DomainService $service = null)
    {
        parent::__construct($client);
        if ($service) {
            $this->services = $service;
        }
    }

    /**
     * Set service
     *
     * @param DomainService $service
     * @return void
     */
    public function setService(DomainService $service): void
    {
        $this->services = $service;
    }

    /**
     * @return DomainService
     * @noinspection PhpFullyQualifiedNameUsageInspection
     * @throws \Exception
     */
    public function getService(): DomainService
    {
        if (!isset($this->services) || !($this->services instanceof DomainService)) {
            $this->services = $this->loadService(DomainService::class, self::DOMAIN_URI);
        }
        return $this->services;
    }

    /**
     * @inheritDoc
     *
     * The bootstrap file of the domains does not list `arpa`: a reverse DNS domain is served by the
     * registry of its IP network.
     */
    protected function findServerURL(string $target): ?string
    {
        $client = $this->getClient();
        if ($client instanceof Client) {
            $network = ReverseZone::toIpv4Network($target);
            if ($network !== null) {
                return $client->getProtocol(RdapClientInterface::IPV4)->getService()->getRdapURL($network);
            }

            $network = ReverseZone::toIpv6Network($target);
            if ($network !== null) {
                return $client->getProtocol(RdapClientInterface::IPV6)->getService()->getRdapURL($network);
            }
        }

        return parent::findServerURL($target);
    }

    /**
     * @return string
     * @link https://datatracker.ietf.org/doc/html/rfc7482#section-3.1.3
     */
    public function getSearchPath(): string
    {
        return '/domain';
    }

    /**
     * Create response object
     *
     * @param string $response
     * @param RdapRequestInterface $request
     * @return RdapResponseInterface
     */
    public function createResponse(string $response, RdapRequestInterface $request): RdapResponseInterface
    {
        if ($request->getProtocol() !== $this) {
            throw new MismatchProtocolBehaviorException(
                sprintf(
                    'Protocol object "%s" from request is mismatch with protocol object "%s"',
                    get_class($request->getProtocol()),
                    $this::class
                )
            );
        }

        return new DomainResponse($response, $request, $this);
    }
}
