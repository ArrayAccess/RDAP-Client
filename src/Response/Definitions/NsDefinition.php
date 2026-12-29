<?php
declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Definitions;

use ArrayAccess\RdapClient\Response\Data\IpAddresses;
use ArrayAccess\RdapClient\Response\Data\LdhName;
use ArrayAccess\RdapClient\Response\Data\Port43;

class NsDefinition extends AbstractResponseDefinition
{
    protected ?LdhName $ldhName = null;

    protected ?IpAddresses $ipAddresses = null;

    /**
     * @var Port43|null $port43 The WHOIS server
     */
    protected ?Port43 $port43 = null;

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
}
