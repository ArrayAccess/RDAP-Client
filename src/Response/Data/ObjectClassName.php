<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataObjectDataClassNameInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class ObjectClassName extends AbstractRdapResponseDataString implements RdapResponseDataObjectDataClassNameInterface
{
    protected string $name = 'objectClassName';
}
