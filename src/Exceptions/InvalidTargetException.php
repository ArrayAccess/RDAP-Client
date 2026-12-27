<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

/**
 * Thrown when a target is not valid for the protocol it is looked up with
 *
 * It extends InvalidServiceDefinitionException, which 1.x threw for an invalid target.
 */
class InvalidTargetException extends InvalidServiceDefinitionException {}
