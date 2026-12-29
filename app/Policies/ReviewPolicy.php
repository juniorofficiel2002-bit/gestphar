<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    private function administratorAllowed(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    // ============================================
    // CONSULTATION
    // ============================================

    public function viewAny(User $user): bool
    {
        return $this->administratorAllowed($user);
    }

    public function view(
        User $user,
        Review $review
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // CREATION
    // ============================================

    public function create(User $user): bool
    {
        return $this->administratorAllowed($user);
    }

    // ============================================
    // MODIFICATION
    // ============================================

    public function update(
        User $user,
        Review $review
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // MODERATION
    // ============================================

    public function moderate(
        User $user,
        Review $review
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // SUPPRESSION
    // ============================================

    public function delete(
        User $user,
        Review $review
    ): bool {

        // GESTPHAR_TRASH_POLICY_D02B
        return $this->administratorAllowed($user)
            && !$review->trashed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // RESTAURATION
    // Future corbeille generale
    // ============================================

    public function restore(
        User $user,
        Review $review
    ): bool {

        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // SUPPRESSION DEFINITIVE
    // ============================================

    public function forceDelete(
        User $user,
        Review $review
    ): bool {

        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // DUPLICATION
    // ============================================

    public function replicate(
        User $user,
        Review $review
    ): bool {

        return false;
    }
}