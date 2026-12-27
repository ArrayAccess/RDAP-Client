<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractObjectiveClassNameDataDefinition;
use ArrayAccess\RdapClient\Response\ObjectClass;

class NameserverDefinitionObjectClassName extends AbstractObjectiveClassNameDataDefinition
{
    /**
     * @inheritDoc
     */
    protected function getExpectedObjectClass(): ObjectClass
    {
        return ObjectClass::Nameserver;
    }
}
