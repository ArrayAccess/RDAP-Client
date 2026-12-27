<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Data\ObjectClassName;
use ArrayAccess\RdapClient\Response\ObjectClass;

/**
 * Base of the objects found in a list, whose class name is known from the list they are found in
 */
abstract class AbstractObjectiveClassNameDataDefinition extends AbstractRdapResponseDataRecursiveArrayEmptyName
{
    /**
     * Constructor
     *
     * The object class name given by the response is kept as is, and the expected one is used only when it is missing.
     *
     * @param RdapResponseDataNamedInterface ...$values
     */
    public function __construct(
        RdapResponseDataNamedInterface ...$values,
    ) {
        $this->values['objectClassName'] = new ObjectClassName($this->getExpectedObjectClass()->value);
        foreach ($values as $value) {
            $this->values[$value->getName()] = $value;
        }
    }

    /**
     * Get the object class the list expects
     *
     * @return ObjectClass
     */
    abstract protected function getExpectedObjectClass(): ObjectClass;

    /**
     * Get the object class name, as given by the response or else as expected
     *
     * @return ObjectClassName
     */
    public function getObjectClassName(): ObjectClassName
    {
        $objectClassName = $this->values['objectClassName'] ?? null;

        return $objectClassName instanceof ObjectClassName
            ? $objectClassName
            : new ObjectClassName($this->getExpectedObjectClass()->value);
    }
}
