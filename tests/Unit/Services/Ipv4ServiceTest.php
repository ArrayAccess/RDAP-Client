<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\Ipv4Service;
use ArrayAccess\RdapClient\Services\RecoveredIPv4;
use ArrayAccess\RdapClient\Util\CIDR;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Ipv4Service::class)]
#[UsesClass(CIDR::class)]
final class Ipv4ServiceTest extends TestCase
{
    #[DataProvider('provideTargets')]
    public function testMostSpecificEntryIsUsed(string $target, ?string $url): void
    {
        $service = Ipv4Service::fromJson(
            (string) file_get_contents(__DIR__ . '/../../Fixtures/iana/ipv4.json')
        )->addRecoveredIpv4();

        self::assertSame($url, $service->getRdapURL($target));
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideTargets(): iterable
    {
        yield 'block of the bootstrap file' => ['193.0.6.139', 'https://rdap.db.ripe.net/'];
        yield 'network' => ['193.0.0.0/21', 'https://rdap.db.ripe.net/'];
        yield 'start of a recovered block' => ['45.192.0.1', 'https://rdap.afrinic.net/rdap/'];
        yield 'end of a recovered block' => ['45.207.255.255', 'https://rdap.afrinic.net/rdap/'];
        yield 'private address' => ['10.0.0.1', null];
    }

    public function testRecoveredBlocksAreAlignedAndDoNotOverlap(): void
    {
        $ranges = [];
        foreach (array_merge(...array_values(RecoveredIPv4::RECOVERED_IPS)) as $block) {
            $range = CIDR::ip4CidrToRange($block);
            self::assertNotNull($range);
            self::assertSame(explode('/', $block)[0], $range[0], $block);
            $ranges[(int) ip2long($range[0])] = (int) ip2long($range[1]);
        }

        ksort($ranges);
        $previous = 0;
        foreach ($ranges as $first => $last) {
            self::assertGreaterThan($previous, $first);
            $previous = $last;
        }
    }
}
