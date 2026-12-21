<?php

class RoleMiddleware
{
    public function __construct(private array $allowedRoles)
    {
    }

    public function before($params): void
    {
        if (!in_array(Flight::get('user')['role'], $this->allowedRoles, true)) {
            throw new ForbiddenException('You do not have permission to do this.');
        }
    }
}
