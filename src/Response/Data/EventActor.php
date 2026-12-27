<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class EventActor extends AbstractRdapResponseDataString
{
    /**
     * @var string $name
     */
    protected string $name = 'eventActor';
}
