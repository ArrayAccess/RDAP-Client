<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Util;

use ArrayAccess\RdapClient\Util\CIDR;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CIDR::class)]
final class CIDRTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?array{string, string}}>
     */
    public static function ip4Ranges(): iterable
    {
        yield '/16' => ['194.167.0.0/16', ['194.167.0.0', '194.167.255.255']];
        yield '/8' => ['10.0.0.0/8', ['10.0.0.0', '10.255.255.255']];
        yield '/0' => ['0.0.0.0/0', ['0.0.0.0', '255.255.255.255']];
        yield '/32' => ['1.2.3.4/32', ['1.2.3.4', '1.2.3.4']];
        yield 'prefix length over 32' => ['1.2.3.4/33', null];
        yield 'no prefix length' => ['1.2.3.4', null];
        yield 'not an address' => ['a/8', null];
    }

    /**
     * @param ?array{string, string} $expected
     */
    #[DataProvider('ip4Ranges')]
    public function testIp4CidrToRange(string $cidr, ?array $expected): void
    {
        self::assertSame($expected, CIDR::ip4CidrToRange($cidr));
        self::assertSame($expected, CIDR::cidrToRange($cidr));
    }

    /**
     * @return iterable<string, array{string, ?array{string, string}}>
     */
    public static function ip6Ranges(): iterable
    {
        yield '/48' => [
            '2001:62a:4::/48',
            ['2001:062a:0004:0000:0000:0000:0000:0000', '2001:062a:0004:ffff:ffff:ffff:ffff:ffff'],
        ];
        yield '/0' => [
            '::/0',
            ['0000:0000:0000:0000:0000:0000:0000:0000', 'ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff'],
        ];
        yield '/128' => [
            '2001:db8::1/128',
            ['2001:0db8:0000:0000:0000:0000:0000:0001', '2001:0db8:0000:0000:0000:0000:0000:0001'],
        ];
        yield 'prefix length over 128' => ['2001:db8::/129', null];
        yield 'not an address' => ['2001:zz::/32', null];
    }

    /**
     * @param ?array{string, string} $expected
     */
    #[DataProvider('ip6Ranges')]
    public function testIp6CidrToRange(string $cidr, ?array $expected): void
    {
        self::assertSame($expected, CIDR::ip6cidrToRange($cidr));
        self::assertSame($expected, CIDR::cidrToRange($cidr));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function ip4Addresses(): iterable
    {
        yield 'address' => ['1.2.3.4', '1.2.3.4'];
        yield 'surrounding spaces' => [' 1.2.3.4 ', '1.2.3.4'];
        yield 'byte over 255' => ['256.1.1.1', null];
        yield 'five bytes' => ['1.2.3.4.5', null];
        yield 'empty' => ['', null];
    }

    #[DataProvider('ip4Addresses')]
    public function testNormalizeIp4(string $ip, ?string $expected): void
    {
        self::assertSame($expected, CIDR::normalizeIp4($ip));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function ip6Addresses(): iterable
    {
        yield 'compressed' => ['2001:db8::1', '2001:0db8:0000:0000:0000:0000:0000:0001'];
        yield 'upper case' => ['2001:DB8::1', '2001:0db8:0000:0000:0000:0000:0000:0001'];
        yield 'loopback' => ['::1', '0000:0000:0000:0000:0000:0000:0000:0001'];
        yield 'IPv4-mapped' => ['::ffff:1.2.3.4', '0000:0000:0000:0000:0000:ffff:0102:0304'];
        yield 'IPv4' => ['1.2.3.4', null];
        yield 'not an address' => ['x::', null];
    }

    #[DataProvider('ip6Addresses')]
    public function testNormalizeIp6(string $ip, ?string $expected): void
    {
        self::assertSame($expected, CIDR::normalizeIp6($ip));
    }

    /**
     * @return iterable<string, array{string, ?string, ?string}>
     */
    public static function addresses(): iterable
    {
        yield 'IPv4' => ['1.2.3.4', '1.2.3.4', '1.2.3.4'];
        yield 'IPv6' => ['2001:0db8:0000::1', '2001:db8::1', '2001:0db8:0000:0000:0000:0000:0000:0001'];
        yield 'IPv6 unspecified' => ['::', '::', '0000:0000:0000:0000:0000:0000:0000:0000'];
        yield 'not an address' => ['abc', null, null];
    }

    #[DataProvider('addresses')]
    public function testFilterCompressesAndNormalizeExpands(string $ip, ?string $filtered, ?string $normalized): void
    {
        self::assertSame($filtered, CIDR::filter($ip));
        self::assertSame($normalized, CIDR::normalize($ip));
    }

    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function ranges(): iterable
    {
        yield 'IPv4 inside' => ['1.2.3.4', '1.2.3.0', '1.2.3.255', true];
        yield 'IPv4 after' => ['1.2.4.0', '1.2.3.0', '1.2.3.255', false];
        yield 'IPv4 lower bound' => ['1.2.3.0', '1.2.3.0', '1.2.3.255', true];
        yield 'IPv4 upper bound' => ['1.2.3.255', '1.2.3.0', '1.2.3.255', true];
        yield 'IPv6 inside' => ['2001:db8::1', '2001:db8::', '2001:db8::ffff', true];
        yield 'IPv4 against IPv6' => ['1.2.3.4', '2001:db8::', '2001:db8::ffff', false];
        yield 'not an address' => ['x', '1.2.3.0', '1.2.3.255', false];
    }

    #[DataProvider('ranges')]
    public function testInRange(string $ip, string $start, string $end, bool $expected): void
    {
        self::assertSame($expected, CIDR::inRange($ip, $start, $end));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function cidrRanges(): iterable
    {
        yield 'IPv4 inside' => ['194.167.137.1', '194.167.0.0/16', true];
        yield 'IPv4 outside' => ['194.168.0.0', '194.167.0.0/16', false];
        yield 'IPv6 inside' => ['2001:62a:4::1', '2001:62a::/32', true];
        yield 'IPv6 outside' => ['2001:62b::1', '2001:62a::/32', false];
        yield 'invalid range' => ['1.2.3.4', 'bad', false];
    }

    #[DataProvider('cidrRanges')]
    public function testInRangeCidr(string $ip, string $cidr, bool $expected): void
    {
        self::assertSame($expected, CIDR::inRangeCidr($ip, $cidr));
    }
}
