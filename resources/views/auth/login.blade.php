@extends('layouts.app')

@section('title', 'Connexion')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur p-8 rounded-3xl shadow-2xl border border-white dark:border-gray-700">
        <h1 class="text-2xl font-bold text-center text-dark dark:text-white mb-6">Connexion</h1>
        
        @if (session('status'))
            <div class="bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 p-3 rounded-lg mb-4 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 p-3 rounded-lg mb-4 text-sm">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary outline-none dark:text-white">
            </div>
            <div>
                <div class="flex justify-between items-center mb-1">
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Mot de passe</label>
                    <a href="{{ route('password.request') }}" class="text-xs text-primary hover:underline">Oublié ?</a>
                </div>
                <input type="password" name="password" required class="w-full px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary outline-none dark:text-white">
            </div>
            <div class="flex items-center">
                <input type="checkbox" name="remember" id="remember" class="mr-2">
                <label for="remember" class="text-sm text-gray-600 dark:text-gray-300">Se souvenir de moi</label>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-secondary transition">Se connecter</button>
        </form>

        <p class="text-center text-sm text-gray-500 dark:text-gray-400 mt-4">
            Pas encore de compte ? <a href="{{ route('register') }}" class="text-primary font-bold hover:underline">Créer un compte</a>
        </p>
    </div>
</div>
@endsection