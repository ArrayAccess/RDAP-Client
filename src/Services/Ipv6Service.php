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

    /**
     * @inheritDoc
     */
    public static function fromJson(string $json, string $source = 'JSON'): static
    {
        return new static(...self::decodeBootstrap($json, $source));
    }
}
