<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveEmptyName;
use ArrayAccess\RdapClient\Response\Data\NonStandards\ObjectData;

/**
 * Parameters of a vCard property, the object that follows its name, such as `{"type": "work"}`
 */
class VCardParameters extends AbstractRdapResponseDataRecursiveEmptyName
{
    /**
     * Constructor
     *
     * @param RdapResponseDataNamedInterface|RdapResponseDataStringableInterface ...$data
     */
    public function __construct(
        RdapResponseDataNamedInterface|RdapResponseDataStringableInterface ...$data,
    ) {
        parent::__construct(new ObjectData(...$data));
    }
}
