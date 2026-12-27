<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Interfaces\RdapClientInterface;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Response\AsnResponse;
use ArrayAccess\RdapClient\Services\AsnService;

use function sprintf;

class AsnProtocol extends AbstractRdapProtocol
{
    protected string $name = RdapClientInterface::ASN;

    /**
     * Constructor
     *
     * @param RdapClientInterface $client
     * @param AsnService|null $service
     */
    public function __construct(RdapClientInterface $client, ?AsnService $service = null)
    {
        parent::__construct($client);
        if ($service !== null) {
            $this->services = $service;
        }
    }

    /**
     * @return AsnService
     * @throws RdapRemoteRequestException if the bootstrap file can not be fetched
     * @throws InvalidServiceDefinitionException if the bootstrap file is not valid
     */
    public function getService(): AsnService
    {
        if (!$this->services instanceof AsnService) {
            $this->services = $this->loadService(AsnService::class, self::ASN_URI);
        }
        return $this->services;
    }

    /**
     * @return string
     * @link https://datatracker.ietf.org/doc/html/rfc7482#section-3.1.2
     */
    public function getSearchPath(): string
    {
        return '/autnum';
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

        return new AsnResponse($response, $request, $this);
    }
}
