<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveNamed;

class Ipv4 extends AbstractRdapResponseDataRecursiveNamed
{
    protected string $name = 'v4';
}
