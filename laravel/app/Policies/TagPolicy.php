<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

/**
 * مجوزهای تنظیمات برچسب‌ها؛ فقط مدیر آژانس.
 */
class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function restore(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function forceDelete(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function toggle(User $user, Tag $tag): bool
    {
        return $this->manages($user, $tag);
    }

    public function reorder(User $user): bool
    {
        return $user->isManager();
    }

    private function manages(User $user, Tag $tag): bool
    {
        return $user->isManager()
            && (int) $tag->agency_id === (int) $user->agency_id;
    }
}
