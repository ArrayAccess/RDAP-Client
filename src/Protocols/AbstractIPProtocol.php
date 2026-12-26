<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Protocols;

use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;

abstract class AbstractIPProtocol extends AbstractRdapProtocol
{
    /**
     * @return string
     * @link https://datatracker.ietf.org/doc/html/rfc7482#section-3.1.1
     */
    public function getSearchPath(): string
    {
        return '/ip';
    }

    /**
     * Give the canonical form of the target without loading the bootstrap file
     *
     * @param string $target
     * @return string|null The canonical target, or null if it is not valid
     */
    abstract protected function canonicalize(string $target): ?string;

    /**
     * @inheritDoc
     *
     * The request holds the canonical target, so getTarget() tells which network is looked up
     * when the given one was off its prefix boundary.
     */
    public function find(string $target): ?RdapRequestInterface
    {
        return parent::find($this->canonicalize($target) ?? $target);
    }
}
