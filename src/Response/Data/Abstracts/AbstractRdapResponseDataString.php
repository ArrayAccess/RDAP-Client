<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;

abstract class AbstractRdapResponseDataString implements
    RdapResponseDataStringableInterface,
    RdapResponseDataNamedInterface
{
    use AllowedKeyDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    /**
     * Constructor
     *
     * @param string $values The value of the data
     */
    public function __construct(
        protected string $values,
    ) {}

    /**
     * @inheritDoc
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @return string The name of the class
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getStringData(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function jsonSerialize(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getPlainData(): string
    {
        return $this->values;
    }
}
