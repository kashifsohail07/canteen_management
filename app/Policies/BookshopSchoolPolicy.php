<?php

namespace App\Policies;

use App\Models\BookshopSchool;
use App\Models\User;

class BookshopSchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, BookshopSchool $bookshopSchool): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
