<?php

namespace App\Policies;

use App\Models\BookshopItem;
use App\Models\User;

class BookshopItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, BookshopItem $bookshopItem): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, BookshopItem $bookshopItem): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, BookshopItem $bookshopItem): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
