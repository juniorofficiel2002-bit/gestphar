@extends('layouts.app')

@section('title', __('messages.title'))

@section('content')
<div class="max-w-6xl mx-auto px-4 pt-12 sm:pt-20 pb-16 sm:pb-24 text-center">
    <h1 class="text-3xl sm:text-5xl md:text-6xl lg:text-7xl font-extrabold text-slate-900 dark:text-white leading-tight mb-4 sm:mb-6 transition-colors duration-300">
        {{ $homeTitle }} <br> <span class="text-primary">{{ $homeSubtitle }}</span>
    </h1>
    <p class="text-base sm:text-lg md:text-xl text-gray-600 dark:text-gray-300 mb-8 sm:mb-12 max-w-3xl mx-auto font-light transition-colors duration-300 px-2">
        {{ $homeDescription }}
    </p>
    
    <div class="flex justify-center gap-4 px-4">
        <a href="{{ route('product.show') }}" class="w-full sm:w-auto bg-primary text-white px-8 sm:px-10 py-4 sm:py-5 rounded-2xl font-bold text-base sm:text-lg hover:bg-secondary transition shadow-xl shadow-primary/30 transform hover:-translate-y-1">
            {{ __('messages.hero_btn') }}
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8 mt-16 sm:mt-24">
        <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-slate-100 dark:border-gray-700 text-left hover:-translate-y-1 transition duration-300">
            <div class="w-12 h-12 sm:w-14 sm:h-14 bg-primary/10 dark:bg-primary/20 text-primary rounded-2xl flex items-center justify-center mb-4 sm:mb-6 text-xl sm:text-2xl font-bold">⚡</div>
            <h3 class="text-lg sm:text-xl font-bold mb-2 sm:mb-3 text-slate-900 dark:text-white">{{ __('messages.feat_offline_title') }}</h3>
            <p class="text-sm sm:text-base text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('messages.feat_offline_desc') }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-slate-100 dark:border-gray-700 text-left hover:-translate-y-1 transition duration-300">
            <div class="w-12 h-12 sm:w-14 sm:h-14 bg-primary/10 dark:bg-primary/20 text-primary rounded-2xl flex items-center justify-center mb-4 sm:mb-6 text-xl sm:text-2xl font-bold">🔒</div>
            <h3 class="text-lg sm:text-xl font-bold mb-2 sm:mb-3 text-slate-900 dark:text-white">{{ __('messages.feat_secure_title') }}</h3>
            <p class="text-sm sm:text-base text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('messages.feat_secure_desc') }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-6 sm:p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-slate-100 dark:border-gray-700 text-left hover:-translate-y-1 transition duration-300">
            <div class="w-12 h-12 sm:w-14 sm:h-14 bg-primary/10 dark:bg-primary/20 text-primary rounded-2xl flex items-center justify-center mb-4 sm:mb-6 text-xl sm:text-2xl font-bold">📊</div>
            <h3 class="text-lg sm:text-xl font-bold mb-2 sm:mb-3 text-slate-900 dark:text-white">{{ __('messages.feat_complete_title') }}</h3>
            <p class="text-sm sm:text-base text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('messages.feat_complete_desc') }}</p>
        </div>
    </div>
</div>
@endsection