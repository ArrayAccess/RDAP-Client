<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use function explode;
use function is_numeric;
use function preg_match;
use function reset;
use function str_contains;
use function strtolower;
use function trim;

class AsnService extends AbstractRdapService
{
    /**
     * The largest AS number, as AS numbers are 32-bit unsigned integers (RFC 6793)
     */
    public const MAX_INTEGER = 2 ** 32 - 1;

    /**
     * @inheritDoc
     */
    protected function normalizeSource(string $target): string
    {
        if (str_contains($target, '.')) {
            $this->throwInvalidTarget($target);
        }
        if (is_numeric($target)) {
            return $target;
        }
        $explode = explode('-', $target);
        // xx-xxx
        if (count($explode) !== 2) {
            $this->throwInvalidTarget($target);
        }
        foreach ($explode as $item) {
            if (str_contains($item, '.')
                || !is_numeric($item)
                || ((int) $item) < 0
                || ((int) $item) > self::MAX_INTEGER
            ) {
                $this->throwInvalidTarget($target);
            }
        }
        return $target;
    }

    /**
     * @inheritDoc
     */
    public function normalize(string $target): ?string
    {
        $target = trim($target);
        if ($target === '') {
            return null;
        }
        $target = strtolower($target);
        if (preg_match('~^(?:asn?)?([0-9]+)$~', $target, $match) !== 1) {
            return null;
        }
        $integer = ((int) ($match[1]));
        return $integer > 0 && $integer <= self::MAX_INTEGER ? $match[1] : null;
    }

    /**
     * @inheritDoc
     */
    public function getRdapURL(string|int $target): ?string
    {
        $target = $this->normalize((string) $target);
        if ($target === null) {
            return null;
        }
        if ($target < 0 || $target > self::MAX_INTEGER) {
            return null;
        }
        foreach ($this->services as $service) {
            $url = reset($service[1]);
            if ($url === false || $url === '') {
                continue;
            }
            foreach ($service[0] as $number) {
                if (!str_contains($number, '-')) {
                    if (!is_numeric($number)) {
                        continue;
                    }
                    if ($target === $number) {
                        return $url;
                    }
                    continue;
                }
                [$start, $end] = explode('-', $number);
                if ($start <= $target && $end >= $target) {
                    return $url;
                }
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
