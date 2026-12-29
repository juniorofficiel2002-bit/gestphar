<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    // ============================================
    // VERIFICATION ADMINISTRATIVE
    // ============================================

    private function administratorAllowed(
        User $user
    ): bool {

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
        Media $media
    ): bool {

        return $this->administratorAllowed($user)

            && !$media->trashed();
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
        Media $media
    ): bool {

        return $this->administratorAllowed($user)

            && !$media->trashed();
    }

    // ============================================
    // MISE A LA CORBEILLE
    // ============================================

    public function delete(
        User $user,
        Media $media
    ): bool {

        return $this->administratorAllowed($user)

            && !$media->trashed();
    }

    // ============================================
    // SUPPRESSION GROUPEE INTERDITE
    // ============================================

    public function deleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // RESTAURATION
    // ============================================
    //
    // Reservee a la future corbeille generale.
    // ============================================

    public function restore(
        User $user,
        Media $media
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
    //
    // Interdite depuis la rubrique Medias.
    // ============================================

    public function forceDelete(
        User $user,
        Media $media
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
        Media $media
    ): bool {

        return false;
    }

    // ============================================
    // REORGANISATION
    // ============================================

    public function reorder(User $user): bool
    {
        return false;
    }
}