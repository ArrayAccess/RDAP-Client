<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class StartAddress extends AbstractRdapResponseDataString
{
    protected string $name = 'startAddress';
}
