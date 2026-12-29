<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\Country;
use ArrayAccess\RdapClient\Response\Data\EndAddress;
use ArrayAccess\RdapClient\Response\Data\IpVersion;
use ArrayAccess\RdapClient\Response\Data\ParentHandle;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\StartAddress;
use ArrayAccess\RdapClient\Response\Data\Type;

class IpDefinition extends AbstractResponseDefinition
{
    protected ?IpVersion $ipVersion = null;

    protected ?Port43 $port43 = null;

    protected ?StartAddress $startAddress = null;

    protected ?EndAddress $endAddress = null;

    /**
     * @var Type|null $type The type given by the registry
     */
    protected ?Type $type = null;

    /**
     * @var Country|null $country The country code
     */
    protected ?Country $country = null;

    /**
     * @var ParentHandle|null $parentHandle The handle of the parent network
     */
    protected ?ParentHandle $parentHandle = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'ipVersion' => $this->ipVersion = self::expect($data, IpVersion::class),
            'port43' => $this->port43 = self::expect($data, Port43::class),
            'startAddress' => $this->startAddress = self::expect($data, StartAddress::class),
            'endAddress' => $this->endAddress = self::expect($data, EndAddress::class),
            'type' => $this->type = self::expect($data, Type::class),
            'country' => $this->country = self::expect($data, Country::class),
            'parentHandle' => $this->parentHandle = self::expect($data, ParentHandle::class),
            default => parent::fill($key, $data),
        };
    }

    public function getIpVersion(): ?IpVersion
    {
        return $this->ipVersion;
    }

    public function getPort43(): ?Port43
    {
        return $this->port43;
    }

    public function getStartAddress(): ?StartAddress
    {
        return $this->startAddress;
    }

    public function getEndAddress(): ?EndAddress
    {
        return $this->endAddress;
    }

    /**
     * Get the type given by the registry
     *
     * @return Type|null
     */
    public function getType(): ?Type
    {
        return $this->type;
    }

    /**
     * Get the country code
     *
     * @return Country|null
     */
    public function getCountry(): ?Country
    {
        return $this->country;
    }

    /**
     * Get the handle of the parent network
     *
     * @return ParentHandle|null
     */
    public function getParentHandle(): ?ParentHandle
    {
        return $this->parentHandle;
    }
}
