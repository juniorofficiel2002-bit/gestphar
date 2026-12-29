<?php

namespace App\Jobs;

use App\Services\TranslationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class TranslateTextJob implements
    ShouldQueue,
    ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public int $uniqueFor = 300;

    public function __construct(
        public readonly string $text,
        public readonly string $locale
    ) {

        $this->onQueue(
            config(
                'translation.queue',
                'translations'
            )
        );
    }

    /**
     * Empêcher les traductions simultanées
     * d'un même texte vers une même langue.
     */
    public function uniqueId(): string
    {
        return hash(
            'sha256',
            $this->locale . ':' . $this->text
        );
    }

    public function handle(
        TranslationService $service
    ): void {

        $service->translateNow(
            $this->text,
            $this->locale
        );
    }
}