<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataRecursiveNamedInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use ArrayAccess\RdapClient\Response\Traits\PlainDataTraits;
use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @template TValues of array<array-key, mixed> = array<array-key, mixed>
 * @template-implements IteratorAggregate<array-key, mixed>
 */
abstract class AbstractRdapResponseDataRecursiveArray implements
    RdapResponseDataRecursiveNamedInterface,
    IteratorAggregate
{
    use AllowedKeyDataTraits;
    use PlainDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    /**
     * @var TValues $values The values of the data
     */
    protected array $values = [];

    /**
     * @inheritDoc
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get values of the data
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
     * Get plain data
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
