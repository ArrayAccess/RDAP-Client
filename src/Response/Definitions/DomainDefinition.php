<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\NameServers;
use ArrayAccess\RdapClient\Response\Data\Network;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\PublicIds;
use ArrayAccess\RdapClient\Response\Data\SecureDNS;
use ArrayAccess\RdapClient\Response\Data\UnicodeName;
use ArrayAccess\RdapClient\Response\Data\Variants;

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
     * @var UnicodeName|null $unicodeName The name with its accented or non-Latin characters
     */
    protected ?UnicodeName $unicodeName = null;

    /**
     * @var Variants|null $variants The variants of the domain
     */
    protected ?Variants $variants = null;

    /**
     * @var Network|null $network The IP network a reverse DNS domain is about
     */
    protected ?Network $network = null;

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
            'unicodeName' => $this->unicodeName = self::expect($data, UnicodeName::class),
            'variants' => $this->variants = self::expect($data, Variants::class),
            'network' => $this->network = self::expect($data, Network::class),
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

    /**
     * Get the name with its accented or non-Latin characters
     *
     * @return UnicodeName|null
     */
    public function getUnicodeName(): ?UnicodeName
    {
        return $this->unicodeName;
    }

    /**
     * Get the variants of the domain
     *
     * @return Variants|null
     */
    public function getVariants(): ?Variants
    {
        return $this->variants;
    }

    /**
     * Get the IP network a reverse DNS domain is about
     *
     * @return Network|null
     */
    public function getNetwork(): ?Network
    {
        return $this->network;
    }
}
