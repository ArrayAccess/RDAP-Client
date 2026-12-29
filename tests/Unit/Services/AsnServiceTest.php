<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Services\AbstractRdapService;
use ArrayAccess\RdapClient\Services\AsnService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AsnService::class)]
#[CoversClass(AbstractRdapService::class)]
final class AsnServiceTest extends TestCase
{
    public function testAddedNumberIsFound(): void
    {
        $service = $this->createService([[['1-5'], ['https://a.example/']]]);

        $service->append('https://b.example/', '7');
        $service->prepend('https://c.example/', '3');

        self::assertSame('https://b.example/', $service->getRdapURL('7'));
        self::assertSame('https://c.example/', $service->getRdapURL('3'));
        self::assertSame('https://a.example/', $service->getRdapURL('4'));
    }

    public function testHighestNumber(): void
    {
        $service = $this->createService([]);

        self::assertSame('4294967295', $service->normalize('4294967295'));
        self::assertNull($service->normalize('4294967296'));
    }

    /**
     * @param array<array-key, mixed> $services
     */
    #[DataProvider('provideInvalidFiles')]
    public function testInvalidFileIsRejected(array $services, string $publication = '2026-01-01T00:00:00Z'): void
    {
        $this->expectException(InvalidServiceDefinitionException::class);

        $this->createService($services, $publication);
    }

    /**
     * @return iterable<string, array{0: array<array-key, mixed>, 1?: string}>
     */
    public static function provideInvalidFiles(): iterable
    {
        yield 'service that is not an array' => [['service']];
        yield 'target that is an array' => [[[[['1-5']], ['https://a.example/']]]];
        yield 'URL that is not a string' => [[[['1-5'], [1]]]];
        yield 'publication date' => [[], 'not a date'];
    }

    /**
     * @param array<array-key, mixed> $services
     */
    private function createService(array $services, string $publication = '2026-01-01T00:00:00Z'): AsnService
    {
        return AsnService::fromJson(json_encode([
            'version' => '1.0',
            'description' => '',
            'publication' => $publication,
            'services' => $services,
        ], JSON_THROW_ON_ERROR));
    }
}
