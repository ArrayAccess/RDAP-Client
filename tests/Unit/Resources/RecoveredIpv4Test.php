<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Resources;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function file_get_contents;
use function ip2long;
use function json_decode;
use function ksort;

#[CoversNothing]
final class RecoveredIpv4Test extends TestCase
{
    private const string BLOCKS = __DIR__ . '/../../../resources/recovered-ipv4.php';

    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/ipv4.json';

    /**
     * @return array<string, array<string>>
     */
    private static function blocks(): array
    {
        /** @var array<string, array<string>> */
        return require self::BLOCKS;
    }

    public function testEveryRegistryIsInTheBootstrapFile(): void
    {
        /** @var array{services: array<array{array<string>, array<string>}>} $bootstrap */
        $bootstrap = json_decode((string) file_get_contents(self::BOOTSTRAP), true);
        $urls = [];

        foreach ($bootstrap['services'] as [, $serviceUrls]) {
            foreach ($serviceUrls as $url) {
                $urls[] = $url;
            }
        }

        foreach (array_keys(self::blocks()) as $url) {
            self::assertContains($url, $urls);
        }
    }

    public function testBlocksAreAlignedAndDoNotOverlap(): void
    {
        $ranges = [];

        foreach (self::blocks() as $cidrs) {
            foreach ($cidrs as $cidr) {
                $slash = strpos($cidr, '/');
                self::assertIsInt($slash);
                $address = substr($cidr, 0, $slash);
                $prefix = substr($cidr, $slash + 1);
                $start = ip2long($address);
                $size = 2 ** (32 - (int) $prefix);

                self::assertNotFalse($start, "$cidr starts with an IPv4 address");
                self::assertSame(0, $start % $size, "$cidr is aligned on its prefix");
                self::assertArrayNotHasKey($start, $ranges, "$cidr appears once");

                $ranges[$start] = [$cidr, $start + $size - 1];
            }
        }

        ksort($ranges);
        $previous = null;

        foreach ($ranges as $start => [$cidr, $end]) {
            if ($previous !== null) {
                self::assertGreaterThan($previous[1], $start, "$cidr does not overlap $previous[0]");
            }

            $previous = [$cidr, $end];
        }
    }
}
