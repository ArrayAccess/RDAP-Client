<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Interfaces\RdapServiceInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Stringable;

abstract class AbstractDateData implements
    RdapResponseDataStringableInterface,
    RdapResponseDataNamedInterface
{
    use AllowedKeyDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    /**
     * @var DateTimeInterface $values date data
     */
    protected DateTimeInterface $values;

    /**
     * Constructor
     *
     * @param string|Stringable|DateTimeInterface $data
     * @throws InvalidDataTypeException if the date is not valid
     */
    public function __construct(string|Stringable|DateTimeInterface $data)
    {
        if (!$data instanceof DateTimeInterface) {
            try {
                $data = new DateTimeImmutable((string) $data);
            } catch (DateMalformedStringException $e) {
                throw new InvalidDataTypeException(
                    sprintf('Date "%s" is not valid', $data),
                    0,
                    $e,
                );
            }
        }
        if (!$data instanceof DateTimeImmutable) {
            $data = DateTimeImmutable::createFromInterface($data);
        }
        $data = $data->setTimezone(new DateTimeZone('Z'));
        $this->values = $data;
    }

    /**
     * @inheritDoc
     * @return bool
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get date
     * @return DateTimeInterface
     */
    public function getDate(): DateTimeInterface
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     * @return string
     */
    public function getValues(): string
    {
        return $this->getStringData();
    }

    /**
     * @inheritDoc
     */
    public function getStringData(): string
    {
        return $this->values->format(RdapServiceInterface::DATE_FORMAT);
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->getStringData();
    }

    /**
     * @inheritDoc
     * @return string
     */
    public function jsonSerialize(): string
    {
        return $this->getStringData();
    }

    /**
     * @inheritDoc
     * @return string
     */
    public function getPlainData(): string
    {
        return $this->getStringData();
    }
}
