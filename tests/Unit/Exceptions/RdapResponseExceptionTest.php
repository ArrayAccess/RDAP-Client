<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Exceptions;

use ArrayAccess\RdapClient\Exceptions\RdapResponseException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RdapResponseException::class)]
final class RdapResponseExceptionTest extends TestCase
{
    public function testErrorCodeGivenAsStringIsRead(): void
    {
        $exception = RdapResponseException::fromResponse(['errorCode' => '404', 'title' => 'Not found']);

        self::assertSame(404, $exception->getCode());
        self::assertSame('Not found', $exception->getMessage());
    }

    public function testMalformedErrorKeepsWhatCanBeRead(): void
    {
        $exception = RdapResponseException::fromResponse([
            'errorCode' => ['404'],
            'title' => 'Not found',
            'description' => ['No such domain.', ['nested'], 'Try again.'],
        ]);

        self::assertSame(0, $exception->getCode());
        self::assertSame('Not found - No such domain. Try again.', $exception->getMessage());
    }
}
