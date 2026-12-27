<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveNamed;

class Roles extends AbstractRdapResponseDataRecursiveNamed
{
    protected string $name = 'roles';
}
