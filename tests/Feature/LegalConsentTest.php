<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\LegalAcceptance;
use App\Models\Setting;
use App\Services\LegalConsentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class LegalConsentTest extends TestCase
{
    use RefreshDatabase;

    private function document(
        int $version = 1,
        string $type = 'terms'
    ): LegalDocument {
        return LegalDocument::create([
            'type' => $type,
            'locale' => 'fr',
            'version' => $version,
            'title' => 'Test document',
            'content' => 'Isolated test content ' . $version,
            'published_at' => now()->subMinute(),
        ]);
    }

    public function test_unpublished_documents_are_not_current(): void
    {
        LegalDocument::create([
            'type' => 'terms',
            'locale' => 'fr',
            'version' => 1,
            'title' => 'Draft',
            'content' => 'Draft content',
        ]);

        $this->assertNull(
            LegalDocument::current('terms', 'fr')
        );
    }

    public function test_published_documents_cannot_be_modified(): void
    {
        $document = $this->document();

        $this->expectException(LogicException::class);

        $document->update([
            'content' => 'Modified content',
        ]);
    }

    public function test_published_documents_cannot_be_deleted(): void
    {
        $document = $this->document();

        $this->expectException(LogicException::class);

        $document->delete();
    }

    public function test_acceptance_is_required_when_enabled(): void
    {
        app()->setLocale('fr');

        Setting::set('legal_acceptance_enabled', true);

        $this->document();

        $this->expectException(ValidationException::class);

        app(LegalConsentService::class)
            ->validate([], 'registration');
    }

    public function test_obsolete_document_hash_is_rejected(): void
    {
        app()->setLocale('fr');

        Setting::set('legal_acceptance_enabled', true);

        $old = $this->document(1);

        $this->document(2);

        $this->expectException(ValidationException::class);

        app(LegalConsentService::class)->validate([
            'legal_acceptance' => '1',
            'legal_versions' => [
                'terms' => $old->content_hash,
            ],
        ], 'registration');
    }

    public function test_acceptance_preserves_exact_version(): void
    {
        app()->setLocale('fr');

        Setting::set('legal_acceptance_enabled', true);

        $document = $this->document();

        $service = app(LegalConsentService::class);

        $documents = $service->validate([
            'legal_acceptance' => '1',
            'legal_versions' => [
                'terms' => $document->content_hash,
            ],
        ], 'registration');

        $service->record(
            $documents,
            'registration',
            123
        );

        $this->document(2);

        $acceptance = LegalAcceptance::query()->firstOrFail();

        $this->assertSame(
            $document->id,
            $acceptance->legal_document_id
        );

        $this->assertSame(
            1,
            $acceptance->document_version
        );

        $this->assertSame(
            $document->content_hash,
            $acceptance->content_hash
        );
    }

    public function test_existing_workflows_remain_available_before_activation(): void
    {
        Setting::set('legal_acceptance_enabled', false);

        $this->assertTrue(
            app(LegalConsentService::class)
                ->validate([], 'registration')
                ->isEmpty()
        );

        $this->assertTrue(
            app(LegalConsentService::class)
                ->validate([], 'checkout')
                ->isEmpty()
        );
    }
}