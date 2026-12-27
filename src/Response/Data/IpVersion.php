<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class IpVersion extends AbstractRdapResponseDataString
{
    protected string $name = 'ipVersion';
}
