<?php

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;

class TestimonialPolicy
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
        Testimonial $testimonial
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
        Testimonial $testimonial
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // PUBLICATION
    // ============================================

    public function publish(
        User $user,
        Testimonial $testimonial
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // SUPPRESSION
    // ============================================

    public function delete(
        User $user,
        Testimonial $testimonial
    ): bool {

        // GESTPHAR_TRASH_POLICY_D02B
        return $this->administratorAllowed($user)
            && !$testimonial->trashed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // RESTAURATION
    // ============================================

    public function restore(
        User $user,
        Testimonial $testimonial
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
        Testimonial $testimonial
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
        Testimonial $testimonial
    ): bool {

        return false;
    }
}