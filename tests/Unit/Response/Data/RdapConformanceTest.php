<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Response\Data;

use ArrayAccess\RdapClient\Response\Data\RdapConformance;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RdapConformance::class)]
final class RdapConformanceTest extends TestCase
{
    public function testHintIsFound(): void
    {
        $conformance = new RdapConformance('rdap_level_0', 'icann_rdap_response_profile_1');

        self::assertTrue($conformance->containHint('rdap_level_0'));
        self::assertFalse($conformance->containHint('rdap_level'));
        self::assertFalse($conformance->containHint('redacted'));
    }

    public function testHintPrefixIsFound(): void
    {
        $conformance = new RdapConformance('rdap_level_0', 'icann_rdap_response_profile_1');

        self::assertTrue($conformance->containPrefixHint('icann_rdap'));
        self::assertFalse($conformance->containPrefixHint('redacted'));
    }

    public function testMemberOfAnExtensionIsAnnounced(): void
    {
        $conformance = new RdapConformance('rdap_level_0', 'cidr0', 'redacted');

        self::assertTrue($conformance->announces('cidr0_cidrs'));
        self::assertTrue($conformance->announces('redacted'));
        self::assertFalse($conformance->announces('cidr'));
        self::assertFalse($conformance->announces('cidr0cidrs'));
        self::assertFalse($conformance->announces('unknown'));
    }
}
