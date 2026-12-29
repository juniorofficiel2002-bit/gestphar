<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Review extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes,
        \App\Models\Concerns\ProtectsPermanentDeletion {

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDelete
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDeleteQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::forceDelete
            as private performProtectedForceDelete;

        \App\Models\Concerns\ProtectsPermanentDeletion::restore
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::restoreQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::restore
            as private performProtectedRestore;
    }

    // ============================================
    // STATUTS AUTORISES
    // ============================================

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [

        self::STATUS_PENDING,

        self::STATUS_APPROVED,

        self::STATUS_REJECTED,

    ];

    // ============================================
    // CHAMPS AUTORISES
    // ============================================

    protected $fillable = [

        'order_id',

        'user_id',

        'rating',

        'comment',

        'status',

    ];

    protected $attributes = [

        'status' => self::STATUS_PENDING,

    ];

    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // VALIDATION METIER
    // ============================================

    protected static function booted(): void
    {
        static::saving(function (Review $review): void {

            // ====================================
            // PROTECTION DE LA COMMANDE D'ORIGINE
            // ====================================

            if (
                $review->exists
                && $review->isDirty('order_id')
            ) {

                throw ValidationException::withMessages([

                    'order_id' => self::tr(

                        'La commande associée ne peut pas être modifiée.',

                        'The associated order cannot be changed.'

                    ),

                ]);
            }

            // ====================================
            // ADMISSIBILITE DE LA COMMANDE
            // ====================================

            if (
                !$review->exists
                || $review->isDirty('user_id')
            ) {

                $order = Order::query()

                    ->eligibleForReview()

                    ->find($review->order_id);

                if (!$order) {

                    throw ValidationException::withMessages([

                        'order_id' => self::tr(

                            'Cette commande ne permet pas de créer un avis.',

                            'This order is not eligible for a review.'

                        ),

                    ]);
                }

                // Le client est determine par la commande.
                // Une valeur transmise manuellement est ignoree.

                $review->user_id = $order->user_id;
            }

            // ====================================
            // VALIDATION DES ATTRIBUTS
            // ====================================

            Validator::make(

                $review->getAttributes(),

                [

                    'order_id' => [

                        'required',

                        'integer',

                        'exists:orders,id',

                    ],

                    'user_id' => [

                        'nullable',

                        'integer',

                        'exists:users,id',

                    ],

                    'rating' => [

                        'required',

                        'integer',

                        'between:1,5',

                    ],

                    'comment' => [

                        'nullable',

                        'string',

                    ],

                    'status' => [

                        'required',

                        Rule::in(self::STATUSES),

                    ],

                ]

            )->validate();

        });
    }

    // ============================================
    // OPTIONS DE STATUT FR / EN
    // ============================================

    public static function statusOptions(): array
    {
        return [

            self::STATUS_PENDING => self::tr(
                'En attente',
                'Pending'
            ),

            self::STATUS_APPROVED => self::tr(
                'Approuvé',
                'Approved'
            ),

            self::STATUS_REJECTED => self::tr(
                'Rejeté',
                'Rejected'
            ),

        ];
    }

    // ============================================
    // LIBELLE DU STATUT
    // ============================================

    public function getStatusLabel(): string
    {
        return self::statusOptions()[$this->status]
            ?? $this->status;
    }

    // ============================================
    // COULEUR DU STATUT
    // ============================================

    public function getStatusColor(): string
    {
        return match ($this->status) {

            self::STATUS_PENDING => 'warning',

            self::STATUS_APPROVED => 'success',

            self::STATUS_REJECTED => 'danger',

            default => 'gray',

        };
    }

    // ============================================
    // ETATS
    // ============================================

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    // ============================================
    // FILTRES ELOQUENT
    // ============================================

    public function scopePending(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopeApproved(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_APPROVED
        );
    }

    public function scopeRejected(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_REJECTED
        );
    }

    // ============================================
    // RELATION : COMMANDE
    // ============================================

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Order::class
        );
    }

    // ============================================
    // RELATION : CLIENT
    // ============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        );
    }


    // ============================================
    // BUILDER SECURISE DE LA CORBEILLE
    // ============================================

    public function newEloquentBuilder($query)
    {
        return new \App\Models\Builders\ProtectedTrashBuilder(
            $query
        );
    }

}
