<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response;

/**
 * Object classes defined by RFC 9083, as named in `objectClassName`
 */
enum ObjectClass: string
{
    case Domain = 'domain';

    case IpNetwork = 'ip network';

    case Autnum = 'autnum';

    case Nameserver = 'nameserver';

    case Entity = 'entity';
}
