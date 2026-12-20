@extends('layouts.app')

@section('title', 'Créer un compte')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-white/95 backdrop-blur p-8 rounded-3xl shadow-2xl border border-white">
        <h1 class="text-2xl font-bold text-center text-dark mb-6">Créer un compte</h1>
        
        @if ($errors->any())
            <div class="bg-red-50 text-red-700 p-3 rounded-lg mb-4 text-sm">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nom complet</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Mot de passe</label>
                <input type="password" name="password" required class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Confirmer le mot de passe</label>
                <input type="password" name="password_confirmation" required class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:ring-2 focus:ring-primary outline-none">
            </div>
            <button type="submit" class="w-full bg-primary text-white py-3 rounded-lg font-bold hover:bg-secondary transition">Créer mon compte</button>
        </form>

        <p class="text-center text-sm text-gray-500 mt-4">
            Déjà un compte ? <a href="{{ route('login') }}" class="text-primary font-bold hover:underline">Se connecter</a>
        </p>
    </div>
</div>
@endsection