<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;

abstract class AbstractBooleanData implements RdapResponseDataNamedInterface
{
    use AllowedKeyDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    public function __construct(
        protected bool $values,
    ) {}

    public function rootOnly(): bool
    {
        return false;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValues(): bool
    {
        return $this->values;
    }

    public function jsonSerialize(): bool
    {
        return $this->getValues();
    }

    public function getPlainData(): bool
    {
        return $this->getValues();
    }
}
