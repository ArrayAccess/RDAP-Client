<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Services;

use DateTimeInterface;
use Wikimedia\IPUtils;

use function array_merge;
use function dirname;

class Ipv4Service extends AbstractIpService
{
    /**
     * @var bool $addedRecovered The RDAP services
     */
    private bool $addedRecovered = false;

    /**
     * @inheritDoc
     */
    public function __construct(
        string $version,
        string $description,
        DateTimeInterface|string $publication,
        array $services,
        bool $addRecoveredIpv4 = false,
    ) {
        parent::__construct($version, $description, $publication, $services);
        if (true === $addRecoveredIpv4) {
            $this->addRecoveredIpv4();
        }
    }

    /**
     * Add the IPv4 blocks recovered by the IANA to the services of their regional registry
     * @return $this
     */
    public function addRecoveredIpv4(): static
    {
        if ($this->addedRecovered) {
            return $this;
        }
        $this->addedRecovered = true;
        $recovered = require dirname(__DIR__, 2) . '/resources/recovered-ipv4.php';
        foreach (is_array($recovered) ? $recovered : [] as $target => $ips) {
            if (!is_string($target) || !self::isArrayOfStrings($ips)) {
                continue;
            }

            $offset = $this->getOffset($target);
            if ($offset === null || !isset($this->services[$offset])) {
                continue;
            }

            $this->services[$offset][0] = array_merge(array_values($ips), $this->services[$offset][0]);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    protected static function isIpVersion(string $target): bool
    {
        return IPUtils::isIPv4($target);
    }

    /**
     * @inheritDoc
     */
    public static function fromJson(string $json, string $source = 'JSON'): static
    {
        return new static(...self::decodeBootstrap($json, $source));
    }
}
