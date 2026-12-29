<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\NameServers;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\PublicIds;
use ArrayAccess\RdapClient\Response\Data\SecureDNS;

class DomainDefinition extends AbstractResponseDefinition
{
    protected ?LdhName $ldhName = null;

    protected ?SecureDNS $secureDNS = null;

    protected ?NameServers $nameservers = null;

    /**
     * @var PublicIds|null $publicIds The public identifiers
     */
    protected ?PublicIds $publicIds = null;

    /**
     * @var Port43|null $port43 The WHOIS server
     */
    protected ?Port43 $port43 = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'ldhName' => $this->ldhName = self::expect($data, LdhName::class),
            'secureDNS' => $this->secureDNS = self::expect($data, SecureDNS::class),
            'nameservers' => $this->nameservers = self::expect($data, NameServers::class),
            'publicIds' => $this->publicIds = self::expect($data, PublicIds::class),
            'port43' => $this->port43 = self::expect($data, Port43::class),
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

    /**
     * Get the public identifiers
     *
     * @return PublicIds|null
     */
    public function getPublicIds(): ?PublicIds
    {
        return $this->publicIds;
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
}
