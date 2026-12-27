<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;

class EventAction extends AbstractRdapResponseDataString
{
    /**
     * @var string $name
     */
    protected string $name = 'eventAction';
}
