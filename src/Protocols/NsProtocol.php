<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Response\NsResponse;
use ArrayAccess\RdapClient\Services\NsService;

use function sprintf;

class NsProtocol extends AbstractRdapProtocol
{
    protected string $name = RdapClientInterface::NS;

    /**
     * Constructor
     * @param RdapClientInterface $client
     * @param NsService|null $service
     */
    public function __construct(RdapClientInterface $client, ?NsService $service = null)
    {
        parent::__construct($client);
        if ($service !== null) {
            $this->services = $service;
        }
    }

    /**
     * Set service
     *
     * @param NsService $service
     * @return void
     */
    public function setService(NsService $service): void
    {
        $this->services = $service;
    }

    /**
     * @return NsService
     * @throws RdapRemoteRequestException if the bootstrap file can not be fetched
     * @throws InvalidServiceDefinitionException if the bootstrap file is not valid
     */
    public function getService(): NsService
    {
        if (!$this->services instanceof NsService) {
            $this->services = $this->loadService(NsService::class, self::NS_URI);
        }
        return $this->services;
    }

    /**
     * @inheritDoc
     * @return string
     * @link https://datatracker.ietf.org/doc/html/rfc7482#section-3.1.4
     */
    public function getSearchPath(): string
    {
        return '/nameserver';
    }

    /**
     * @inheritDoc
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

        return new NsResponse($response, $request, $this);
    }
}
