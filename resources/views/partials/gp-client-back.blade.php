@php
    $gpBack = route('home');
    $gpPrevious = parse_url(url()->previous());
    $gpOrigin = parse_url(route('home'));
    if (is_array($gpPrevious) && is_array($gpOrigin)
        && ($gpPrevious['scheme'] ?? null) === ($gpOrigin['scheme'] ?? null)
        && ($gpPrevious['host'] ?? null) === ($gpOrigin['host'] ?? null)
        && ($gpPrevious['port'] ?? null) === ($gpOrigin['port'] ?? null)
        && !isset($gpPrevious['user']) && !isset($gpPrevious['pass'])) {
        $gpPath = $gpPrevious['path'] ?? '/';
        if ($gpPath !== request()->getPathInfo() && preg_match('~^/(?:|dashboard|logiciel/gestphar|mes-notifications|mes-telechargements|parametres|messagerie(?:/[A-Za-z0-9_-]+)?|recuperer-achats|reinitialiser|checkout)$~D', $gpPath)) {
            $gpBack = url($gpPath);
        }
    }
    $gpBackLabel = app()->getLocale() === 'en' ? 'Back' : 'Retour';
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 pt-4">
    <a href="{{ $gpBack }}" aria-label="{{ $gpBackLabel }}" title="{{ $gpBackLabel }}"
       class="inline-flex items-center justify-center w-11 h-11 rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-primary hover:opacity-80 focus-visible:ring-2 focus-visible:ring-emerald-500">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7"/></svg>
    </a>
</div>
