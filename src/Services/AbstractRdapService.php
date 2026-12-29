<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use ArrayAccess\RdapClient\Exceptions\FileNotFoundException;
use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\InvalidTargetException;
use ArrayAccess\RdapClient\Interfaces\RdapServiceInterface;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

use function array_merge;
use function array_unique;
use function array_unshift;
use function array_values;
use function file_get_contents;
use function is_array;
use function is_file;
use function is_readable;
use function is_string;
use function json_decode;
use function min;
use function rtrim;
use function sprintf;
use function str_starts_with;

/**
 * Base of the services built from an IANA bootstrap file
 *
 * @phpstan-consistent-constructor
 */
abstract class AbstractRdapService implements RdapServiceInterface
{
    /**
     * @var DateTimeInterface $publication The publication date
     */
    protected DateTimeInterface $publication;

    /**
     * @var string $version The version of the service
     */
    protected string $version;

    /**
     * @var string $description The description of the service
     */
    protected string $description;

    /**
     * @var list<array{list<string>, list<string>}> $services The services, each a list of targets and a list of RDAP URLs
     */
    protected array $services = [];

    /**
     * @var int<60, 604800> $cacheExpirations The cache expiration time
     */
    private static int $cacheExpirations = 3600;

    /**
     * The maximum expiration time default in 7 days
     */
    public const MAX_EXPIRES = 604800;

    /**
     * Constructor
     *
     * @param string $version
     * @param string $description
     * @param string|DateTimeInterface $publication
     * @param array<array-key, mixed> $services
     * @throws InvalidServiceDefinitionException if the publication date or a service is not valid
     */
    public function __construct(
        string $version,
        string $description,
        string|DateTimeInterface $publication,
        array $services,
    ) {
        $this->setVersion($version);
        $this->setDescription($description);
        if (is_string($publication)) {
            try {
                $publication = new DateTimeImmutable($publication);
            } catch (DateMalformedStringException $e) {
                throw new InvalidServiceDefinitionException(
                    sprintf('Publication date "%s" is not valid', $publication),
                    0,
                    $e,
                );
            }
        }

        $this->setPublication($publication);
        $this->setServices($services);
    }

    /**
     * @return int<60, 604800>
     */
    public static function cacheExpirations(): int
    {
        return self::$cacheExpirations;
    }

    /**
     * Set the number of seconds the bootstrap files stay in the cache, for every service and client
     *
     * It applies to the files cached from then on, so call it before the first request.
     *
     * @param int<60, 604800> $expires
     * @return void
     */
    public static function setCacheExpirations(int $expires): void
    {
        self::$cacheExpirations = max(min($expires, self::MAX_EXPIRES), 60);
    }

    /**
     * Set the services
     *
     * @param array<array-key, mixed> $services
     * @throws InvalidServiceDefinitionException if a service is not a pair of lists of strings, the second of URLs
     */
    public function setServices(array $services): void
    {
        $serviceArray = [];
        foreach ($services as $key => $service) {
            if (!is_array($service)
                || count($service) !== 2
                || !self::isArrayOfStrings($service[0] ?? null)
                || !self::isArrayOfStrings($service[1] ?? null)
            ) {
                throw new InvalidServiceDefinitionException(
                    sprintf(
                        'Service definition is invalid in offset %s',
                        $key,
                    ),
                );
            }

            foreach ($service[1] as $item) {
                if (!str_starts_with($item, 'http://')
                    && !str_starts_with($item, 'https://')
                ) {
                    throw new InvalidServiceDefinitionException(
                        sprintf(
                            'Service definition is invalid in offset %s',
                            $key,
                        ),
                    );
                }
            }
            $serviceArray[] = [array_values($service[0]), array_values($service[1])];
        }
        $this->services = $serviceArray;
    }

    /**
     * Tell whether the value is an array of strings
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true array<array-key, string> $value
     */
    protected static function isArrayOfStrings(mixed $value): bool
    {
        if (!is_array($value)) {
            return false;
        }

        return array_all($value, fn($item) => is_string($item));
    }

    /**
     * @inheritDoc
     */
    public function getServices(): array
    {
        return $this->services;
    }

    /**
     * Create targets
     *
     * @param string ...$target
     * @return list<string>
     */
    private function createTargets(string ...$target): array
    {
        $targets = [];
        foreach ($target as $item) {
            $targets[] = $this->normalizeSource($item);
        }

        return array_values(array_unique($targets));
    }


    /**
     * @inheritDoc
     */
    public function throwInvalidTarget(string $target): never
    {
        throw new InvalidTargetException(
            sprintf('Target %s is not valid', $target),
        );
    }

    /**
     * Normalize the source
     *
     * @param string $target
     * @return string
     * @throws InvalidServiceDefinitionException
     */
    abstract protected function normalizeSource(string $target): string;

    /**
     * Get the offset
     *
     * @param string $rdapURL
     * @return int|null
     */
    protected function getOffset(string $rdapURL): ?int
    {
        $offset = null;
        $trimmedRdap = rtrim($rdapURL, '/');
        foreach ($this->services as $key => $value) {
            foreach ($value[1] as $u) {
                if ($trimmedRdap === rtrim($u, '/')) {
                    $offset = $key;
                    break 2;
                }
            }
        }
        return $offset;
    }

    /**
     * @inheritDoc
     */
    public function prepend(string $rdapURL, string ...$target): void
    {
        $offset = $this->getOffset($rdapURL);
        $targets = $this->createTargets(...$target);
        if ($targets === []) {
            return;
        }
        if ($offset !== null && isset($this->services[$offset])) {
            $this->services[$offset][0] = array_values(array_unique(array_merge($targets, $this->services[$offset][0])));
            return;
        }
        array_unshift($this->services, [$targets, [$rdapURL]]);
    }

    /**
     * @inheritDoc
     */
    public function append(string $rdapURL, string ...$target): void
    {
        $offset = $this->getOffset($rdapURL);
        $targets = $this->createTargets(...$target);
        if ($targets === []) {
            return;
        }
        if ($offset !== null && isset($this->services[$offset])) {
            $this->services[$offset][0] = array_values(array_unique(array_merge($this->services[$offset][0], $targets)));
            return;
        }
        $this->services[] = [$targets, [$rdapURL]];
    }

    /**
     * @inheritDoc
     */
    public function remove(string $definition): void
    {
        $services = [];
        foreach ($this->services as $service) {
            if (!in_array($definition, $service[0], true)) {
                $services[] = $service;
                continue;
            }

            $targets = array_values(array_diff($service[0], [$definition]));
            if ($targets !== []) {
                $services[] = [$targets, $service[1]];
            }
        }

        $this->services = $services;
    }

    /**
     * @inheritDoc
     */
    public function setVersion(string $version): void
    {
        $this->version = $version;
    }

    /**
     * @inheritDoc
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * @inheritDoc
     */
    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @inheritDoc
     */
    public function setPublication(DateTimeInterface $publication): void
    {
        if (!$publication instanceof DateTimeImmutable) {
            $publication = DateTimeImmutable::createFromInterface($publication)
                ->setTimezone(new DateTimeZone('Z'));
        }
        $this->publication = $publication;
    }

    /**
     * @inheritDoc
     */
    public function getPublication(): DateTimeInterface
    {
        return $this->publication;
    }

    /**
     * Create a new instance from the content of an IANA bootstrap file
     *
     * @param string $json
     * @param string $source The URL or file the content came from, used in the exception message
     * @return static
     * @throws InvalidServiceDefinitionException if the content is not a valid bootstrap file
     */
    abstract public static function fromJson(string $json, string $source = 'JSON'): static;

    /**
     * Decode the content of an IANA bootstrap file into the arguments of the constructor
     *
     * @param string $json
     * @param string $source The URL or file the content came from, used in the exception message
     * @return array{string, string, string, array<array-key, mixed>}
     * @throws InvalidServiceDefinitionException if the content is not a valid bootstrap file
     */
    protected static function decodeBootstrap(string $json, string $source): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)
            || !is_string($data['version'] ?? null)
            || !is_string($data['description'] ?? null)
            || !is_string($data['publication'] ?? null)
            || !is_array($data['services'] ?? null)
        ) {
            throw new InvalidServiceDefinitionException(
                sprintf('Protocol service URL "%s" return invalid data', $source),
            );
        }
        return [
            $data['version'],
            $data['description'],
            $data['publication'],
            $data['services'],
        ];
    }

    /**
     * Create a new instance from a local IANA bootstrap file
     *
     * @param string $file
     * @return static
     * @throws FileNotFoundException if the file does not exist
     * @throws InvalidServiceDefinitionException if the file can not be read or is not a valid bootstrap file
     */
    public static function fromFile(string $file): static
    {
        if (!is_file($file)) {
            throw new FileNotFoundException($file);
        }

        $content = is_readable($file) ? file_get_contents($file) : false;
        if (!is_string($content)) {
            throw new InvalidServiceDefinitionException(
                sprintf('Could not read protocol service file "%s"', $file),
            );
        }

        return static::fromJson($content, $file);
    }
}
