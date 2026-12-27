<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\EndAutNum;
use ArrayAccess\RdapClient\Response\Data\Port43;
use ArrayAccess\RdapClient\Response\Data\StartAutNum;

class AsnDefinition extends AbstractResponseDefinition
{
    protected ?Port43 $port43 = null;

    protected ?StartAutNum $startAutnum = null;

    protected ?EndAutNum $endAutnum = null;

    /**
     * @inheritDoc
     */
    protected function fill(string $key, RdapResponseDataInterface $data): void
    {
        match ($key) {
            'port43' => $this->port43 = self::expect($data, Port43::class),
            'startAutnum' => $this->startAutnum = self::expect($data, StartAutNum::class),
            'endAutnum' => $this->endAutnum = self::expect($data, EndAutNum::class),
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
}
