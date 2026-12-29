<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractObjectiveClassNameDataDefinition;
use ArrayAccess\RdapClient\Response\Data\Handle;
use ArrayAccess\RdapClient\Response\Data\Roles;
use ArrayAccess\RdapClient\Response\Data\VcardArray;
use ArrayAccess\RdapClient\Response\ObjectClass;

use function in_array;
use function is_array;
use function strtolower;

class EntityDefinitionObjectClassName extends AbstractObjectiveClassNameDataDefinition
{
    /**
     * @inheritDoc
     */
    protected function getExpectedObjectClass(): ObjectClass
    {
        return ObjectClass::Entity;
    }

    /**
     * Get the handle
     *
     * @return Handle|null
     */
    public function getHandle(): ?Handle
    {
        return $this->find('handle', Handle::class);
    }

    /**
     * Get the roles the entity has for the object that lists it
     *
     * @return Roles|null
     */
    public function getRoles(): ?Roles
    {
        return $this->find('roles', Roles::class);
    }

    /**
     * Tell whether the entity has a role, such as `registrant` or `abuse`
     *
     * @param string $role
     * @return bool
     */
    public function hasRole(string $role): bool
    {
        $roles = $this->getRoles()?->getPlainData();

        return is_array($roles) && in_array($role, $roles, true);
    }

    /**
     * Get the vCard
     *
     * @return VcardArray|null
     */
    public function getVcardArray(): ?VcardArray
    {
        return $this->find('vcardArray', VcardArray::class);
    }

    /**
     * Get the name of the organization the entity stands for
     *
     * It is the formatted name of a vCard whose kind is `org`, or the organization of a vCard that
     * does not tell its kind, as registrars send. The organization of any other kind is left out: the
     * RIPE NCC gives there the handle of the organization that manages a maintainer.
     *
     * @return string|null
     */
    public function getOrganizationName(): ?string
    {
        $vCard = $this->getVcardArray();
        if ($vCard === null) {
            return null;
        }

        $kind = $vCard->getText('kind');
        if ($kind === null) {
            return $vCard->getText('org');
        }

        return strtolower($kind) === 'org' ? $vCard->getText('fn') : null;
    }
}
