<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use Wikimedia\IPUtils;

class Ipv6Service extends AbstractIpService
{
    /**
     * @inheritDoc
     */
    protected static function isIpVersion(string $target): bool
    {
        return IPUtils::isIPv6($target);
    }
}
