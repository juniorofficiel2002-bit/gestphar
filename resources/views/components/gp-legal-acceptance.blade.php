@php
    $legalService = app(\App\Services\LegalConsentService::class);
    $legalFr = app()->getLocale() !== 'en';
    $legalDocuments = $legalService->documents($context);
@endphp

@if($legalService->enabled())

    <div class="my-5 rounded-xl border border-gray-200 dark:border-gray-700 p-4">

        <label class="flex items-start gap-3 cursor-pointer">

            <input type="checkbox"
                   name="legal_acceptance"
                   value="1"
                   required
                   class="mt-1 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">

            <span class="text-sm">

                {{ $legalFr
                    ? 'Je reconnais avoir lu et acceptÃ© les conditions suivantes :'
                    : 'I acknowledge that I have read and accepted the following terms:' }}

            </span>

        </label>

        <div class="mt-3 pl-7 space-y-2">

            @foreach($legalDocuments as $legalDocument)

                <input type="hidden"
                       name="legal_versions[{{ $legalDocument->type }}]"
                       value="{{ $legalDocument->content_hash }}">

                <a href="{{ route('gp.legal.show', [
                        'type' => $legalDocument->type,
                        'version' => $legalDocument->version
                    ]) }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="block text-sm font-medium text-emerald-600 underline">

                    {{ $legalDocument->title }}

                </a>

            @endforeach

        </div>

        <a href="{{ route('gp.legal.show', 'privacy') }}"
           target="_blank"
           rel="noopener noreferrer"
           class="block mt-3 pl-7 text-xs text-emerald-600 underline">

            {{ $legalFr
                ? 'Consulter la politique de confidentialitÃ©'
                : 'Read the privacy policy' }}

        </a>

        @error('legal_acceptance')

            <p class="mt-3 text-sm text-red-600">
                {{ $message }}
            </p>

        @enderror

    </div>

@endif