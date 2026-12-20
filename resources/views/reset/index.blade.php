@extends('layouts.app')

@section('title', __('messages.reset_title'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur rounded-3xl shadow-2xl border border-white dark:border-gray-700 overflow-hidden transition-colors duration-300">
        <div class="bg-primary p-8 text-center text-white">
            <h1 class="text-2xl font-bold mb-2">{{ __('messages.reset_title') }}</h1>
            <p class="text-sm opacity-90">{{ __('messages.reset_subtitle') }}</p>
        </div>

        <div class="p-8">
            @if(session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-400 p-6 rounded-xl mb-6 text-center">
                    <h3 class="font-bold text-lg mb-2">{{ __('messages.reset_success') }}</h3>
                    <p class="text-sm mb-4">{{ session('success') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-400 p-4 rounded-lg mb-6 text-sm">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('reset.process') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.reset_code') }}</label>
                    <input type="text" name="code" required placeholder="GEST-XXXXXXXXXX" class="w-full px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary outline-none dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.reset_email') }}</label>
                    <input type="email" name="email" required placeholder="{{ __('messages.reset_email_placeholder') }}" class="w-full px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary outline-none dark:text-white">
                </div>
                <button type="submit" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-secondary transition mt-4">
                    {{ __('messages.reset_btn') }}
                </button>
            </form>

            <div class="mt-6 bg-blue-50 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 p-4 rounded-lg text-xs leading-relaxed">
                ℹ️ {{ __('messages.reset_info') }}
            </div>
        </div>
    </div>
</div>
@endsection