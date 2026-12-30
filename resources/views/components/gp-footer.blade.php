@php
$fr=app()->getLocale()!=='en';
$read=fn($key,$default='') => (string) \App\Models\Setting::get('footer_'.$key,$default);
$name=\App\Models\Setting::get('site_name','GESTPHAR') ?: 'GESTPHAR';
$logo=\App\Models\Setting::portalImage('site_logo_url');
$https=fn($url)=>filter_var($url,FILTER_VALIDATE_URL) && parse_url($url,PHP_URL_SCHEME)==='https';
$legal=['terms'=>['Conditions d’utilisation','Terms of use'],'sales'=>['Conditions de vente','Terms of sale'],'privacy'=>['Confidentialité','Privacy policy'],'refund'=>['Remboursement','Refund policy'],'legal'=>['Mentions légales','Legal notice']];
@endphp
<style>.gp-footer-social{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:1px solid currentColor;border-radius:10px} .gp-footer-social:hover{color:#059669}</style>
<footer class="mt-auto border-t border-slate-200 dark:border-gray-700 bg-white/90 dark:bg-gray-800/90 text-gray-600 dark:text-gray-300">
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6 gp-wide-shell">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 text-sm gp-break-content">
<div><a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-primary gp-flex-safe">{{ $name }}</a><p class="mt-2">{{ $read('description_'.($fr?'fr':'en')) ?: ($fr ? 'GESTPHAR est une solution de gestion pharmaceutique conçue pour simplifier vos opérations quotidiennes et faciliter le suivi de vos activités.' : 'GESTPHAR supports daily pharmacy management and activity tracking.') }}</p></div>
<div class="space-y-2"><h2 class="font-semibold"><span aria-hidden="true">&#8962;</span> Navigation</h2><a class="block hover:underline" href="{{ route('home') }}">{{ $fr?'Accueil':'Home' }}</a><a class="block hover:underline" href="{{ route('product.show') }}">{{ $fr?'Le logiciel':'Software' }}</a>@auth('web')<a class="block hover:underline" href="{{ route('support.index') }}">{{ $fr?'Assistance':'Support' }}</a>@endauth</div>
<div class="space-y-3"><h2 class="font-semibold">Contact</h2>
@php
$contacts = [
 ['Email', (string) \App\Models\Setting::get('support_email',''), 'M3 5h18v14H3z M3 6l9 7 9-7'],
 ['Telephone', (string) \App\Models\Setting::get('support_phone',''), 'M5 3h4l2 5-3 2a13 13 0 0 0 6 6l2-3 5 2v4c0 2-2 3-4 2C9 19 5 15 3 7c-1-2 0-4 2-4z'],
 ['Adresse', $read('address'), 'M12 22s8-8 8-14a8 8 0 1 0-16 0c0 6 8 14 8 14z M12 5a3 3 0 1 0 0 6a3 3 0 0 0 0-6'],
];
@endphp
@foreach($contacts as [$label,$value,$path])
<div class="flex items-center gap-3 min-h-7" title="{{ $label }}"><svg aria-label="{{ $label }}" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="shrink-0"><path d="{{ $path }}"/></svg>@if(trim($value)!=='')<span class="break-all">{{ $value }}</span>@endif</div>
@endforeach
<div class="flex flex-wrap gap-2">
@foreach(['whatsapp'=>'WhatsApp','facebook'=>'Facebook','instagram'=>'Instagram','linkedin'=>'LinkedIn'] as $key=>$label)
@if($https($read($key)))<a class="gp-footer-social" href="{{ $read($key) }}" aria-label="{{ $label }}" rel="noopener noreferrer">@else<span class="gp-footer-social opacity-50" aria-label="{{ $label }}" title="{{ $label }}">@endif
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="{{ ['whatsapp'=>'M4 20l1-5a9 9 0 1 1 4 4z M9 8l-1 2 3 4 3 1 2-2','facebook'=>'M14 22V12h4l1-4h-5V6c0-2 2-2 5-2V1h-4c-4 0-5 3-5 5v2H7v4h3v10','instagram'=>'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z M12 8a4 4 0 1 0 0 8a4 4 0 0 0 0-8 M17 6h1','linkedin'=>'M4 9v12 M4 3v3 M10 21V9 M10 14c0-7 10-7 10 0v7'][$key] }}"/></svg>
@if($https($read($key)))</a>@else</span>@endif
@endforeach
</div></div>
</div>
<section aria-label="{{ $fr ? 'Informations légales' : 'Legal information' }}"><h2 class="font-semibold mb-2">{{ $fr ? 'Informations légales' : 'Legal information' }}</h2>@foreach($legal as $key=>$labels) @php($text=$read($key.'_'.($fr?'fr':'en'))) @if(trim($text)!=='')<details class="border-t border-slate-200 dark:border-gray-700 pt-2 text-sm"><summary class="cursor-pointer font-medium"><span aria-hidden="true">&#167;</span> {{ $labels[$fr?0:1] }}</summary><div class="whitespace-pre-wrap break-words py-3">{{ $text }}</div></details>@endif @endforeach</section>
<div class="border-t border-slate-200 dark:border-gray-700 pt-3 text-xs flex flex-wrap justify-between gap-2 gp-flex-safe"><span>© {{ date('Y') }} {{ $name }} — {{ $fr?'Tous droits réservés.':'All rights reserved.' }}</span><span><a href="{{ route('locale.switch','fr') }}" lang="fr">FR</a> · <a href="{{ route('locale.switch','en') }}" lang="en">EN</a></span></div>
<div class="text-xs">
    <button type="button"
            class="gp-cookie-footer-link"
            data-cookie-action="customize">

        {{ $fr
            ? 'Préférences de confidentialité et cookies'
            : 'Privacy and cookie preferences' }}

    </button>
</div>
</div><div class="text-center text-xs py-3">

    <a href="{{ route('gp.legal.index') }}"
       class="underline underline-offset-4">

        {{ app()->getLocale() === 'en'
            ? 'Legal information and privacy'
            : 'Informations lÃ©gales et confidentialitÃ©' }}

    </a>

</div>

</footer>
