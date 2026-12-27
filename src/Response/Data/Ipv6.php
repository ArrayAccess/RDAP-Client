<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveNamed;

class Ipv6 extends AbstractRdapResponseDataRecursiveNamed
{
    protected string $name = 'v6';
}
