<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArray;

/**
 * IP network a reverse DNS domain is about
 */
class Network extends AbstractRdapResponseDataRecursiveArray
{
    protected string $name = 'network';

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
