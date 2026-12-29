<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\ReverseZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReverseZone::class)]
final class ReverseZoneTest extends TestCase
{
    #[DataProvider('provideIpv4Domains')]
    public function testIpv4NetworkIsFound(string $domain, ?string $network): void
    {
        self::assertSame($network, ReverseZone::toIpv4Network($domain));
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideIpv4Domains(): iterable
    {
        yield 'network' => ['2.0.192.in-addr.arpa', '192.0.2.0/24'];
        yield 'address' => ['1.2.0.192.in-addr.arpa', '192.0.2.1/32'];
        yield 'first octet only' => ['192.IN-ADDR.ARPA', '192.0.0.0/8'];
        yield 'classless delegation' => ['0-25.2.0.192.in-addr.arpa', '192.0.2.0/24'];
        yield 'name below an address' => ['5.1.2.0.192.in-addr.arpa', '192.0.2.1/32'];
        yield 'octet out of range' => ['256.in-addr.arpa', null];
        yield 'whole zone' => ['in-addr.arpa', null];
        yield 'IPv6 domain' => ['8.b.d.0.1.0.0.2.ip6.arpa', null];
        yield 'other domain' => ['2.0.192.example.com', null];
    }

    #[DataProvider('provideIpv6Domains')]
    public function testIpv6NetworkIsFound(string $domain, ?string $network): void
    {
        self::assertSame($network, ReverseZone::toIpv6Network($domain));
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideIpv6Domains(): iterable
    {
        yield 'network' => ['8.B.D.0.1.0.0.2.ip6.arpa', '2001:0db8:0000:0000:0000:0000:0000:0000/32'];
        yield 'prefix inside a group' => ['0.8.b.d.0.1.0.0.2.ip6.arpa', '2001:0db8:0000:0000:0000:0000:0000:0000/36'];
        yield 'address' => [
            '1.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.0.8.b.d.0.1.0.0.2.ip6.arpa',
            '2001:0db8:0000:0000:0000:0000:0000:0001/128',
        ];
        yield 'not a hexadecimal digit' => ['g.ip6.arpa', null];
        yield 'whole zone' => ['ip6.arpa', null];
        yield 'IPv4 domain' => ['2.0.192.in-addr.arpa', null];
    }
}
