<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\AsnService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AsnService::class)]
final class AsnServiceTest extends TestCase
{
    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/asn.json';

    /**
     * @return iterable<string, array{int|string, ?string}>
     */
    public static function targets(): iterable
    {
        yield 'number' => ['3333', 'https://rdap.db.ripe.net/'];
        yield 'integer' => [3333, 'https://rdap.db.ripe.net/'];
        yield 'AS prefix' => ['AS3333', 'https://rdap.db.ripe.net/'];
        yield 'lower-case prefix' => ['as3333', 'https://rdap.db.ripe.net/'];
        yield 'ASN prefix' => ['asn15169', 'https://rdap.arin.net/registry/'];
        yield 'single number entry' => ['2043', 'https://rdap.db.ripe.net/'];
        yield 'start of a range' => ['4608', 'https://rdap.apnic.net/'];
        yield 'first number' => ['1', 'https://rdap.arin.net/registry/'];
        yield 'zero' => ['0', null];
        yield 'over 32 bits' => ['4294967296', null];
        yield 'dash' => ['AS-3333', null];
        yield 'empty' => ['', null];
    }

    #[DataProvider('targets')]
    public function testGetRdapUrl(int|string $target, ?string $expected): void
    {
        self::assertSame($expected, AsnService::fromFile(self::BOOTSTRAP)->getRdapURL($target));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function normalizedTargets(): iterable
    {
        yield 'prefixed number' => ['AS3333', '3333'];
        yield 'largest 32-bit number' => ['4294967295', '4294967295'];
        yield 'over 32 bits' => ['4294967296', null];
        yield 'zero' => ['0', null];
    }

    #[DataProvider('normalizedTargets')]
    public function testNormalize(string $target, ?string $expected): void
    {
        self::assertSame($expected, AsnService::fromFile(self::BOOTSTRAP)->normalize($target));
    }

    public function testPrependedNumberIsFound(): void
    {
        $service = AsnService::fromFile(self::BOOTSTRAP);
        $service->prepend('https://rdap.example/', '4294967000');

        self::assertSame(['4294967000'], $service->getServices()[0][0] ?? null);
        self::assertSame('https://rdap.example/', $service->getRdapURL('4294967000'));
    }
}
