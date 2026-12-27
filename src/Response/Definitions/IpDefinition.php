<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\EndAddress;
use ArrayAccess\RdapClient\Response\Data\IpVersion;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\StartAddress;

class IpDefinition extends AbstractResponseDefinition
{
    protected ?IpVersion $ipVersion = null;

    protected ?Port43 $port43 = null;

    protected ?StartAddress $startAddress = null;

    protected ?EndAddress $endAddress = null;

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
}
