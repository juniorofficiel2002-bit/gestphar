@extends('layouts.app')

@section('title', 'Confirmation de commande')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-16 text-center">
    <div class="bg-white/95 backdrop-blur p-10 rounded-3xl shadow-2xl border border-white">
        
        <div class="w-20 h-20 {{ $order->isPaid() ? 'bg-green-100' : 'bg-blue-100' }} rounded-full flex items-center justify-center mx-auto mb-6">
            @if($order->isPaid())
                <svg class="w-10 h-10 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            @else
                <svg class="w-10 h-10 text-blue-500 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
            @endif
        </div>

        <h1 class="text-3xl font-bold text-gray-900 mb-2">
            {{ $order->isPaid() ? 'Paiement confirmé !' : 'En attente de paiement...' }}
        </h1>
        <p class="text-gray-600 mb-8">
            Commande <strong>{{ $order->reference }}</strong><br>
            Statut : <span class="font-bold uppercase {{ $order->isPaid() ? 'text-primary' : 'text-orange-500' }}">{{ $order->status }}</span>
        </p>

        @if($order->isPaid() && $order->license)
            <div class="bg-green-50 border border-green-200 rounded-xl p-6 mb-8 text-left">
                <h3 class="font-bold text-green-800 mb-2">Votre clé de licence :</h3>
                <div class="bg-gray-900 text-green-400 font-mono text-xl font-bold p-4 rounded-lg tracking-wider text-center">{{ $order->license->license_key }}</div>
                <p class="text-xs text-green-700 mt-3">⚠️ Conservez cette clé précieusement.</p>
            </div>
            <a href="{{ route('download.show', $order->reference) }}" class="block w-full bg-primary text-white text-center py-4 rounded-xl font-bold hover:bg-secondary transition mb-4">⬇️ Télécharger GESTPHAR</a>
        @elseif(!$order->isPaid())
            <div class="bg-orange-50 text-orange-800 p-4 rounded-lg text-sm mb-8">
                <p>⏳ Si vous avez déjà validé le paiement sur votre téléphone, veuillez patienter quelques instants.</p>
            </div>
            <script>setTimeout(function(){ window.location.reload(); }, 5000);</script>
        @endif

        <a href="{{ route('home') }}" class="text-primary font-bold hover:underline mt-4 block">← Retour à l'accueil</a>
    </div>
</div>
@endsection