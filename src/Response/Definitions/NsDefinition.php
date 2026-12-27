<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\IpAddresses;
use ArrayAccess\RdapClient\Response\Data\LdhName;

class NsDefinition extends AbstractResponseDefinition
{
    protected ?LdhName $ldhName = null;

    protected ?IpAddresses $ipAddresses = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'ldhName' => $this->ldhName = self::expect($data, LdhName::class),
            'ipAddresses' => $this->ipAddresses = self::expect($data, IpAddresses::class),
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
}
