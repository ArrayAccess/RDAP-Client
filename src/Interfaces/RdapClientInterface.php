<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces;

use Psr\Log\LoggerInterface;

interface RdapClientInterface
{
    public const IPV4 = 'ipv4';
    public const IPV6 = 'ipv6';
    public const DOMAIN = 'domain';
    public const NS = 'ns';
    public const ASN = 'asn';

    /**
     * Get the PSR-3 logger the protocols send their messages to
     *
     * @return LoggerInterface a logger that discards every message when none was given
     */
    public function getLogger(): LoggerInterface;
}
