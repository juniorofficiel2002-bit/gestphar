@extends('layouts.auth-gestphar')

@section('title', 'Administration')

@section('admin-auth', 'true')

@push('styles')

    @filamentStyles
    @livewireStyles

    <style>

        /* ============================================
           GESTPHAR - CONNEXION ADMINISTRATIVE
        ============================================ */

        .gp-admin-auth {
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
            color: var(--auth-text);
        }

        .gp-admin-auth [x-cloak],
        .gp-admin-auth [hidden] {
            display: none !important;
        }

        /* ============================================
           STRUCTURE FILAMENT
        ============================================ */

        .gp-admin-auth .fi-simple-page,
        .gp-admin-auth .fi-simple-page-content {
            width: 100%;
            max-width: none;
            min-width: 0;
            margin: 0;
            padding: 0;
            background: transparent;
            box-shadow: none;
        }

        .gp-admin-auth .fi-simple-header {
            display: none;
        }

        .gp-admin-auth .fi-sc {
            width: 100%;
            min-width: 0;
        }

        .gp-admin-auth form {
            display: flex;
            flex-direction: column;
            width: 100%;
            gap: 24px;
        }

        /* ============================================
           CHAMPS DU FORMULAIRE
        ============================================ */

        .gp-admin-auth .fi-fo-field {
            width: 100%;
            min-width: 0;
            margin-bottom: 18px;
        }

        .gp-admin-auth .fi-fo-field-label,
        .gp-admin-auth .fi-fo-field-label-content,
        .gp-admin-auth .fi-fo-field-label-text {
            color: var(--auth-text);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
        }

        .gp-admin-auth .fi-fo-field-label {
            margin-bottom: 8px;
        }

        /* ============================================
           CONTENEURS DE SAISIE
        ============================================ */

        .gp-admin-auth .fi-input-wrp {
            display: flex;
            align-items: center;

            width: 100%;
            min-width: 0;
            min-height: 54px;

            padding: 0;

            background: var(--auth-input);

            border: 1px solid var(--auth-border);
            border-radius: 12px;

            box-shadow: none;

            overflow: hidden;

            transition:
                border-color .2s ease,
                box-shadow .2s ease;
        }

        .gp-admin-auth .fi-input-wrp:focus-within {
            border-color: var(--auth-accent);

            box-shadow:
                0 0 0 4px rgba(16, 185, 129, .12);
        }

        .gp-admin-auth .fi-input-wrp-content {
            flex: 1 1 0%;
            width: auto;
            min-width: 0;
        }

        /* ============================================
           CHAMPS DE SAISIE
        ============================================ */

        .gp-admin-auth input[type="email"],
        .gp-admin-auth input[type="password"],
        .gp-admin-auth input[type="text"],
        .gp-admin-auth input[type="number"],
        .gp-admin-auth input[type="tel"] {

            display: block;

            width: 100%;
            max-width: none;
            min-width: 0;

            height: 52px;

            padding: 0 15px;

            background: transparent !important;
            color: var(--auth-text);

            border: none;
            border-radius: 0;

            outline: none;
            box-shadow: none;

            font-family: inherit;
            font-size: 15px;
            font-weight: 400;
            line-height: normal;
        }

        .gp-admin-auth .fi-input:focus {
            outline: none;
            box-shadow: none;
        }

        .gp-admin-auth input::placeholder {
            color: var(--auth-muted);
            opacity: 1;
        }

        /* ============================================
           REMPLISSAGE AUTOMATIQUE
        ============================================ */

        .gp-admin-auth input:-webkit-autofill,
        .gp-admin-auth input:-webkit-autofill:hover,
        .gp-admin-auth input:-webkit-autofill:focus,
        .gp-admin-auth input:-webkit-autofill:active {

            -webkit-box-shadow:
                0 0 0 1000px var(--auth-input) inset !important;

            -webkit-text-fill-color:
                var(--auth-text) !important;

            caret-color: var(--auth-text);

            border-radius: 0;
        }

        /* ============================================
           VISIBILITE DU MOT DE PASSE
        ============================================ */

        .gp-admin-auth .fi-input-wrp-suffix {
            flex: 0 0 auto;

            align-items: center;
            justify-content: flex-end;

            width: auto;

            margin-left: auto;
            padding: 0 8px;

            color: var(--auth-muted);
        }

        .gp-admin-auth .fi-input-wrp-suffix .fi-ac {
            width: auto;
            flex-direction: row;
            gap: 0;
        }

        .gp-admin-auth .fi-icon-btn {
            width: 36px;
            height: 36px;

            padding: 8px;

            background: transparent;
            color: var(--auth-muted);

            border: none;
            border-radius: 8px;

            cursor: pointer;
        }

        .gp-admin-auth .fi-icon-btn:hover {
            color: var(--auth-primary);
        }

        .gp-admin-auth .fi-icon-btn svg {
            width: 20px;
            height: 20px;
        }

        /* ============================================
           SE SOUVENIR DE MOI
        ============================================ */

        .gp-admin-auth input[type="checkbox"] {
            appearance: auto;

            width: 17px;
            height: 17px;

            margin: 0;

            accent-color: #059669;

            flex-shrink: 0;

            cursor: pointer;
        }

        .gp-admin-auth label:has(input[type="checkbox"]) {
            display: inline-flex;
            align-items: center;
            gap: 9px;

            color: var(--auth-text);

            font-size: 13px;
            font-weight: 500;

            cursor: pointer;
        }

        /* ============================================
           BOUTON DE CONNEXION
        ============================================ */

        .gp-admin-auth form button[type="submit"] {

            display: flex;
            align-items: center;
            justify-content: center;

            width: 100%;
            min-height: 54px;

            gap: 10px;

            margin-top: 8px;
            padding: 12px 18px;

            background: #047857;
            color: #ffffff;

            border: 1px solid transparent;
            border-radius: 12px;

            font-family: inherit;
            font-size: 15px;
            font-weight: 700;

            box-shadow:
                0 8px 20px rgba(5, 150, 105, .16);

            cursor: pointer;

            transition:
                background .2s ease,
                box-shadow .2s ease;
        }

        .gp-admin-auth form button[type="submit"]:hover {
            background: #065f46;
        }

        .gp-admin-auth form button[type="submit"]:disabled {
            opacity: .65;
            cursor: wait;
        }

        .gp-admin-auth form button[type="submit"] svg {
            width: 19px;
            height: 19px;
        }

        /* ============================================
           ERREURS DE VALIDATION
        ============================================ */

        .gp-admin-auth .fi-fo-field-error-message,
        .gp-admin-auth .fi-fo-field-error-message-list,
        .gp-admin-auth .fi-fo-field-error-message-list-item {

            margin-top: 6px;

            color: var(--auth-danger);

            font-size: 13px;
            line-height: 1.5;
        }

        .gp-admin-auth .fi-input-wrp:has(
            input[aria-invalid="true"]
        ) {
            border-color: var(--auth-danger);
        }

        /* ============================================
           RESPONSIVE
        ============================================ */

        @media (max-width: 760px) {

            .gp-admin-auth {
                max-width: 100%;
            }

            .gp-admin-auth .fi-fo-field {
                margin-bottom: 16px;
            }

        }

    </style>

@endpush

@section('content')

    @php

        $fr = app()->getLocale() !== 'en';

    @endphp

    <div class="gp-admin-auth">

        <span class="gp-auth-eyebrow">

            {{ $fr
                ? 'Espace administratif'
                : 'Administration area' }}

        </span>

        <h1 class="gp-auth-title">

            {{ $fr
                ? 'Bon retour !'
                : 'Welcome back!' }}

        </h1>

        <p class="gp-auth-subtitle">

            {{ $fr
                ? 'Connectez-vous à votre espace administratif GESTPHAR.'
                : 'Sign in to your GESTPHAR administration area.' }}

        </p>

        {{-- FORMULAIRE NATIF FILAMENT --}}

        {{ $slot }}

    </div>

@endsection

@push('scripts')

    @filamentScripts
    @livewireScripts

@endpush