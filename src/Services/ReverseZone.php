<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use function array_pad;
use function array_reverse;
use function array_slice;
use function count;
use function explode;
use function implode;
use function preg_match;
use function str_ends_with;
use function str_split;
use function strlen;
use function strtolower;
use function substr;

/**
 * Finds the IP network a reverse DNS domain is about
 *
 * @link https://datatracker.ietf.org/doc/html/rfc9082#section-3.1.3
 */
final class ReverseZone
{
    private const string IPV4_SUFFIX = '.in-addr.arpa';

    private const string IPV6_SUFFIX = '.ip6.arpa';

    /**
     * Get the IPv4 network of a domain under `in-addr.arpa`
     *
     * 2.0.192.in-addr.arpa gives 192.0.2.0/24. The labels that are not part of an address, such as
     * those of a classless delegation (RFC 2317), are left out.
     *
     * @param string $domain
     * @return string|null null when the domain is not a reverse one, or names no network
     */
    public static function toIpv4Network(string $domain): ?string
    {
        $octets = self::readLabels($domain, self::IPV4_SUFFIX, '~\A(?:0|[1-9]\d?|1\d\d|2[0-4]\d|25[0-5])\z~', 4);
        if ($octets === []) {
            return null;
        }

        return implode('.', array_pad($octets, 4, '0')) . '/' . 8 * count($octets);
    }

    /**
     * Get the IPv6 network of a domain under `ip6.arpa`
     *
     * 8.b.d.0.1.0.0.2.ip6.arpa gives 2001:0db8:0000:0000:0000:0000:0000:0000/32.
     *
     * @param string $domain
     * @return string|null null when the domain is not a reverse one, or names no network
     */
    public static function toIpv6Network(string $domain): ?string
    {
        $digits = self::readLabels($domain, self::IPV6_SUFFIX, '~\A[0-9a-f]\z~', 32);
        if ($digits === []) {
            return null;
        }

        $groups = str_split(implode('', array_pad($digits, 32, '0')), 4);

        return implode(':', $groups) . '/' . 4 * count($digits);
    }

    /**
     * Read the labels of a reverse domain that are part of an address, in the order of the address
     *
     * @param string $domain
     * @param string $suffix The zone the domain must be under
     * @param string $pattern The pattern of a label that is part of an address
     * @param int $limit The number of labels of a whole address
     * @return list<string>
     */
    private static function readLabels(string $domain, string $suffix, string $pattern, int $limit): array
    {
        $domain = strtolower($domain);
        if (!str_ends_with($domain, $suffix)) {
            return [];
        }

        $labels = [];
        $names = array_reverse(explode('.', substr($domain, 0, -strlen($suffix))));
        foreach (array_slice($names, 0, $limit) as $name) {
            if (preg_match($pattern, $name) !== 1) {
                break;
            }
            $labels[] = $name;
        }

        return $labels;
    }
}
