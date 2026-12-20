@extends('layouts.app')

@section('title', __('messages.checkout_title'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-16">
    <h1 class="text-3xl font-bold text-center mb-10 text-gray-900 dark:text-white">{{ __('messages.checkout_title') }}</h1>

    @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 text-red-700 dark:text-red-400 p-4 rounded-r-lg mb-8 max-w-2xl mx-auto shadow-sm">
            <ul class="list-disc pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden max-w-3xl mx-auto">
        <div class="border-b border-gray-100 dark:border-gray-700 p-6 text-center bg-gray-50/50 dark:bg-gray-900/50">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ __('messages.checkout_title') }}</h2>
        </div>

        <div class="grid md:grid-cols-2">
            <div class="p-8 border-r border-gray-100 dark:border-gray-700 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <img src="{{ asset('images/logo.png') }}" alt="GESTPHAR" class="h-10 w-auto">
                        <span class="text-2xl font-bold text-[#137752] dark:text-primary">GESTPHAR</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 font-medium mb-2">{{ __('messages.checkout_product') }}</p>

                    {{-- Fonctionnalités administrables --}}
                    @if(!empty($features))
                        <div class="mt-3 mb-4 space-y-1.5">
                            @foreach($features as $feature)
                                @if(trim($feature) !== '')
                                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                        <span class="text-primary">✓</span>
                                        <span>{{ trim($feature) }}</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <p class="text-3xl font-extrabold text-[#137752] dark:text-primary">{{ number_format((int) $priceCdf) }} CDF</p>
                    <p class="text-sm text-gray-400 mt-1">≈ {{ number_format((int) $priceUsd) }} USD</p>
                </div>
            </div>

            <div class="p-8">
                <form id="payment-form" method="POST" action="{{ route('checkout.process') }}" class="space-y-5">
                    @csrf

                    <div class="flex items-center justify-between mb-2">
                        <label class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ __('messages.currency') }}</label>
                        <div class="inline-flex items-center bg-gray-100 dark:bg-gray-900 rounded-full p-1">
                            <button type="button" onclick="setCurrency('USD')" id="btn-usd" class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $defaultCurrency === 'USD' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400' }}">USD</button>
                            <button type="button" onclick="setCurrency('CDF')" id="btn-cdf" class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $defaultCurrency === 'CDF' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400' }}">CDF</button>
                        </div>
                        <input type="hidden" name="currency" id="currency-input" value="{{ $defaultCurrency }}">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.email') }}</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="{{ __('messages.reset_email_placeholder') }}"
                            class="w-full px-4 py-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-[#137752] outline-none transition dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.phone') }}</label>
                        <div class="flex border border-gray-200 dark:border-gray-600 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-[#137752] transition">
                            <span class="inline-flex items-center px-4 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-600 font-medium">+243</span>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required placeholder="812 345 678"
                                class="w-full px-4 py-3 bg-white dark:bg-gray-900 outline-none border-none focus:ring-0 dark:text-white">
                        </div>
                    </div>

                    <button type="submit" id="submit-btn" class="w-full bg-[#137752] dark:bg-primary text-white px-6 py-3.5 rounded-lg font-bold text-lg hover:bg-[#0f5a3e] dark:hover:bg-secondary transition mt-2">
                        {{ __('messages.pay_btn') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-gray-50 dark:bg-gray-900 p-6 border-t border-gray-100 dark:border-gray-700 flex justify-end items-center gap-4">
            <svg viewBox="0 0 100 30" class="h-6 w-auto" xmlns="http://www.w3.org/2000/svg"><text x="0" y="22" font-family="Arial, sans-serif" font-weight="bold" font-size="18" fill="#4CAF50">m-pesa</text></svg>
            <svg viewBox="0 0 100 30" class="h-6 w-auto" xmlns="http://www.w3.org/2000/svg"><text x="0" y="20" font-family="Arial, sans-serif" font-weight="bold" font-size="14" fill="#FF6600">Orange</text><text x="0" y="28" font-family="Arial, sans-serif" font-size="10" fill="#FF6600">Money</text></svg>
            <svg viewBox="0 0 100 30" class="h-6 w-auto" xmlns="http://www.w3.org/2000/svg"><text x="0" y="20" font-family="Arial, sans-serif" font-weight="bold" font-size="14" fill="#E31837">airtel</text><text x="0" y="28" font-family="Arial, sans-serif" font-size="10" fill="#E31837">money</text></svg>
            <svg viewBox="0 0 100 30" class="h-6 w-auto" xmlns="http://www.w3.org/2000/svg"><text x="0" y="24" font-family="Arial, sans-serif" font-weight="bold" font-size="22" fill="#1A1F71" font-style="italic">VISA</text></svg>
            <svg viewBox="0 0 100 30" class="h-6 w-auto" xmlns="http://www.w3.org/2000/svg"><circle cx="20" cy="15" r="12" fill="#EB001B"/><circle cx="35" cy="15" r="12" fill="#F79E1B" fill-opacity="0.8"/></svg>
        </div>
    </div>
</div>

<script>
    function setCurrency(currency) {
        document.getElementById('currency-input').value = currency;
        const btnUsd = document.getElementById('btn-usd');
        const btnCdf = document.getElementById('btn-cdf');

        if (currency === 'USD') {
            btnUsd.classList.add('bg-white', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white', 'shadow-sm');
            btnUsd.classList.remove('text-gray-500', 'dark:text-gray-400');
            btnCdf.classList.remove('bg-white', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white', 'shadow-sm');
            btnCdf.classList.add('text-gray-500', 'dark:text-gray-400');
        } else {
            btnCdf.classList.add('bg-white', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white', 'shadow-sm');
            btnCdf.classList.remove('text-gray-500', 'dark:text-gray-400');
            btnUsd.classList.remove('bg-white', 'dark:bg-gray-700', 'text-gray-900', 'dark:text-white', 'shadow-sm');
            btnUsd.classList.add('text-gray-500', 'dark:text-gray-400');
        }
    }
</script>
@endsection