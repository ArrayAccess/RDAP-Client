<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class EndAddress extends AbstractRdapResponseDataString
{
    protected string $name = 'endAddress';
}
