<?php

namespace App;

/**
 * The access level of a user, stored in users.role.
 */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';
}
