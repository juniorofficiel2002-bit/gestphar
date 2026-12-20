@extends('layouts.app')

@section('title', __('messages.product_title'))

@section('content')
<div class="max-w-6xl mx-auto px-4 py-12">
    <div class="grid md:grid-cols-2 gap-12 items-start">
        
        <div>
            <div class="bg-gray-200 dark:bg-gray-700 rounded-2xl aspect-video flex items-center justify-center mb-4 shadow-inner transition-colors duration-300">
                <span class="text-gray-400 dark:text-gray-500 font-medium">{{ __('messages.product_video_placeholder') }}</span>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-gray-200 dark:bg-gray-700 rounded-lg aspect-square flex items-center justify-center transition-colors duration-300"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 1</span></div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-lg aspect-square flex items-center justify-center transition-colors duration-300"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 2</span></div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-lg aspect-square flex items-center justify-center transition-colors duration-300"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 3</span></div>
            </div>
        </div>

        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="bg-green-100 dark:bg-green-900/30 text-primary text-xs font-bold px-3 py-1 rounded-full">{{ __('messages.product_version') }}</span>
                <span class="text-sm text-gray-500 dark:text-gray-400">⭐⭐⭐⭐⭐ {{ __('messages.product_rating') }}</span>
            </div>
            
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-4 transition-colors duration-300">{{ __('messages.product_title') }}</h1>
            <p class="text-gray-600 dark:text-gray-300 mb-6 leading-relaxed transition-colors duration-300">
                {{ __('messages.product_desc') }}
            </p>

            <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl p-6 mb-8 transition-colors duration-300">
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">{{ __('messages.product_price_label') }}</div>
                <div class="text-4xl font-extrabold text-primary mb-4">500 000 <span class="text-xl text-gray-500 dark:text-gray-400 font-medium">CDF</span></div>
                <a href="{{ route('checkout.index') }}" class="block w-full text-center bg-primary text-white px-6 py-4 rounded-xl font-bold text-lg hover:bg-secondary transition shadow-lg shadow-primary/30">
                    {{ __('messages.product_buy_btn') }}
                </a>
            </div>

            <div class="space-y-4">
                <h3 class="font-bold text-gray-900 dark:text-white transition-colors duration-300">{{ __('messages.product_features') }}</h3>
                <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-300 transition-colors duration-300">
                    <li>{{ __('messages.product_offline') }}</li>
                    <li>{{ __('messages.product_stock') }}</li>
                    <li>{{ __('messages.product_invoice') }}</li>
                    <li>{{ __('messages.product_backup') }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="mt-20">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6 transition-colors duration-300">{{ __('messages.product_reviews') }}</h2>
        <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 text-center text-gray-500 dark:text-gray-400 transition-colors duration-300">
            {{ __('messages.product_no_reviews') }}
        </div>
    </div>
</div>
@endsection