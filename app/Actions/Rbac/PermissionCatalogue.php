<?php

namespace App\Actions\Rbac;

use Spatie\Permission\PermissionRegistrar;

/**
 * Reads the full permission catalogue from Spatie's permission cache.
 */
final class PermissionCatalogue
{
    public function __construct(
        private readonly PermissionRegistrar $registrar,
    ) {}

    /**
     * Every permission name; the common path is served from the cache and costs no query.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        return array_values(array_filter($this->registrar->getPermissions()->pluck('name')->all(), is_string(...)));
    }
}
