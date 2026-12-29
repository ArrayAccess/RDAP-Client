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
     * @var string[] $allowedKeys
     */
    protected array $allowedKeys = [
        'delegationSigned',
        'ZoneSigned'
    ];

    /**
     * Constructor
     * @param RdapResponseDataNamedInterface ...$signed
     */
    public function __construct(
        RdapResponseDataNamedInterface ...$signed
    ) {
        $this->values = [];
        foreach ($signed as $sign) {
            $this->values[$sign->getName()] = $sign;
        }
    }
}
