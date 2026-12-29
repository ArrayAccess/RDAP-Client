<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArrayEmptyName;

/**
 * Variants of a domain that share the same relation with it
 */
class VariantsDefinition extends AbstractRdapResponseDataRecursiveArrayEmptyName
{
    /**
     * Constructor
     *
     * @param RdapResponseDataNamedInterface ...$values
     */
    public function __construct(
        RdapResponseDataNamedInterface ...$values,
    ) {
        foreach ($values as $value) {
            $this->values[$value->getName()] = $value;
        }
    }
}
