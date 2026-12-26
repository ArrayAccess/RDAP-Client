<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Double;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * PSR-3 logger keeping its records in memory
 */
final class ArrayLogger extends AbstractLogger
{
    /**
     * @var array<array{level: mixed, message: string, context: array<mixed>}>
     */
    private array $records = [];

    /**
     * @param mixed $level
     * @param string|Stringable $message
     * @param array<mixed> $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
    }

    /**
     * Get the records logged so far
     *
     * @return array<array{level: mixed, message: string, context: array<mixed>}>
     */
    public function getRecords(): array
    {
        return $this->records;
    }
}
