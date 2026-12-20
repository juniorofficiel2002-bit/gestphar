@extends('layouts.app')

@section('title', $productTitle)

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 sm:py-12">
    <div class="grid md:grid-cols-2 gap-8 sm:gap-12 items-start">
        
        <!-- Galerie -->
        <div>
            @if($media->where('type', 'video')->count() > 0)
                <div class="bg-slate-100 dark:bg-gray-700 rounded-2xl aspect-video flex items-center justify-center mb-4 border border-slate-200 dark:border-gray-600 overflow-hidden">
                    <video controls class="w-full h-full object-cover">
                        <source src="{{ Storage::url($media->where('type', 'video')->first()->file_path) }}" type="video/mp4">
                    </video>
                </div>
            @else
                <div class="bg-slate-100 dark:bg-gray-700 rounded-2xl aspect-video flex items-center justify-center mb-4 border border-slate-200 dark:border-gray-600">
                    <span class="text-gray-400 dark:text-gray-500 font-medium">{{ __('messages.product_video_placeholder') }}</span>
                </div>
            @endif

            <div class="grid grid-cols-3 gap-4">
                @forelse($media->where('type', 'image')->take(3) as $image)
                    <div class="bg-slate-100 dark:bg-gray-700 rounded-xl aspect-square overflow-hidden border border-slate-200 dark:border-gray-600">
                        <img src="{{ Storage::url($image->file_path) }}" alt="{{ $image->title }}" class="w-full h-full object-cover">
                    </div>
                @empty
                    <div class="bg-slate-100 dark:bg-gray-700 rounded-xl aspect-square flex items-center justify-center border border-slate-200 dark:border-gray-600"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 1</span></div>
                    <div class="bg-slate-100 dark:bg-gray-700 rounded-xl aspect-square flex items-center justify-center border border-slate-200 dark:border-gray-600"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 2</span></div>
                    <div class="bg-slate-100 dark:bg-gray-700 rounded-xl aspect-square flex items-center justify-center border border-slate-200 dark:border-gray-600"><span class="text-gray-400 dark:text-gray-500 text-xs">Image 3</span></div>
                @endforelse
            </div>
        </div>

        <!-- Détails -->
        <div>
            <div class="flex items-center gap-2 mb-3">
                <span class="bg-primary/10 dark:bg-primary/20 text-primary text-xs font-bold px-3 py-1 rounded-full">{{ $productVersion }}</span>
                <span class="text-sm text-gray-500 dark:text-gray-400">⭐⭐⭐⭐⭐ {{ __('messages.product_rating') }}</span>
            </div>
            
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white mb-4 transition-colors duration-300">{{ $productTitle }}</h1>
            <p class="text-gray-600 dark:text-gray-300 mb-8 leading-relaxed transition-colors duration-300">
                {{ $productDescription }}
            </p>

            <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-2xl p-6 mb-8 shadow-sm transition-colors duration-300">
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">{{ __('messages.product_price_label') }}</div>
                <div class="text-4xl font-extrabold text-slate-900 dark:text-white mb-4">{{ number_format((int) $priceCdf) }} <span class="text-xl text-gray-500 dark:text-gray-400 font-medium">CDF</span></div>
                <a href="{{ route('checkout.index') }}" class="block w-full text-center bg-primary text-white px-6 py-4 rounded-xl font-bold text-lg hover:bg-secondary transition shadow-lg shadow-primary/30">
                    {{ __('messages.product_buy_btn') }}
                </a>
            </div>

            <div class="space-y-4">
                <h3 class="font-bold text-slate-900 dark:text-white transition-colors duration-300">{{ __('messages.product_features') }}</h3>
                <ul class="space-y-3 text-sm text-gray-600 dark:text-gray-300 transition-colors duration-300">
                    <li>{{ __('messages.product_offline') }}</li>
                    <li>{{ __('messages.product_stock') }}</li>
                    <li>{{ __('messages.product_invoice') }}</li>
                    <li>{{ __('messages.product_backup') }}</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Témoignages -->
    <div class="mt-16 sm:mt-20">
        <h2 class="text-2xl font-bold text-slate-900 dark:text-white mb-6">{{ __('messages.testimonials') ?? 'Témoignages' }}</h2>
        
        @if($testimonials->isEmpty())
            <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700 text-center text-gray-500 dark:text-gray-400">
                Aucun témoignage pour le moment.
            </div>
        @else
            <div class="grid md:grid-cols-3 gap-6">
                @foreach($testimonials as $testimonial)
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700">
                        @if($testimonial->photo_path)
                            <img src="{{ Storage::url($testimonial->photo_path) }}" alt="{{ $testimonial->client_name }}" class="w-12 h-12 rounded-full object-cover mb-3">
                        @endif
                        <p class="text-gray-600 dark:text-gray-300 text-sm italic mb-4">"{{ $testimonial->content }}"</p>
                        <p class="font-bold text-slate-900 dark:text-white text-sm">— {{ $testimonial->client_name }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Avis clients -->
    <div class="mt-16 sm:mt-20">
        <h2 class="text-2xl font-bold text-slate-900 dark:text-white mb-6 transition-colors duration-300">{{ __('messages.product_reviews') }}</h2>
        
        @if($reviews->isEmpty())
            <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700 text-center text-gray-500 dark:text-gray-400 transition-colors duration-300">
                {{ __('messages.product_no_reviews') }}
            </div>
        @else
            <div class="space-y-4">
                @foreach($reviews as $review)
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-yellow-500">⭐ {{ $review->rating }}/5</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ $review->order->email ?? 'Client' }}</span>
                            </div>
                            <span class="text-xs text-gray-400 dark:text-gray-500">{{ $review->created_at->format('d/m/Y') }}</span>
                        </div>
                        @if($review->comment)
                            <p class="text-gray-600 dark:text-gray-300 text-sm">{{ $review->comment }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection