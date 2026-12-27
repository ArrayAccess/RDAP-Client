<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use function end;
use function explode;
use function idn_to_ascii;
use function in_array;
use function reset;
use function str_contains;
use function strlen;
use function strtolower;
use function trim;

class DomainService extends AbstractRdapService
{
    /**
     * @inheritDoc
     */
    protected function normalizeSource(string $target): string
    {
        if (str_contains($target, '.')) {
            $this->throwInvalidTarget($target);
        }
        if (strlen($target) > 63 || strlen($target) < 1) {
            $this->throwInvalidTarget($target);
        }
        if (idn_to_ascii($target) === false) {
            $this->throwInvalidTarget($target);
        }

        $target = strtolower($target);
        $ascii = idn_to_ascii($target);
        if ($ascii === false) {
            $this->throwInvalidTarget($target);
        }
        return $ascii;
    }

    /**
     * @inheritDoc
     */
    public function normalize(string $target): ?string
    {
        $target = strtolower(trim($target));
        if ($target === '') {
            return null;
        }
        $target = idn_to_ascii($target);
        if ($target === false || $target === '') {
            return null;
        }
        if (strlen($target) > 255) {
            return null;
        }
        foreach (explode('.', $target) as $part) {
            if ($part === '' || strlen($part) > 63) {
                return null;
            }
        }

        return $target;
    }

    /**
     * @inheritDoc
     */
    public function getRdapURL(string $target): ?string
    {
        $target = $this->normalize($target);
        if ($target === null) {
            return null;
        }
        $target = explode('.', $target);
        $target = trim(end($target));
        if ($target === '') {
            return null;
        }
        foreach ($this->services as $service) {
            $url = reset($service[1]);
            if ($url === false || $url === '') {
                continue;
            }
            if (in_array($target, $service[0], true)) {
                return $url;
            }
        }
        return null;
    }

    /**
     * @inheritDoc
     */
    public static function fromJson(string $json, string $source = 'JSON'): static
    {
        return new static(...self::decodeBootstrap($json, $source));
    }
}
