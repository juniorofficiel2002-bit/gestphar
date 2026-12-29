<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Catalogue des erreurs techniques GESTPHAR
    |--------------------------------------------------------------------------
    |
    | Contrat technique entre le logiciel Windows et le serveur.
    | Aucun message libre ou contenu médical ne doit être transmis.
    |
    */

    'error_codes' => [

        'application' => [
            'APPLICATION_START_FAILED',
            'APPLICATION_CRASH',
            'APPLICATION_INITIALIZATION_FAILED',
            'UNEXPECTED_APPLICATION_ERROR',
        ],

        'database' => [
            'DATABASE_CONNECTION_FAILED',
            'DATABASE_UNAVAILABLE',
            'DATABASE_QUERY_FAILED',
            'DATABASE_INTEGRITY_FAILED',
        ],

        'storage' => [
            'STORAGE_UNAVAILABLE',
            'STORAGE_READ_FAILED',
            'STORAGE_WRITE_FAILED',
            'INSUFFICIENT_DISK_SPACE',
        ],

        'network' => [
            'NETWORK_UNAVAILABLE',
            'CONNECTION_TIMEOUT',
            'SERVER_UNREACHABLE',
            'NETWORK_REQUEST_FAILED',
        ],

        'license' => [
            'LICENSE_INVALID',
            'LICENSE_BLOCKED',
            'LICENSE_VERIFICATION_FAILED',
            'LICENSE_EXPIRED',
        ],

        'activation' => [
            'ACTIVATION_FAILED',
            'ACTIVATION_SERVER_UNAVAILABLE',
            'ACTIVATION_REJECTED',
        ],

        'backup' => [
            'BACKUP_FAILED',
            'BACKUP_WRITE_FAILED',
            'BACKUP_VERIFICATION_FAILED',
            'BACKUP_RESTORE_FAILED',
        ],

        'synchronization' => [
            'SYNC_FAILED',
            'SYNC_TIMEOUT',
            'SYNC_CONFLICT',
            'SYNC_SERVER_UNAVAILABLE',
        ],

        'update' => [
            'UPDATE_CHECK_FAILED',
            'UPDATE_DOWNLOAD_FAILED',
            'UPDATE_INSTALL_FAILED',
            'UPDATE_INTEGRITY_FAILED',
        ],

        'printing' => [
            'PRINTER_UNAVAILABLE',
            'PRINT_FAILED',
            'PRINT_CONFIGURATION_FAILED',
        ],

        'performance' => [
            'HIGH_MEMORY_USAGE',
            'APPLICATION_NOT_RESPONDING',
            'OPERATION_TIMEOUT',
        ],

        'configuration' => [
            'CONFIGURATION_INVALID',
            'CONFIGURATION_READ_FAILED',
            'CONFIGURATION_WRITE_FAILED',
        ],

    ],

];