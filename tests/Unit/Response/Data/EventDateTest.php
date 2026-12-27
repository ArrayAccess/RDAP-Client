<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Response\Data;

use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractDateData;
use ArrayAccess\RdapClient\Response\Data\EventDate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractDateData::class)]
final class EventDateTest extends TestCase
{
    public function testDateIsKeptInUtc(): void
    {
        self::assertSame('2026-08-14T06:01:43.000Z', new EventDate('2026-08-14T08:01:43+02:00')->getStringData());
    }

    public function testInvalidDateFails(): void
    {
        $this->expectException(InvalidDataTypeException::class);
        $this->expectExceptionMessageIs('Date "not a date" is not valid');

        new EventDate('not a date');
    }
}
