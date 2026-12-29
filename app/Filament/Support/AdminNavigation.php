<?php

namespace App\Filament\Support;

final class AdminNavigation
{
    // ============================================
    // IDENTIFIANTS DES CATEGORIES
    // ============================================

    public const OVERVIEW = 'overview';

    public const COMMERCE = 'commerce';

    public const CUSTOMERS = 'customers';

    public const SOFTWARE = 'software';

    public const COMMUNICATION = 'communication';

    public const WEBSITE = 'website';

    public const MONITORING = 'monitoring';

    public const SECURITY = 'security';

    public const REPORTS = 'reports';

    public const SYSTEM = 'system';

    public const CONFIGURATION = 'configuration';

    public const NAVIGATION = 'navigation';

    // ============================================
    // TRADUCTIONS DES CATEGORIES
    // ============================================

    public static function label(string $group): string
    {
        $english = app()->getLocale() === 'en';

        return match ($group) {

            self::OVERVIEW => $english
                ? 'Overview'
                : 'Vue générale',

            self::COMMERCE => $english
                ? 'Commerce'
                : 'Commerce',

            self::CUSTOMERS => $english
                ? 'Customer management'
                : 'Gestion des clients',

            self::SOFTWARE => $english
                ? 'Software'
                : 'Logiciel',

            self::COMMUNICATION => $english
                ? 'Communication'
                : 'Communication',

            self::WEBSITE => $english
                ? 'Website content'
                : 'Contenus du site',

            self::MONITORING => $english
                ? 'Monitoring'
                : 'Supervision',

            self::SECURITY => $english
                ? 'Security'
                : 'Sécurité',

            self::REPORTS => $english
                ? 'Reports'
                : 'Rapports',

            self::SYSTEM => $english
                ? 'System tools'
                : 'Outils système',

            self::CONFIGURATION => $english
                ? 'Configuration'
                : 'Configuration',

            self::NAVIGATION => $english
                ? 'Navigation'
                : 'Navigation',

            default => throw new \InvalidArgumentException(
                'Unknown administrative navigation group.'
            ),

        };
    }

    // ============================================
    // ORDRE DES CATEGORIES
    // ============================================

    public static function orderedGroups(): array
    {
        return [

            self::OVERVIEW,

            self::COMMERCE,

            self::CUSTOMERS,

            self::SOFTWARE,

            self::COMMUNICATION,

            self::WEBSITE,

            self::MONITORING,

            self::SECURITY,

            self::REPORTS,

            self::SYSTEM,

            self::CONFIGURATION,

            self::NAVIGATION,

        ];
    }

    // ============================================
    // LIBELLES ORDONNES
    // ============================================

    public static function orderedLabels(): array
    {
        return array_map(
            static fn (string $group): string =>
                self::label($group),

            self::orderedGroups()
        );
    }
}