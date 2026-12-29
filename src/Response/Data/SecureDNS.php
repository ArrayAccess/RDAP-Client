<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataNamedInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArray;

class SecureDNS extends AbstractRdapResponseDataRecursiveArray
{
    /**
     * @var string $name
     */
    protected string $name = 'secureDNS';

    /**
     * @var array<string>|null $allowedKeys
     */
    protected ?array $allowedKeys = [
        'zoneSigned',
        'delegationSigned',
        'maxSigLife',
        'dsData',
        'keyData',
    ];

    /**
     * Constructor
     *
     * @param RdapResponseDataNamedInterface ...$data
     */
    public function __construct(
        RdapResponseDataNamedInterface ...$data,
    ) {
        $this->values = [];
        foreach ($data as $item) {
            $this->values[$item->getName()] = $item;
        }
    }
}
