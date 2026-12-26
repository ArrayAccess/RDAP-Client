<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\Ipv4Service;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Ipv4Service::class)]
final class Ipv4ServiceTest extends TestCase
{
    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/ipv4.json';

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function targets(): iterable
    {
        yield 'RIPE NCC' => ['193.0.6.139', 'https://rdap.db.ripe.net/'];
        yield 'ARIN' => ['8.8.8.8', 'https://rdap.arin.net/registry/'];
        yield 'APNIC' => ['1.1.1.1', 'https://rdap.apnic.net/'];
        yield 'AFRINIC' => ['41.0.0.1', 'https://rdap.afrinic.net/rdap/'];
        yield 'LACNIC' => ['200.1.1.1', 'https://rdap.lacnic.net/rdap/'];
        yield 'prefix' => ['194.167.0.0/16', 'https://rdap.db.ripe.net/'];
        yield 'prefix off its boundary' => ['194.167.137.5/16', 'https://rdap.db.ripe.net/'];
        yield 'prefix wider than any entry' => ['192.0.0.0/2', null];
        yield 'loopback' => ['127.0.0.1', null];
        yield 'private network' => ['10.0.0.1', null];
        yield 'byte over 255' => ['999.1.1.1', null];
        yield 'not an address' => ['not.an.ip', null];
        yield 'prefix over 32' => ['1.2.3.4/33', null];
    }

    #[DataProvider('targets')]
    public function testGetRdapUrl(string $target, ?string $expected): void
    {
        self::assertSame($expected, Ipv4Service::fromFile(self::BOOTSTRAP)->getRdapURL($target));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function recoveredTargets(): iterable
    {
        yield 'recovered from an ARIN block' => ['137.59.0.1', 'https://rdap.apnic.net/'];
        yield 'recovered from another ARIN block' => ['45.64.0.1', 'https://rdap.apnic.net/'];
        yield 'recovered beyond the first address of its block' => ['137.59.128.1', 'https://rdap.apnic.net/'];
        yield 'recovered by a registry listed after the block owner' => ['160.19.92.1', 'https://rdap.db.ripe.net/'];
        yield 'not recovered' => ['137.60.0.1', 'https://rdap.arin.net/registry/'];
    }

    #[DataProvider('recoveredTargets')]
    public function testGetRdapUrlWithRecoveredAddresses(string $target, string $expected): void
    {
        $service = Ipv4Service::fromFile(self::BOOTSTRAP)->addRecoveredIpv4();

        self::assertSame($expected, $service->getRdapURL($target));
    }

    public function testMostSpecificEntryWinsWhateverItsPosition(): void
    {
        $service = Ipv4Service::fromFile(self::BOOTSTRAP);
        $service->append('https://rdap.example/', '193.0.6.0/24');

        self::assertSame('https://rdap.example/', $service->getRdapURL('193.0.6.139'));
        self::assertSame('https://rdap.db.ripe.net/', $service->getRdapURL('193.0.7.1'));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function normalizedTargets(): iterable
    {
        yield 'address' => ['193.0.6.139', '193.0.6.139'];
        yield 'leading zeros' => ['193.000.006.139', '193.0.6.139'];
        yield 'prefix' => ['194.167.0.0/16', '194.167.0.0/16'];
        yield 'prefix off its boundary' => ['194.167.137.5/16', '194.167.0.0/16'];
        yield 'prefix over 32' => ['1.2.3.4/33', null];
        yield 'byte over 255' => ['999.1.1.1', null];
        yield 'IPv6' => ['2001:67c:2e8::1', null];
    }

    #[DataProvider('normalizedTargets')]
    public function testNormalize(string $target, ?string $expected): void
    {
        self::assertSame($expected, Ipv4Service::fromFile(self::BOOTSTRAP)->normalize($target));
    }

    public function testRecoveredAddressesAreLeftOutByDefault(): void
    {
        self::assertSame(
            'https://rdap.arin.net/registry/',
            Ipv4Service::fromFile(self::BOOTSTRAP)->getRdapURL('137.59.0.1'),
        );
    }
}
