<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TrashAuthorizationService
{
    // ============================================
    // TRADUCTIONS
    // ============================================

    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    public function canAccess(?User $user): bool
    {
        return config('trash.enabled', false) === true

            && $user instanceof User

            && $user->exists

            && User::query()
                ->whereKey($user->getKey())
                ->where('is_admin', true)
                ->exists();
    }

    public function authorizeAccess(?User $user): void
    {
        if (!$this->canAccess($user)) {

            throw new AuthorizationException(

                $this->tr(
                    'Accès à la corbeille non autorisé.',
                    'Access to trash is not authorized.'
                )

            );
        }
    }

    // ============================================
    // AUTORISATION DE RESTAURATION
    // ============================================

    public function authorizeRestore(
        User $user,
        bool $bulk = false
    ): void {

        $this->authorizeAccess($user);

        if (!config('trash.restore.enabled', false)) {

            throw new AuthorizationException(

                $this->tr(
                    'La restauration est désactivée.',
                    'Restoration is disabled.'
                )

            );
        }

        if (
            $bulk

            && !config(
                'trash.restore.bulk_enabled',
                false
            )
        ) {

            throw new AuthorizationException(

                $this->tr(
                    'La restauration groupée est désactivée.',
                    'Bulk restoration is disabled.'
                )

            );
        }
    }

    // ============================================
    // AUTORISATION DE SUPPRESSION DEFINITIVE
    // ============================================

    public function authorizeForceDelete(
        User $user,
        bool $bulk = false
    ): void {

        $this->authorizeAccess($user);

        if (!config('trash.force_delete.enabled', false)) {

            throw new AuthorizationException(

                $this->tr(
                    'La suppression définitive est désactivée.',
                    'Permanent deletion is disabled.'
                )

            );
        }

        if (
            $bulk

            && !config(
                'trash.force_delete.bulk_enabled',
                false
            )
        ) {

            throw new AuthorizationException(

                $this->tr(
                    'La suppression groupée est désactivée.',
                    'Bulk deletion is disabled.'
                )

            );
        }
    }

    // ============================================
    // MOT DE CONFIRMATION
    // ============================================

    public function authorizeForceDeleteRecord(
        User $user,
        \Illuminate\Database\Eloquent\Model $record
    ): void {

        $this->authorizeForceDelete($user);

        $authenticated = \Illuminate\Support\Facades\Auth::user();

        if (
            !$authenticated instanceof User
            || (string) $authenticated->getKey()
                !== (string) $user->getKey()
        ) {
            throw new AuthorizationException(
                'GESTPHAR_TRASH_AUTHENTICATED_USER_MISMATCH'
            );
        }

        $allowed = [
            \App\Models\Review::class => 'reviews',
            \App\Models\Testimonial::class => 'testimonials',
            \App\Models\Media::class => 'media',
        ];

        $class = get_class($record);

        if (!isset($allowed[$class])) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_RESOURCE_NOT_ALLOWED'
            );
        }

        $resource = $allowed[$class];

        if (
            config("trash.resources.{$resource}.enabled")
                !== true

            || config("trash.resources.{$resource}.model")
                !== $class
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_RESOURCE_DISABLED'
            );
        }

        if (
            !$record->exists

            || !$record->trashed()
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_ACTIVE_RECORD_PROTECTED'
            );
        }

        if (
            $record->getConnection()->transactionLevel() < 1
        ) {

            throw new AuthorizationException(
                'GESTPHAR_TRASH_TRANSACTION_REQUIRED'
            );
        }
    }

    public function confirmationWord(): string
    {
        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        return (string) config(

            "trash.force_delete.confirmation_words.{$locale}",

            $locale === 'en'
                ? 'DELETE'
                : 'SUPPRIMER'

        );
    }

    // ============================================
    // CLE DE LIMITATION DES TENTATIVES
    // ============================================

    // GESTPHAR_RATE_LIMIT_F02_F03

    private function rateLimitKey(User $user): string
    {
        return 'gestphar:trash:password:'
            . $user->getKey();
    }

    private function blockKey(User $user): string
    {
        return $this->rateLimitKey($user)
            . ':blocked';
    }

    public function maximumAttempts(): int
    {
        return max(
            1,
            min(
                5,
                (int) config(
                    'trash.force_delete.maximum_password_attempts',
                    5
                )
            )
        );
    }

    public function lockoutSeconds(): int
    {
        return max(
            300,
            (int) config(
                'trash.force_delete.password_attempt_decay_seconds',
                300
            )
        );
    }

    public function passwordLockoutStatus(User $user): array
    {
        $this->authorizeAccess($user);

        $key = $this->rateLimitKey($user);

        $blockKey = $this->blockKey($user);

        $explicitBlock = RateLimiter::tooManyAttempts(
            $blockKey,
            1
        );

        $attemptBlock = RateLimiter::tooManyAttempts(
            $key,
            $this->maximumAttempts()
        );

        $blocked = $explicitBlock || $attemptBlock;

        $retryAfter = max(
            $explicitBlock
                ? RateLimiter::availableIn($blockKey)
                : 0,

            $attemptBlock
                ? RateLimiter::availableIn($key)
                : 0
        );

        return [
            'blocked' => $blocked,

            'remaining_attempts' => $blocked
                ? 0
                : max(
                    0,
                    $this->maximumAttempts()
                        - RateLimiter::attempts($key)
                ),

            'retry_after' => $retryAfter,
        ];
    }

    private function assertPasswordNotBlocked(
        User $user
    ): void {

        $status = $this->passwordLockoutStatus($user);

        if ($status['blocked']) {

            $seconds = max(
                1,
                (int) $status['retry_after']
            );

            throw ValidationException::withMessages([
                'password' => $this->tr(
                    "Trop de tentatives. Réessayez dans {$seconds} secondes.",
                    "Too many attempts. Try again in {$seconds} seconds."
                ),
            ]);
        }
    }

    // ============================================
    // VERIFICATION DU MOT DE PASSE
    // ============================================

    private function verifyPassword(
        User $user,
        #[\SensitiveParameter]
        string $password
    ): void {

        $this->authorizeAccess($user);

        \App\Services\TrashLockService::assertActiveDeadline();

        $this->assertPasswordNotBlocked($user);

        $key = $this->rateLimitKey($user);

        $currentUser = User::query()
            ->whereKey($user->getKey())
            ->where('is_admin', true)
            ->first();

        if (!$currentUser instanceof User) {

            throw new AuthorizationException(
                $this->tr(
                    'Compte administrateur non autorisé.',
                    'Administrator account not authorized.'
                )
            );
        }

        $this->authorizeAccess($currentUser);

        $valid = $password !== ''
            && strlen($password) <= 4096
            && Hash::check(
                $password,
                $currentUser->getAuthPassword()
            );

        \App\Services\TrashLockService::assertActiveDeadline();

        if (!$valid) {

            $attempts = RateLimiter::hit(
                $key,
                $this->lockoutSeconds()
            );

            if ($attempts >= $this->maximumAttempts()) {

                RateLimiter::hit(
                    $this->blockKey($user),
                    $this->lockoutSeconds()
                );

                $this->assertPasswordNotBlocked($user);

                throw ValidationException::withMessages([
                    'password' => $this->tr(
                        'Confirmation temporairement bloquée.',
                        'Confirmation temporarily blocked.'
                    ),
                ]);
            }

            $remaining = max(
                0,
                $this->maximumAttempts() - $attempts
            );

            throw ValidationException::withMessages([
                'password' => $this->tr(
                    "Mot de passe incorrect. Il vous reste {$remaining} tentative(s).",
                    "Incorrect password. {$remaining} attempt(s) remaining."
                ),
            ]);
        }

        RateLimiter::clear($key);

        RateLimiter::clear(
            $this->blockKey($user)
        );
    }

    // ============================================
    // CONFIRMATION RENFORCEE
    // ============================================

    public function verifyForceDeleteConfirmation(
        User $user,
        #[\SensitiveParameter]
        string $password,
        string $confirmation,
        bool $bulk = false
    ): void {

        // GESTPHAR_PASSWORD_CONFIRMATION_LOCK_J05

        // Verification initiale des autorisations.

        $this->authorizeForceDelete(
            $user,
            $bulk
        );

        $userId = filter_var(
            $user->getKey(),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if (
            !$user->exists
            || $userId === false
        ) {

            throw new \Illuminate\Auth\Access\AuthorizationException(
                'GESTPHAR_TRASH_INVALID_CONFIRMATION_USER'
            );
        }

        // Toutes les confirmations du meme
        // administrateur utilisent le meme verrou.

        app(TrashLockService::class)
            ->withPasswordConfirmation(
                $userId,
                function () use (
                    $user,
                    $password,
                    $confirmation,
                    $bulk
                ): void {

                    // Recharger les informations
                    // administratives actuelles.

                    $currentUser = $user->fresh();

                    if (
                        !$currentUser instanceof User

                        || (string) $currentUser->getKey()
                            !== (string) $user->getKey()
                    ) {

                        throw new \Illuminate\Auth\Access\AuthorizationException(
                            'GESTPHAR_TRASH_CONFIRMATION_USER_UNAVAILABLE'
                        );
                    }

                    // Revalidation des autorisations
                    // apres acquisition du verrou.

                    $this->authorizeForceDelete(
                        $currentUser,
                        $bulk
                    );

                    // La verification du compteur,
                    // du mot de passe et de la confirmation
                    // reste dans la methode originale.

                    $this->verifyForceDeleteConfirmationUnlocked(
                        $currentUser,
                        $password,
                        $confirmation,
                        $bulk
                    );
                }
            );
    }

    private function verifyForceDeleteConfirmationUnlocked(
        User $user,
        #[\SensitiveParameter]
        string $password,
        string $confirmation,
        bool $bulk = false
    ): void {

        $this->authorizeForceDelete(
            $user,
            $bulk
        );

        \App\Services\TrashLockService::assertActiveDeadline();

        $this->assertPasswordNotBlocked($user);

        if (!hash_equals(
            $this->confirmationWord(),
            $confirmation
        )) {

            throw ValidationException::withMessages([
                'confirmation' => $this->tr(
                    'Le mot de confirmation est incorrect.',
                    'The confirmation word is incorrect.'
                ),
            ]);
        }

        $this->verifyPassword(
            $user,
            $password
        );
    }
}