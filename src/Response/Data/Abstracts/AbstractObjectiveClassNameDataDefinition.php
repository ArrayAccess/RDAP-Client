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
        return $this->find('objectClassName', ObjectClassName::class)
            ?? new ObjectClassName($this->getExpectedObjectClass()->value);
    }

    /**
     * Get the data of a key, when it is of the expected class
     *
     * @template T of RdapResponseDataNamedInterface
     * @param string $key
     * @param class-string<T> $class
     * @return T|null null when the key is missing, or holds another data
     */
    protected function find(string $key, string $class): ?RdapResponseDataNamedInterface
    {
        $data = $this->values[$key] ?? null;

        return $data instanceof $class ? $data : null;
    }
}
