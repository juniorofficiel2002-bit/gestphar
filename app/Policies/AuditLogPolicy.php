<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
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
    // ACCES A LA LISTE DES JOURNAUX
    // ============================================

    public function viewAny(User $user): bool
    {
        return $this->administratorAllowed($user);
    }

    // ============================================
    // CONSULTATION D'UN JOURNAL
    // ============================================

    public function view(
        User $user,
        AuditLog $auditLog
    ): bool {

        return $this->administratorAllowed($user);
    }

    // ============================================
    // CREATION MANUELLE INTERDITE
    // ============================================

    public function create(User $user): bool
    {
        return false;
    }

    // ============================================
    // MODIFICATION INTERDITE
    // ============================================

    public function update(
        User $user,
        AuditLog $auditLog
    ): bool {

        return false;
    }

    // ============================================
    // SUPPRESSION MANUELLE INTERDITE
    // ============================================

    public function delete(
        User $user,
        AuditLog $auditLog
    ): bool {

        return false;
    }

    // ============================================
    // SUPPRESSION GROUPEE INTERDITE
    // ============================================

    public function deleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // RESTAURATION INTERDITE
    // ============================================

    public function restore(
        User $user,
        AuditLog $auditLog
    ): bool {

        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // SUPPRESSION DEFINITIVE INTERDITE
    // ============================================

    public function forceDelete(
        User $user,
        AuditLog $auditLog
    ): bool {

        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    // ============================================
    // DUPLICATION INTERDITE
    // ============================================

    public function replicate(
        User $user,
        AuditLog $auditLog
    ): bool {

        return false;
    }

    // ============================================
    // REORGANISATION INTERDITE
    // ============================================

    public function reorder(User $user): bool
    {
        return false;
    }
}