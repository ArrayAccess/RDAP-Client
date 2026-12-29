<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\IpAddresses;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\UnicodeName;

class NsDefinition extends AbstractResponseDefinition
{
    protected ?LdhName $ldhName = null;

    protected ?IpAddresses $ipAddresses = null;

    /**
     * @var Port43|null $port43 The WHOIS server
     */
    protected ?Port43 $port43 = null;

    /**
     * @var UnicodeName|null $unicodeName The name with its accented or non-Latin characters
     */
    protected ?UnicodeName $unicodeName = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'ldhName' => $this->ldhName = self::expect($data, LdhName::class),
            'ipAddresses' => $this->ipAddresses = self::expect($data, IpAddresses::class),
            'port43' => $this->port43 = self::expect($data, Port43::class),
            'unicodeName' => $this->unicodeName = self::expect($data, UnicodeName::class),
            default => parent::fill($key, $data),
        };
    }

    public function getLdhName(): ?LdhName
    {
        return $this->ldhName;
    }

    public function getIpAddresses(): ?IpAddresses
    {
        return $this->ipAddresses;
    }

    /**
     * Get the WHOIS server
     *
     * @return Port43|null
     */
    public function getPort43(): ?Port43
    {
        return $this->port43;
    }

    /**
     * Get the name with its accented or non-Latin characters
     *
     * @return UnicodeName|null
     */
    public function getUnicodeName(): ?UnicodeName
    {
        return $this->unicodeName;
    }
}
