<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataConformanceInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableEmptyNameInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveNamed;

use function str_starts_with;

class RdapConformance extends AbstractRdapResponseDataRecursiveNamed implements RdapResponseDataConformanceInterface
{
    protected string $name = 'rdapConformance';

    /**
     * @inheritDoc
     * @return bool
     */
    public function rootOnly(): bool
    {
        return true;
    }

    /**
     * @return list<RdapResponseDataStringableEmptyNameInterface>
     */
    public function getHints(): array
    {
        return $this->values->getValues();
    }

    /**
     * @inheritDoc
     * @param string $hint
     * @return bool
     */
    public function containHint(string $hint): bool
    {
        return array_any($this->values->getValues(), fn($hintObject) => $hintObject->getStringData() === $hint);
    }

    /**
     * @inheritDoc
     * @param string $hint
     * @return bool
     */
    public function containPrefixHint(string $hint): bool
    {
        return array_any($this->values->getValues(), fn($hintObject) => str_starts_with($hintObject->getStringData(), $hint));
    }

    /**
     * Check if a member of the response belongs to one of the extensions
     *
     * RFC 9083 names it after the identifier of its extension, alone or followed by an underscore.
     *
     * @param string $member The name of the member
     * @return bool
     */
    public function announces(string $member): bool
    {
        return array_any(
            $this->toArray(),
            static fn(string $extension): bool => $member === $extension || str_starts_with($member, $extension . '_'),
        );
    }

    /**
     * @return array<array-key, string>
     */
    public function toArray(): array
    {
        $hints = [];
        foreach ($this->getHints() as $hint) {
            $hints[] = $hint->getStringData();
        }
        return $hints;
    }
}
