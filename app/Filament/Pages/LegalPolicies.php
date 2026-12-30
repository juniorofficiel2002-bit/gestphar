<?php

namespace App\Filament\Pages;

use App\Models\LegalDocument;
use App\Models\LegalAcceptance;
use App\Models\Setting;
use App\Services\LegalConsentService;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LegalPolicies extends Page
{
    protected string $view =
        'filament.pages.legal-policies';

    public string $type = 'privacy';
    public string $locale = 'fr';
    public string $documentTitle = '';
    public string $content = '';
    public string $password = '';

    public bool $reviewed = false;

    public static function canAccess(): bool
    {
        $user = auth('admin')->user();

        return $user
            && \App\Models\User::query()
                ->whereKey($user->id)
                ->where('is_admin', true)
                ->exists();
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Legal policies'
            : 'Politiques et confidentialite';
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    private function authorizePublication(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'password' => ['required', 'string', 'max:255'],
            'reviewed' => ['accepted'],
        ]);

        $valid = Hash::check(
            $this->password,
            auth('admin')->user()->password
        );

        $this->reset('password');

        if (!$valid) {
            throw ValidationException::withMessages([
                'password' => 'Mot de passe incorrect.',
            ]);
        }
    }

    public function loadCurrent(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'type' => [
                'required',
                Rule::in(array_keys(config('gestphar_legal.types'))),
            ],
            'locale' => ['required', 'in:fr,en'],
        ]);

        $document = LegalDocument::current(
            $this->type,
            $this->locale
        );

        $this->documentTitle = $document?->title
            ?? config(
                'gestphar_legal.types.'
                . $this->type . '.' . $this->locale
            );

        $this->content = $document?->content ?? '';

        $this->reset('reviewed', 'password');
    }

    public function publish(): void
    {
        $this->authorizePublication();

        $this->validate([
            'type' => [
                'required',
                Rule::in(array_keys(config('gestphar_legal.types'))),
            ],
            'locale' => ['required', 'in:fr,en'],
            'documentTitle' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:60000'],
        ]);

        Cache::lock(
            'gp-legal-publication:' . $this->type,
            30
        )->block(5, function (): void {

            DB::transaction(function (): void {

                $version = (int) LegalDocument::query()
                    ->where('type', $this->type)
                    ->where('locale', $this->locale)
                    ->max('version') + 1;

                LegalDocument::create([
                    'type' => $this->type,
                    'locale' => $this->locale,
                    'version' => $version,
                    'title' => trim($this->documentTitle),
                    'content' => trim($this->content),
                    'published_at' => now(),
                    'published_by' => auth('admin')->id(),
                ]);

            });
        });

        $this->reset('password', 'reviewed');

        Notification::make()
            ->title('Nouvelle version publiee')
            ->success()
            ->send();
    }

    public function enableAcceptance(): void
    {
        $this->authorizePublication();

        if (!app(LegalConsentService::class)->ready()) {
            throw ValidationException::withMessages([
                'reviewed' => 'Publiez tous les documents en francais et en anglais avant activation.',
            ]);
        }

        Setting::set(
            'legal_acceptance_enabled',
            true
        );

        $this->reset('password', 'reviewed');

        Notification::make()
            ->title('Acceptations contractuelles activees')
            ->success()
            ->send();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        $installed = Schema::hasTable('legal_documents')
            && Schema::hasTable('legal_acceptances');

        return [
            'installed' => $installed,

            'documents' => $installed
                ? LegalDocument::query()
                    ->latest('id')
                    ->limit(50)
                    ->get()
                : collect(),

            'acceptanceCount' => $installed
                ? LegalAcceptance::query()->count()
                : 0,

            'enabled' => app(
                LegalConsentService::class
            )->enabled(),
        ];
    }
}