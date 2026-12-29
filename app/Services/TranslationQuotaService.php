<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

class TranslationQuotaService
{
    /**
     * Clé des quotas pour la journée UTC.
     */
    private function key(): string
    {
        return 'gestphar:translation:quota:'
            . now('UTC')->format('Y-m-d');
    }

    public function characterLimit(): int
    {
        return max(
            0,
            (int) config(
                'translation.daily_character_limit',
                20000
            )
        );
    }

    public function requestLimit(): int
    {
        return max(
            0,
            (int) config(
                'translation.daily_request_limit',
                200
            )
        );
    }

    /**
     * Réserver un appel avant de contacter le fournisseur.
     */
    public function reserve(int $characters): bool
    {
        if ($characters <= 0) {
            return false;
        }

        $key = $this->key();

        try {

            return Cache::lock(
                $key . ':lock',
                10
            )->block(3, function () use (
                $key,
                $characters
            ): bool {

                $usage = Cache::get($key, [
                    'characters' => 0,
                    'requests' => 0,
                ]);

                $newCharacters =
                    (int) $usage['characters']
                    + $characters;

                $newRequests =
                    (int) $usage['requests'] + 1;

                if (
                    $newCharacters > $this->characterLimit()
                    || $newRequests > $this->requestLimit()
                ) {
                    return false;
                }

                return Cache::put(
                    $key,
                    [
                        'characters' => $newCharacters,
                        'requests' => $newRequests,
                    ],
                    now('UTC')->addDays(2)
                );

            });

        } catch (Throwable) {

            // En cas de panne du cache,
            // aucun nouvel appel externe n'est autorisé.

            return false;
        }
    }

    /**
     * Consulter la consommation quotidienne.
     */
    public function statistics(): array
    {
        $usage = Cache::get($this->key(), [
            'characters' => 0,
            'requests' => 0,
        ]);

        $characters = (int) $usage['characters'];

        $requests = (int) $usage['requests'];

        return [

            'date' => now('UTC')->format('Y-m-d'),

            'characters_used' => $characters,

            'characters_limit' =>
                $this->characterLimit(),

            'characters_remaining' => max(
                0,
                $this->characterLimit() - $characters
            ),

            'requests_used' => $requests,

            'requests_limit' =>
                $this->requestLimit(),

            'requests_remaining' => max(
                0,
                $this->requestLimit() - $requests
            ),

        ];
    }
}