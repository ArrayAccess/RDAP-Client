<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArray;
use ArrayAccess\RdapClient\Response\Data\Definitions\VariantsDefinition;

use function array_values;

/**
 * Variants of an internationalized domain
 */
class Variants extends AbstractRdapResponseDataRecursiveArray
{
    protected string $name = 'variants';

    /**
     * Constructor
     *
     * @param VariantsDefinition ...$data
     */
    public function __construct(VariantsDefinition ...$data)
    {
        $this->values = array_values($data);
    }
}
