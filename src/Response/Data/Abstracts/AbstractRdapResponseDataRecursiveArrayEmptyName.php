<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataRecursiveEmptyNameInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use ArrayAccess\RdapClient\Response\Traits\PlainDataTraits;
use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @template TValues of array<array-key, mixed> = array<array-key, mixed>
 * @template-implements IteratorAggregate<array-key, mixed>
 */
abstract class AbstractRdapResponseDataRecursiveArrayEmptyName implements
    RdapResponseDataRecursiveEmptyNameInterface,
    IteratorAggregate
{
    use AllowedKeyDataTraits;
    use PlainDataTraits;

    /**
     * @var TValues $values The values of the data
     */
    protected array $values = [];

    /**
     * @inheritDoc
     */
    final public function getName(): null
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @return TValues
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->getValues();
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getPlainData(): array
    {
        return self::plainDataOf($this->getValues());
    }

    /**
     * @return Traversable<array-key, mixed>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->getValues());
    }
}
