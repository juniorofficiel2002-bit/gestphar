<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use Illuminate\Support\Facades\Schema;

class LegalDocumentController extends Controller
{
    public function index()
    {
        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $documents = collect();

        if (Schema::hasTable('legal_documents')) {

            $documents = collect(
                array_keys(config('gestphar_legal.types', []))
            )->map(
                fn ($type) => LegalDocument::current(
                    $type,
                    $locale
                )
            )->filter()->values();
        }

        return response()->view(
            'legal.index',
            compact('documents')
        )->header('Cache-Control', 'private, no-store');
    }

    public function show(string $type, ?int $version = null)
    {
        abort_unless(
            array_key_exists(
                $type,
                config('gestphar_legal.types', [])
            ),
            404
        );

        abort_unless(
            Schema::hasTable('legal_documents'),
            404
        );

        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $document = $version === null
            ? LegalDocument::current($type, $locale)
            : LegalDocument::query()
                ->where('type', $type)
                ->where('locale', $locale)
                ->where('version', $version)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->first();

        abort_unless($document, 404);

        return response()->view(
            'legal.show',
            compact('document')
        )->header('Cache-Control', 'private, no-store');
    }
}