<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractObjectiveClassNameDataDefinition;
use ArrayAccess\RdapClient\Response\Data\IpAddresses;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\ObjectClass;

class NameServersDefinition extends AbstractObjectiveClassNameDataDefinition
{
    /**
     * @inheritDoc
     */
    protected function getExpectedObjectClass(): ObjectClass
    {
        return ObjectClass::Nameserver;
    }

    /**
     * @return LdhName|null
     */
    public function getLdhName(): ?LdhName
    {
        return $this->find('ldhName', LdhName::class);
    }

    /**
     * @return IpAddresses|null
     */
    public function getIpAddresses(): ?IpAddresses
    {
        return $this->find('ipAddresses', IpAddresses::class);
    }
}
