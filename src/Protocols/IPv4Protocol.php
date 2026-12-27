<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Response\Ipv4Response;
use ArrayAccess\RdapClient\Services\Ipv4Service;

use function sprintf;

class IPv4Protocol extends AbstractIPProtocol
{
    protected string $name = RdapClientInterface::IPV4;

    /**
     * Constructor
     *
     * @param RdapClientInterface $client
     * @param Ipv4Service|null $service
     */
    public function __construct(RdapClientInterface $client, ?Ipv4Service $service = null)
    {
        parent::__construct($client);
        if ($service !== null) {
            $this->services = $service;
        }
    }

    /**
     * Set service
     *
     * @param Ipv4Service $service
     * @return void
     */
    public function setService(Ipv4Service $service): void
    {
        $this->services = $service;
    }

    /**
     * @return Ipv4Service
     * @throws RdapRemoteRequestException if the bootstrap file can not be fetched
     * @throws InvalidServiceDefinitionException if the bootstrap file is not valid
     */
    public function getService(): Ipv4Service
    {
        if (!$this->services instanceof Ipv4Service) {
            $this->services = $this->loadService(Ipv4Service::class, self::IPV4_URI);
        }
        return $this->services;
    }

    /**
     * @inheritDoc
     */
    protected function canonicalize(string $target): ?string
    {
        return Ipv4Service::canonicalize($target);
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
                    $request->getProtocol()::class,
                    static::class,
                ),
            );
        }

        return new Ipv4Response($response, $request, $this);
    }
}
