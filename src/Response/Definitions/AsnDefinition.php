<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\Country;
use ArrayAccess\RdapClient\Response\Data\EndAutNum;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\StartAutNum;
use ArrayAccess\RdapClient\Response\Data\Type;

class AsnDefinition extends AbstractResponseDefinition
{
    protected ?Port43 $port43 = null;

    protected ?StartAutNum $startAutnum = null;

    protected ?EndAutNum $endAutnum = null;

    /**
     * @var Type|null $type The type given by the registry
     */
    protected ?Type $type = null;

    /**
     * @var Country|null $country The country code
     */
    protected ?Country $country = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'port43' => $this->port43 = self::expect($data, Port43::class),
            'startAutnum' => $this->startAutnum = self::expect($data, StartAutNum::class),
            'endAutnum' => $this->endAutnum = self::expect($data, EndAutNum::class),
            'type' => $this->type = self::expect($data, Type::class),
            'country' => $this->country = self::expect($data, Country::class),
            default => parent::fill($key, $data),
        };
    }

    public function getPort43(): ?Port43
    {
        return $this->port43;
    }

    public function getStartAutnum(): ?StartAutNum
    {
        return $this->startAutnum;
    }

    public function getEndAutnum(): ?EndAutNum
    {
        return $this->endAutnum;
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
}
