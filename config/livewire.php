<?php

return [

    'class_namespace' => 'App\\Livewire',

    'view_path' => resource_path('views/livewire'),

    'layout' => 'components.layouts.app',

    'lazy_placeholder' => null,

    // ============================================
    // IMPORTATIONS TEMPORAIRES
    // ============================================

    'temporary_file_upload' => [

        'disk' => 'local',

        'rules' => [

            'required',

            'file',

            'max:102400',

        ],

        'directory' => 'livewire-tmp',

        'middleware' => 'throttle:60,1',

        'preview_mimes' => [

            'png',

            'gif',

            'bmp',

            'svg',

            'wav',

            'mp4',

            'mov',

            'avi',

            'wmv',

            'mp3',

            'm4a',

            'jpg',

            'jpeg',

            'mpga',

            'webp',

            'wma',

        ],

        'max_upload_time' => 15,

        'cleanup' => true,

    ],

    // ============================================
    // COMPORTEMENT LIVEWIRE
    // ============================================

    'render_on_redirect' => false,

    'legacy_model_binding' => false,

    'inject_assets' => true,

    // ============================================
    // NAVIGATION
    // ============================================

    'navigate' => [

        'show_progress_bar' => true,

        'progress_bar_color' => '#2299dd',

    ],

    'inject_morph_markers' => true,

    'pagination_theme' => 'tailwind',

];