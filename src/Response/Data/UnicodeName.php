<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

/**
 * Name of a domain or a nameserver, with its accented or non-Latin characters
 */
class UnicodeName extends AbstractRdapResponseDataString
{
    protected string $name = 'unicodeName';
}
