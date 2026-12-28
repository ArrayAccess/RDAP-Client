<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use ArrayAccess\RdapClient\Response\Traits\PlainDataTraits;
use Stringable;

use function is_array;

abstract class AbstractArrayOrStringData implements RdapResponseDataNamedInterface
{
    use AllowedKeyDataTraits;
    use PlainDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    /**
     * @param array<array-key, mixed>|string|Stringable $values
     */
    public function __construct(
        protected array|string|Stringable $values,
    ) {}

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
     * @return array<array-key, mixed>|string|Stringable
     */
    public function getValues(): array|string|Stringable
    {
        return $this->values;
    }

    /**
     * @return array<array-key, mixed>|string|Stringable
     */
    public function jsonSerialize(): array|string|Stringable
    {
        return $this->getValues();
    }

    /**
     * @return array<array-key, mixed>|string|Stringable
     */
    public function getPlainData(): array|string|Stringable
    {
        if (is_array($this->values)) {
            return self::plainDataOf($this->values);
        }

        return $this->values instanceof RdapResponseDataStringableInterface
            ? $this->values->getStringData()
            : $this->values;
    }
}
