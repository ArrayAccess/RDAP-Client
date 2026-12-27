<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces;

interface RdapRequestInterface
{
    /**
     * Construct the RDAP request
     * @param string $target
     * @param RdapProtocolInterface $protocol
     */
    public function __construct(string $target, RdapProtocolInterface $protocol);

    /**
     * Get the protocol
     *
     * @return RdapProtocolInterface
     */
    public function getProtocol(): RdapProtocolInterface;

    /**
     * Get the target
     *
     * @return string
     */
    public function getTarget(): string;

    /**
     * Get RDAP Response
     *
     * @return RdapResponseInterface
     *
     * @throws \ArrayAccess\RdapClient\Exceptions\InvalidTargetException if the target is not valid for the protocol
     * @throws \ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException
     * @throws \ArrayAccess\RdapClient\Exceptions\RdapResponseException
     */
    public function getResponse(): RdapResponseInterface;

    /**
     * Close the RDAP request
     *
     * @param string $url
     * @return static
     */
    public function withRdapSearchURL(string $url): static;

    /**
     * Get the error code of the last failed attempt to get the response
     *
     * A failed attempt is not remembered: the next call to getResponse() sends the request again.
     *
     * @return int 0 if no error
     */
    public function getErrorCode(): int;

    /**
     * Get the error message of the last failed attempt to get the response
     *
     * @return string|null The error message
     */
    public function getErrorMessage(): ?string;

    /**
     * Get the RDAP search URL
     *
     * @return string|null The RDAP search URL
     */
    public function getRdapSearchURL(): ?string;
}
