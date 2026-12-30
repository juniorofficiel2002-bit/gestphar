<?php

namespace App\Services;

use App\Models\LegalDocument;
use App\Models\LegalAcceptance;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LegalConsentService
{
    public function locale(): string
    {
        return app()->getLocale() === 'en' ? 'en' : 'fr';
    }

    public function enabled(): bool
    {
        return Setting::boolean(
            'legal_acceptance_enabled',
            false
        );
    }

    public function documents(string $context): Collection
    {
        if (!Schema::hasTable('legal_documents')) {
            return collect();
        }

        return collect(
            config('gestphar_legal.required.' . $context, [])
        )->map(
            fn ($type) => LegalDocument::current(
                $type,
                $this->locale()
            )
        )->filter()->values();
    }

    public function validate(
        array $input,
        string $context
    ): Collection {
        if (!$this->enabled()) {
            return collect();
        }

        $documents = $this->documents($context);

        $expected = config(
            'gestphar_legal.required.' . $context,
            []
        );

        if ($documents->count() !== count($expected)) {
            throw ValidationException::withMessages([
                'legal_acceptance' => $this->locale() === 'en'
                    ? 'Legal documents are temporarily unavailable.'
                    : 'Les documents contractuels sont temporairement indisponibles.',
            ]);
        }

        Validator::make($input, [
            'legal_acceptance' => ['required', 'accepted'],
            'legal_versions' => ['required', 'array'],
        ], [
            'legal_acceptance.accepted' => $this->locale() === 'en'
                ? 'Please accept the applicable terms.'
                : 'Veuillez accepter les conditions applicables.',
        ])->validate();

        foreach ($documents as $document) {

            $provided = $input['legal_versions'][$document->type]
                ?? null;

            if (
                !is_string($provided)
                || !hash_equals(
                    $document->content_hash,
                    $provided
                )
            ) {
                throw ValidationException::withMessages([
                    'legal_acceptance' => $this->locale() === 'en'
                        ? 'The terms have changed. Please reload the page and review them.'
                        : 'Les conditions ont change. Actualisez la page et consultez-les.',
                ]);
            }
        }

        return $documents;
    }

    public function record(
        Collection $documents,
        string $context,
        ?int $userId,
        ?int $orderId = null
    ): void {
        foreach ($documents as $document) {

            LegalAcceptance::create([
                'legal_document_id' => $document->id,
                'user_id' => $userId,
                'order_id' => $orderId,
                'context' => $context,
                'locale' => $document->locale,
                'document_version' => $document->version,
                'content_hash' => $document->content_hash,
                'accepted_at' => now(),
            ]);
        }
    }

    public function ready(): bool
    {
        foreach (
            array_keys(config('gestphar_legal.types', []))
            as $type
        ) {
            foreach (['fr', 'en'] as $locale) {

                if (!LegalDocument::current($type, $locale)) {
                    return false;
                }
            }
        }

        return true;
    }
}