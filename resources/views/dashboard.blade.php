@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 sm:py-16">
    <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur p-6 sm:p-8 rounded-3xl shadow-2xl border border-white dark:border-gray-700 transition-colors duration-300">
        
        <div class="flex items-center gap-4 mb-8 pb-8 border-b border-gray-100 dark:border-gray-700">
            <!-- ✅ Photo de profil -->
            <div class="w-16 h-16 bg-primary text-white rounded-full overflow-hidden flex items-center justify-center text-2xl font-bold">
                @if(Auth::user()->profile_photo_path)
                    <img src="{{ Storage::url(Auth::user()->profile_photo_path) }}" alt="Profil" class="w-full h-full object-cover">
                @else
                    {{ substr(Auth::user()->name, 0, 1) }}
                @endif
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-dark dark:text-white">{{ __('messages.hello') }}, {{ Auth::user()->name }}</h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm sm:text-base">{{ Auth::user()->email }}</p>
            </div>
        </div>

        <h2 class="text-lg sm:text-xl font-bold text-dark dark:text-white mb-4">{{ __('messages.your_orders') }}</h2>
        
        @if($orders->isEmpty())
            <div class="bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 p-8 rounded-xl text-center border border-gray-100 dark:border-gray-700">
                <p>{{ __('messages.no_orders') }}</p>
                <a href="{{ route('product.show') }}" class="inline-block mt-4 bg-primary text-white px-6 py-2 rounded-lg font-bold hover:bg-secondary transition">
                    {{ __('messages.discover') }}
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 text-xs sm:text-sm uppercase tracking-wider border-b border-gray-100 dark:border-gray-700">
                            <th class="p-3 sm:p-4 font-semibold">{{ __('messages.ref') }}</th>
                            <th class="p-3 sm:p-4 font-semibold">{{ __('messages.date') }}</th>
                            <th class="p-3 sm:p-4 font-semibold">{{ __('messages.status') }}</th>
                            <th class="p-3 sm:p-4 font-semibold">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($orders as $order)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                            <td class="p-3 sm:p-4 font-bold text-dark dark:text-white text-sm sm:text-base">{{ $order->reference }}</td>
                            <td class="p-3 sm:p-4 text-gray-600 dark:text-gray-300 text-sm sm:text-base">{{ $order->created_at->format('d/m/Y') }}</td>
                            <td class="p-3 sm:p-4">
                                <span class="px-2 sm:px-3 py-1 rounded-full text-[10px] sm:text-xs font-bold uppercase
                                    {{ $order->isPaid() ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400' }}">
                                    {{ $order->isPaid() ? __('messages.paid') : __('messages.pending') }}
                                </span>
                            </td>
                            <td class="p-3 sm:p-4">
                                @if($order->isPaid())
                                    <a href="{{ route('download.show', $order->reference) }}" class="text-primary font-bold hover:underline text-sm sm:text-base">{{ __('messages.download') }}</a>
                                @else
                                    <span class="text-gray-400 text-sm sm:text-base">{{ __('messages.pending') }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection