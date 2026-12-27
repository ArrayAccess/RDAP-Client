<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataObjectDataClassNameInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataString;
use ArrayAccess\RdapClient\Response\ObjectClass;

class ObjectClassName extends AbstractRdapResponseDataString implements RdapResponseDataObjectDataClassNameInterface
{
    protected string $name = 'objectClassName';

    /**
     * Get the object class, or null when the name is not one RFC 9083 defines
     *
     * @return ObjectClass|null
     */
    public function getObjectClass(): ?ObjectClass
    {
        return ObjectClass::tryFrom($this->values);
    }
}
