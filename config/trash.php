<?php

declare(strict_types=1);

use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;

return [

    // ============================================
    // VERROUILLAGE DES OPERATIONS
    // ============================================

    'locks' => [

        'lease_seconds' => 300,

        'minimum_remaining_seconds' => 60,

        'maximum_items' => 100,

    ],


    // ============================================
    // ACTIVATION DE LA CORBEILLE
    // ============================================

    'enabled' => env('TRASH_ENABLED', true),

    // ============================================
    // CONSERVATION
    // ============================================

    'retention' => [

        'days' => 90,

        'minimum_days' => 7,

        'maximum_days' => 365,

        'warning_days' => 7,

        'automatic_cleanup' => env(
            'TRASH_AUTO_CLEANUP',
            false
        ),

        'cleanup_time' => '03:00',

        'batch_size' => 100,

    ],

    // ============================================
    // RESSOURCES AUTORISEES
    // ============================================

    'resources' => [

        'reviews' => [

            'enabled' => true,

            'model' => Review::class,

            'label' => [
                'fr' => 'Avis clients',
                'en' => 'Customer reviews',
            ],

            'singular_label' => [
                'fr' => 'Avis client',
                'en' => 'Customer review',
            ],

            'icon' => 'heroicon-o-star',

            'color' => 'warning',

            'storage_fields' => [],

        ],

        'testimonials' => [

            'enabled' => true,

            'model' => Testimonial::class,

            'label' => [
                'fr' => 'Témoignages',
                'en' => 'Testimonials',
            ],

            'singular_label' => [
                'fr' => 'Témoignage',
                'en' => 'Testimonial',
            ],

            'icon' => 'heroicon-o-chat-bubble-left-right',

            'color' => 'info',

            'storage_fields' => [

                'photo_path' => [
                    'disk' => 'public',
                ],

            ],

        ],

        'media' => [

            'enabled' => true,

            'model' => Media::class,

            'label' => [
                'fr' => 'Médias',
                'en' => 'Media',
            ],

            'singular_label' => [
                'fr' => 'Média',
                'en' => 'Media item',
            ],

            'icon' => 'heroicon-o-photo',

            'color' => 'success',

            'storage_fields' => [

                'file_path' => [
                    'disk' => 'public',
                ],

            ],

        ],

    ],

    // ============================================
    // RESTAURATION
    // ============================================

    'restore' => [

        'enabled' => true,

        'bulk_enabled' => true,

        'require_confirmation' => true,

        'maximum_bulk_items' => 100,

    ],

    // ============================================
    // SUPPRESSION DEFINITIVE
    // ============================================

    'force_delete' => [

        'enabled' => false,

        'bulk_enabled' => true,

        'require_password' => true,

        'require_confirmation_word' => true,

        'confirmation_words' => [

            'fr' => 'SUPPRIMER',

            'en' => 'DELETE',

        ],

        'maximum_bulk_items' => 50,

        'maximum_password_attempts' => 5,

        'password_attempt_decay_seconds' => 300,

    ],

    // ============================================
    // PROTECTION CLOUDFLARE R2
    // ============================================

    'storage' => [

        'allow_manual_file_deletion' => false,

        'keep_files_by_default' => true,

        'keep_files_on_restore' => true,

        'keep_files_on_soft_delete' => true,

        'keep_files_on_automatic_cleanup' => true,

        'protect_shared_files' => true,

        'allowed_disks' => [

            'public',

        ],

    ],

    // ============================================
    // JOURNALISATION ADMINISTRATIVE
    // ============================================

    'audit' => [

        'enabled' => true,

        'log_restore' => true,

        'log_bulk_restore' => true,

        'log_force_delete' => true,

        'log_bulk_force_delete' => true,

        'log_automatic_cleanup' => true,

        'log_storage_deletion' => true,

        'log_sensitive_values' => false,

    ],

    // ============================================
    // INTERFACE ADMINISTRATIVE
    // ============================================

    'interface' => [

        'layout' => 'cards',

        'pagination' => 12,

        'pagination_options' => [

            12,

            24,

            48,

        ],

        'show_statistics' => true,

        'show_expiration' => true,

        'show_previews' => true,

        'show_selection' => true,

        'slide_over_details' => true,

        'mobile_fullscreen_details' => true,

    ],

    // ============================================
    // INDICATEURS D'EXPIRATION
    // ============================================

    'expiration_colors' => [

        'safe' => [

            'minimum_days' => 31,

            'color' => 'success',

        ],

        'normal' => [

            'minimum_days' => 15,

            'color' => 'info',

        ],

        'warning' => [

            'minimum_days' => 7,

            'color' => 'warning',

        ],

        'urgent' => [

            'minimum_days' => 1,

            'color' => 'orange',

        ],

        'expired' => [

            'minimum_days' => 0,

            'color' => 'danger',

        ],

    ],

];