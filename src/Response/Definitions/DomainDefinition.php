<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\NameServers;
use ArrayAccess\RdapClient\Response\Data\SecureDNS;

class DomainDefinition extends AbstractResponseDefinition
{
    protected ?LdhName $ldhName = null;

    protected ?SecureDNS $secureDNS = null;

    protected ?NameServers $nameservers = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'ldhName' => $this->ldhName = self::expect($data, LdhName::class),
            'secureDNS' => $this->secureDNS = self::expect($data, SecureDNS::class),
            'nameservers' => $this->nameservers = self::expect($data, NameServers::class),
            default => parent::fill($key, $data),
        };
    }

    public function getLdhName(): ?LdhName
    {
        return $this->ldhName;
    }

    public function getSecureDNS(): ?SecureDNS
    {
        return $this->secureDNS;
    }

    public function getNameservers(): ?NameServers
    {
        return $this->nameservers;
    }
}
