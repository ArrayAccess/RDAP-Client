<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class Rel extends AbstractRdapResponseDataString
{
    protected string $name = 'rel';
}
