<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Exceptions;

use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Exceptions\RdapResponseException;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(RdapRemoteRequestException::class)]
#[CoversClass(RdapResponseException::class)]
final class RdapRemoteRequestExceptionTest extends TestCase
{
    private const int PAST = 1445412480; // Wed, 21 Oct 2015 07:28:00 GMT

    /**
     * @return iterable<string, array{string}>
     */
    public static function pastHttpDates(): iterable
    {
        yield 'IMF-fixdate' => ['Wed, 21 Oct 2015 07:28:00 GMT'];
        yield 'RFC 850' => ['Wednesday, 21-Oct-15 07:28:00 GMT'];
        yield 'asctime' => ['Wed Oct 21 07:28:00 2015'];
    }

    #[DataProvider('pastHttpDates')]
    public function testRetryAfterReadsAnHttpDate(string $header): void
    {
        $exception = self::exception(['Retry-After' => $header]);

        self::assertSame(self::PAST, $exception->getRetryAt()?->getTimestamp());
        self::assertSame(0, $exception->getRetryAfter());
    }

    public function testRetryAfterReadsAnAsctimeDateWithASingleDigitDay(): void
    {
        $exception = self::exception(['Retry-After' => 'Thu Oct  1 07:28:00 2015']);

        self::assertSame('2015-10-01T07:28:00+00:00', $exception->getRetryAt()?->format(DATE_ATOM));
    }

    public function testRetryAfterCountsTheSecondsLeftBeforeAFutureDate(): void
    {
        $exception = self::exception(['Retry-After' => gmdate('D, d M Y H:i:s \G\M\T', time() + 3600)]);

        self::assertGreaterThanOrEqual(3599, $exception->getRetryAfter());
        self::assertLessThanOrEqual(3600, $exception->getRetryAfter());
    }

    public function testRetryAfterReadsANumberOfSeconds(): void
    {
        $before = time();
        $exception = self::exception(['Retry-After' => '120']);

        self::assertGreaterThanOrEqual($before + 120, $exception->getRetryAt()?->getTimestamp());
        self::assertLessThanOrEqual(time() + 120, $exception->getRetryAt()?->getTimestamp());
        self::assertGreaterThanOrEqual(119, $exception->getRetryAfter());
        self::assertLessThanOrEqual(120, $exception->getRetryAfter());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function invalidRetryAfterHeaders(): iterable
    {
        yield 'no header' => [[]];
        yield 'empty' => [['Retry-After' => '']];
        yield 'negative' => [['Retry-After' => '-5']];
        yield 'words' => [['Retry-After' => 'soon']];
        yield 'day out of range' => [['Retry-After' => 'Wed, 32 Oct 2015 07:28:00 GMT']];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('invalidRetryAfterHeaders')]
    public function testInvalidRetryAfterIsIgnored(array $headers): void
    {
        $exception = self::exception($headers);

        self::assertNull($exception->getRetryAt());
        self::assertNull($exception->getRetryAfter());
    }

    public function testExceptionWithoutResponseHasNoStatus(): void
    {
        $exception = new RdapRemoteRequestException('Could not resolve host');

        self::assertSame(0, $exception->getStatusCode());
        self::assertNull($exception->getHttpResponse());
        self::assertNull($exception->getRetryAfter());
    }

    public function testRdapErrorResponseKeepsItsHttpResponse(): void
    {
        $httpResponse = new Response(429, ['Retry-After' => '30']);

        $exception = RdapResponseException::fromResponse(['errorCode' => 429, 'title' => 'Too Many Requests'], $httpResponse);

        self::assertSame(429, $exception->getCode());
        self::assertSame('Too Many Requests', $exception->getMessage());
        self::assertSame($httpResponse, $exception->getHttpResponse());
        self::assertSame(429, $exception->getStatusCode());
        self::assertNotNull($exception->getRetryAt());
    }

    /**
     * @param array<string, string> $headers
     */
    private static function exception(array $headers): RdapRemoteRequestException
    {
        return new RdapRemoteRequestException('Error', 503, null, new Response(503, $headers));
    }
}
