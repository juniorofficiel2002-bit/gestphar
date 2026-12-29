<?php
namespace App\Policies;
use App\Models\User;
use App\Models\Release;
class ReleasePolicy {
 public function viewAny(User $u): bool { return (bool)$u->is_admin; }
 public function view(User $u, Release $r): bool { return (bool)$u->is_admin && !$r->trashed(); }
 public function create(User $u): bool { return (bool)$u->is_admin; }
 public function update(User $u, Release $r): bool { return (bool)$u->is_admin && !$r->trashed(); }
 public function delete(User $u, Release $r): bool { return (bool)$u->is_admin && !$r->trashed() && !$r->is_published; }
 public function restore(User $u, Release $r): bool { return (bool)$u->is_admin && $r->trashed(); }
 public function forceDelete(User $u, Release $r): bool { return false; }
 public function deleteAny(User $u): bool { return false; }
}
