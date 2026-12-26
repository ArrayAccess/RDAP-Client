<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\Ipv6Service;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Ipv6Service::class)]
final class Ipv6ServiceTest extends TestCase
{
    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/ipv6.json';

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function targets(): iterable
    {
        yield 'address' => ['2001:67c:2e8::1', 'https://rdap.db.ripe.net/'];
        yield 'expanded address' => ['2001:067c:02e8:0000:0000:0000:0000:0001', 'https://rdap.db.ripe.net/'];
        yield 'RIPE NCC prefix' => ['2001:67c:2e8::/48', 'https://rdap.db.ripe.net/'];
        yield 'prefix off its boundary' => ['2001:67c:2e8:1::5/48', 'https://rdap.db.ripe.net/'];
        yield 'APNIC prefix' => ['2001:db8::/32', 'https://rdap.apnic.net/'];
        yield 'AFRINIC prefix' => ['2c0f:f000::/24', 'https://rdap.afrinic.net/rdap/'];
        yield 'prefix wider than any entry' => ['2000::/3', null];
        yield 'loopback' => ['::1', null];
        yield 'IPv4' => ['193.0.6.139', null];
        yield 'prefix over 128' => ['2001:db8::/129', null];
    }

    #[DataProvider('targets')]
    public function testGetRdapUrl(string $target, ?string $expected): void
    {
        self::assertSame($expected, Ipv6Service::fromFile(self::BOOTSTRAP)->getRdapURL($target));
    }

    public function testMostSpecificEntryWinsWhateverItsPosition(): void
    {
        $service = Ipv6Service::fromFile(self::BOOTSTRAP);
        $service->append('https://rdap.example/', '2001:67c:2e8::/48');

        self::assertSame('https://rdap.example/', $service->getRdapURL('2001:67c:2e8::1'));
        self::assertSame('https://rdap.db.ripe.net/', $service->getRdapURL('2001:67c:2e9::1'));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function normalizedTargets(): iterable
    {
        yield 'address' => ['2001:67c:2e8::1', '2001:67c:2e8::1'];
        yield 'expanded address' => ['2001:067C:02E8:0000:0000:0000:0000:0001', '2001:67c:2e8::1'];
        yield 'prefix' => ['2001:67c:2e8::/48', '2001:67c:2e8::/48'];
        yield 'prefix off its boundary' => ['2001:67c:2e8:1::5/48', '2001:67c:2e8::/48'];
        yield 'prefix over 128' => ['2001:db8::/129', null];
        yield 'IPv4' => ['193.0.6.139', null];
    }

    #[DataProvider('normalizedTargets')]
    public function testNormalize(string $target, ?string $expected): void
    {
        self::assertSame($expected, Ipv6Service::fromFile(self::BOOTSTRAP)->normalize($target));
    }
}
