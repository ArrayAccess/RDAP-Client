<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use Wikimedia\IPUtils;

use function explode;
use function reset;
use function str_contains;
use function strcmp;

/**
 * Finds the RDAP server of an IP address or network from the most specific bootstrap entry
 *
 * @link https://datatracker.ietf.org/doc/html/rfc9224#section-5.1
 */
abstract class AbstractIpService extends AbstractRdapService
{
    /**
     * @var array<string, array{start: string, end: string, length: int}|false> The parsed bootstrap entries
     */
    private array $entries = [];

    /**
     * Tell whether the target is an address or a network of the IP version of the service
     *
     * @param string $target
     * @return bool
     */
    abstract protected static function isIpVersion(string $target): bool;

    /**
     * Give the canonical form of an address or a network of the IP version of the service
     *
     * The canonical form is compressed and lowercase, and a network is brought back to its prefix
     * boundary, as registries only answer for aligned networks: 194.167.137.5/16 becomes 194.167.0.0/16.
     *
     * @param string $target
     * @return string|null The canonical target, or null if it is not valid
     */
    public static function canonicalize(string $target): ?string
    {
        if (!static::isIpVersion($target)) {
            return null;
        }

        return IPUtils::prettifyIP(str_contains($target, '/') ? IPUtils::sanitizeRange($target) : $target);
    }

    /**
     * @inheritDoc
     */
    public function normalize(string $target): ?string
    {
        return static::canonicalize($target);
    }

    /**
     * @inheritDoc
     */
    protected function normalizeSource(string $target): string
    {
        $normalized = str_contains($target, '/') ? $this->normalize($target) : null;

        if ($normalized === null) {
            $this->throwInvalidTarget($target);
        }

        return $normalized;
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

        [$start, $end] = IPUtils::parseRange($target);
        $found = null;
        $length = -1;

        foreach ($this->services as $service) {
            $urls = $service[1] ?? [];
            $url = reset($urls);

            if ($url === false || $url === '') {
                continue;
            }

            foreach ($service[0] ?? [] as $cidr) {
                $entry = $this->entries[$cidr] ??= $this->parseEntry($cidr);

                if ($entry === false
                    || $entry['length'] <= $length
                    || strcmp($entry['start'], (string) $start) > 0
                    || strcmp((string) $end, $entry['end']) > 0
                ) {
                    continue;
                }

                $found = $url;
                $length = $entry['length'];
            }
        }

        return $found;
    }

    /**
     * Parse a bootstrap entry into its bounds and prefix length
     *
     * @param string $cidr
     * @return array{start: string, end: string, length: int}|false
     */
    private function parseEntry(string $cidr): array|false
    {
        if (!str_contains($cidr, '/') || !static::isIpVersion($cidr)) {
            return false;
        }

        [$start, $end] = IPUtils::parseRange($cidr);

        if ($start === false || $end === false) {
            return false;
        }

        return ['start' => $start, 'end' => $end, 'length' => (int) explode('/', $cidr)[1]];
    }
}
