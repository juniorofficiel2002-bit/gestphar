<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>

    <meta charset="UTF-8">

    @php
        $isFrench = app()->getLocale() !== 'en';

        $tr = fn ($fr, $en) => $isFrench ? $fr : $en;

        $siteName = \App\Models\Setting::get(
            'site_name',
            'GESTPHAR'
        );

        $supportEmail = \App\Models\Setting::get(
            'support_email',
            'support@gestphar.com'
        );

        $supportPhone = \App\Models\Setting::get(
            'support_phone',
            ''
        );

        $licenseTitle = \App\Models\Setting::localized(
            'checkout_license_title',
            __('messages.checkout_license_title')
        );

        $logoPath = public_path('images/logo.png');

        $logoData = is_readable($logoPath)
            ? 'data:image/png;base64,' . base64_encode(
                file_get_contents($logoPath)
            )
            : null;

        $isPaid = $order->isPaid();

        $license = $license ?? $order->license;

        $statusLabel = match ($order->status) {
            'paid' => $tr('Payé', 'Paid'),
            'pending' => $tr('En attente', 'Pending'),
            'failed' => $tr('Échoué', 'Failed'),
            'blocked' => $tr('Bloqué', 'Blocked'),
            default => $tr('Non confirmé', 'Unconfirmed'),
        };

        $hasPromotion = $order->hasPromotion();

        $originalAmount = $order->original_amount
            ?? $order->amount;

        $discountAmount = $order->discount_amount ?? 0;

        $discountPercentage = $order->getDiscountPercentage();

        $formatAmount = function ($amount) use ($isFrench, $order) {

            $decimals = $order->currency === 'USD'
                || floor((float) $amount) !== (float) $amount
                    ? 2
                    : 0;

            return number_format(
                (float) $amount,
                $decimals,
                $isFrench ? ',' : '.',
                $isFrench ? ' ' : ','
            );
        };

        $formattedAmount = $formatAmount($order->amount);

        $formattedOriginal = $formatAmount($originalAmount);

        $formattedDiscount = $formatAmount($discountAmount);

        $licenseAvailable = $isPaid
            && $license
            && $license->is_active
            && !$license->isMachineBlocked();

        $issueDate = $date ?? now()->format(
            $isFrench ? 'd/m/Y H:i' : 'm/d/Y H:i'
        );
    @endphp

    <title>

        {{ $isPaid
            ? $tr('Reçu de paiement', 'Payment receipt')
            : $tr('Récapitulatif de commande', 'Order summary') }}

        - {{ $siteName }}

    </title>

    <style>

        @page {
            size: A4;
            margin: 32px 38px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.5;
            color: #334155;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .top-accent {
            height: 6px;
            background: #10b981;
            margin-bottom: 20px;
        }

        .header {
            padding-bottom: 18px;
            border-bottom: 1px solid #e2e8f0;
        }

        .logo {
            width: 58px;
            height: auto;
        }

        .brand {
            color: #137752;
            font-size: 25px;
            font-weight: bold;
            letter-spacing: -1px;
        }

        .brand-description {
            font-size: 10px;
            color: #64748b;
        }

        .document-label {
            text-align: right;
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .reference {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
            word-wrap: break-word;
        }

        .title {
            font-size: 24px;
            font-weight: bold;
            color: #0f172a;
            margin: 20px 0 5px;
        }

        .subtitle {
            color: #64748b;
            font-size: 10px;
            margin-bottom: 15px;
        }

        .status {
            display: inline-block;
            padding: 5px 13px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: bold;
        }

        .status-paid {
            color: #047857;
            background: #d1fae5;
        }

        .status-other {
            color: #92400e;
            background: #fef3c7;
        }

        .status-blocked {
            color: #b91c1c;
            background: #fee2e2;
        }

        .section {
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #137752;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-table td {
            padding: 5px 0;
            vertical-align: top;
        }

        .label {
            color: #64748b;
            width: 42%;
        }

        .value {
            color: #0f172a;
            font-weight: bold;
            text-align: right;
            word-wrap: break-word;
        }

        .product-table {
            border: 1px solid #e2e8f0;
            margin-top: 10px;
        }

        .product-table th {
            background: #f1f5f9;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            color: #475569;
        }

        .product-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .product-name {
            font-weight: bold;
            color: #0f172a;
        }

        .text-right {
            text-align: right !important;
        }

        .promotion-box {
            margin-top: 12px;
            padding: 12px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            page-break-inside: avoid;
        }

        .promotion-title {
            font-size: 11px;
            font-weight: bold;
            color: #166534;
            margin-bottom: 8px;
        }

        .promotion-code {
            color: #047857;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 10px;
            font-weight: bold;
        }

        .promotion-table td {
            padding: 4px 0;
        }

        .discount-value {
            color: #059669;
            font-weight: bold;
            text-align: right;
        }

        .amount-summary {
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .amount-summary td {
            padding: 6px 0;
        }

        .amount-label {
            color: #64748b;
            font-size: 10px;
        }

        .amount-value {
            color: #0f172a;
            font-weight: bold;
            text-align: right;
        }

        .total-box {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 14px;
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .total-label {
            font-size: 12px;
            font-weight: bold;
            color: #047857;
        }

        .total-amount {
            font-size: 22px;
            font-weight: bold;
            color: #137752;
            text-align: right;
        }

        .savings {
            color: #047857;
            font-size: 10px;
            text-align: right;
            font-weight: bold;
            margin-top: 8px;
        }

        .license-box {
            margin-top: 18px;
            padding: 14px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            text-align: center;
            page-break-inside: avoid;
        }

        .license-title {
            font-size: 11px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 10px;
        }

        .license-key {
            background: #0f172a;
            color: #6ee7b7;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 12px;
            word-wrap: break-word;
        }

        .license-note {
            font-size: 9px;
            color: #64748b;
            margin-top: 10px;
        }

        .notice {
            margin-top: 16px;
            padding: 12px;
            border: 1px solid #fde68a;
            background: #fffbeb;
            color: #92400e;
            font-size: 10px;
            page-break-inside: avoid;
        }

        .notice-danger {
            border-color: #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        .thank-you {
            margin-top: 18px;
            text-align: center;
            color: #137752;
            font-weight: bold;
            font-size: 11px;
        }

        .footer {
            margin-top: 20px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            color: #64748b;
            font-size: 9px;
            page-break-inside: avoid;
        }

        .footer-brand {
            color: #137752;
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 5px;
        }

    </style>

</head>

<body>

    <div class="top-accent"></div>

    {{-- ============================================
         EN-TÊTE DU DOCUMENT
    ============================================= --}}

    <div class="header">

        <table>

            <tr>

                @if($logoData)

                    <td style="width: 70px; vertical-align: middle;">

                        <img src="{{ $logoData }}"
                             alt="GESTPHAR"
                             class="logo">

                    </td>

                @endif

                <td style="vertical-align: middle;">

                    <div class="brand">

                        {{ $siteName }}

                    </div>

                    <div class="brand-description">

                        {{ $tr(
                            'Logiciel de gestion de pharmacie',
                            'Pharmacy management software'
                        ) }}

                    </div>

                </td>

                <td style="vertical-align: middle; width: 40%;">

                    <div class="document-label">

                        {{ $tr(
                            'Référence du document',
                            'Document reference'
                        ) }}

                    </div>

                    <div class="reference text-right">

                        {{ $order->reference }}

                    </div>

                </td>

            </tr>

        </table>

    </div>

    {{-- ============================================
         TITRE ET STATUT
    ============================================= --}}

    <div class="title">

        {{ $isPaid
            ? $tr('Reçu de paiement', 'Payment receipt')
            : $tr('Récapitulatif de commande', 'Order summary') }}

    </div>

    <div class="subtitle">

        {{ $tr(
            'Licence du logiciel de gestion GESTPHAR',
            'GESTPHAR software license'
        ) }}

    </div>

    <div class="status
        {{ $isPaid
            ? 'status-paid'
            : (in_array($order->status, ['blocked', 'failed'], true)
                ? 'status-blocked'
                : 'status-other') }}">

        {{ $statusLabel }}

    </div>

    {{-- ============================================
         INFORMATIONS DE LA COMMANDE
    ============================================= --}}

    <div class="section">

        <div class="section-title">

            {{ $tr(
                'INFORMATIONS DE LA COMMANDE',
                'ORDER INFORMATION'
            ) }}

        </div>

        <table class="info-table">

            <tr>

                <td class="label">

                    {{ $tr(
                        'Référence de commande',
                        'Order reference'
                    ) }}

                </td>

                <td class="value">

                    {{ $order->reference }}

                </td>

            </tr>

            <tr>

                <td class="label">

                    {{ $tr(
                        'Date de commande',
                        'Order date'
                    ) }}

                </td>

                <td class="value">

                    {{ $order->created_at?->format(
                        $isFrench
                            ? 'd/m/Y H:i'
                            : 'm/d/Y H:i'
                    ) }}

                </td>

            </tr>

            <tr>

                <td class="label">

                    {{ $tr(
                        'Date d’émission',
                        'Issue date'
                    ) }}

                </td>

                <td class="value">

                    {{ $issueDate }}

                </td>

            </tr>

            <tr>

                <td class="label">

                    {{ $tr(
                        'Statut de la commande',
                        'Order status'
                    ) }}

                </td>

                <td class="value">

                    {{ $statusLabel }}

                </td>

            </tr>

            @if(filled($order->simplypaye_order_number))

                <tr>

                    <td class="label">

                        {{ $tr(
                            'Référence de transaction',
                            'Transaction reference'
                        ) }}

                    </td>

                    <td class="value">

                        {{ $order->simplypaye_order_number }}

                    </td>

                </tr>

            @endif

            <tr>

                <td class="label">

                    {{ $tr(
                        'Devise',
                        'Currency'
                    ) }}

                </td>

                <td class="value">

                    {{ $order->currency }}

                </td>

            </tr>

        </table>

    </div>

    {{-- ============================================
         INFORMATIONS DU CLIENT
    ============================================= --}}

    <div class="section">

        <div class="section-title">

            {{ $tr(
                'INFORMATIONS DU CLIENT',
                'CUSTOMER INFORMATION'
            ) }}

        </div>

        <table class="info-table">

            <tr>

                <td class="label">

                    {{ __('messages.email') }}

                </td>

                <td class="value">

                    {{ $order->email }}

                </td>

            </tr>

            <tr>

                <td class="label">

                    {{ __('messages.phone') }}

                </td>

                <td class="value">

                    {{ $order->phone }}

                </td>

            </tr>

        </table>

    </div>

    {{-- ============================================
         DÉTAILS DU PRODUIT
    ============================================= --}}

    <div class="section">

        <div class="section-title">

            {{ $tr(
                'DÉTAILS DE L’ACHAT',
                'PURCHASE DETAILS'
            ) }}

        </div>

        <table class="product-table">

            <thead>

                <tr>

                    <th>

                        Description

                    </th>

                    <th class="text-right">

                        {{ $tr('Quantité', 'Quantity') }}

                    </th>

                    <th class="text-right">

                        {{ $tr(
                            'Prix unitaire',
                            'Unit price'
                        ) }}

                    </th>

                </tr>

            </thead>

            <tbody>

                <tr>

                    <td class="product-name">

                        {{ $siteName }} — {{ $licenseTitle }}

                    </td>

                    <td class="text-right">

                        1

                    </td>

                    <td class="text-right">

                        {{ $hasPromotion
                            ? $formattedOriginal
                            : $formattedAmount }}

                        {{ $order->currency }}

                    </td>

                </tr>

            </tbody>

        </table>

        {{-- ========================================
             INFORMATIONS PROMOTIONNELLES
        ========================================= --}}

        @if($hasPromotion)

            <div class="promotion-box">

                <div class="promotion-title">

                    {{ $isPaid
                        ? $tr(
                            'PROMOTION APPLIQUÉE',
                            'PROMOTION APPLIED'
                        )
                        : $tr(
                            'RÉDUCTION ENREGISTRÉE',
                            'DISCOUNT RECORDED'
                        ) }}

                </div>

                <table class="promotion-table">

                    <tr>

                        <td class="label">

                            {{ $tr(
                                'Code promotionnel',
                                'Promotion code'
                            ) }}

                        </td>

                        <td class="text-right promotion-code">

                            {{ $order->promotion_code }}

                        </td>

                    </tr>

                    <tr>

                        <td class="label">

                            {{ $tr(
                                'Pourcentage de réduction',
                                'Discount percentage'
                            ) }}

                        </td>

                        <td class="discount-value">

                            {{ number_format(
                                $discountPercentage,
                                2,
                                $isFrench ? ',' : '.',
                                ''
                            ) }} %

                        </td>

                    </tr>

                </table>

            </div>

        @endif

        {{-- ========================================
             RÉCAPITULATIF FINANCIER
        ========================================= --}}

        <table class="amount-summary">

            <tr>

                <td class="amount-label">

                    {{ $tr(
                        'Sous-total',
                        'Subtotal'
                    ) }}

                </td>

                <td class="amount-value">

                    {{ $hasPromotion
                        ? $formattedOriginal
                        : $formattedAmount }}

                    {{ $order->currency }}

                </td>

            </tr>

            @if($hasPromotion)

                <tr>

                    <td class="amount-label">

                        {{ $tr(
                            'Réduction promotionnelle',
                            'Promotional discount'
                        ) }}

                    </td>

                    <td class="discount-value">

                        -{{ $formattedDiscount }}
                        {{ $order->currency }}

                    </td>

                </tr>

            @endif

        </table>

        {{-- ========================================
             MONTANT TOTAL
        ========================================= --}}

        <div class="total-box">

            <table>

                <tr>

                    <td class="total-label">

                        {{ $isPaid
                            ? $tr(
                                'TOTAL PAYÉ',
                                'TOTAL PAID'
                            )
                            : $tr(
                                'TOTAL DE LA COMMANDE',
                                'ORDER TOTAL'
                            ) }}

                    </td>

                    <td class="total-amount">

                        {{ $formattedAmount }}
                        {{ $order->currency }}

                    </td>

                </tr>

            </table>

        </div>

        @if($hasPromotion && $isPaid)

            <div class="savings">

                {{ $tr(
                    'Économie réalisée :',
                    'Total savings:'
                ) }}

                {{ $formattedDiscount }}
                {{ $order->currency }}

            </div>

        @endif

    </div>

    {{-- ============================================
         CLÉ DE LICENCE
    ============================================= --}}

    @if($licenseAvailable)

        <div class="license-box">

            <div class="license-title">

                {{ $tr(
                    'VOTRE CLÉ DE LICENCE',
                    'YOUR LICENSE KEY'
                ) }}

            </div>

            <div class="license-key">

                {{ $license->license_key }}

            </div>

            <div class="license-note">

                {{ $tr(
                    'Conservez cette clé dans un endroit sécurisé. Elle est nécessaire pour activer votre logiciel GESTPHAR. Ne la communiquez pas à une personne non autorisée.',
                    'Keep this key in a safe place. It is required to activate your GESTPHAR software. Do not share it with unauthorized persons.'
                ) }}

            </div>

        </div>

    @elseif($isPaid && $license)

        <div class="notice notice-danger">

            <strong>

                {{ $tr(
                    'Accès à la licence suspendu',
                    'License access suspended'
                ) }}

            </strong>

            <br>

            {{ $tr(
                'Votre paiement est confirmé, mais votre licence ou votre station est actuellement bloquée. Contactez le support GESTPHAR.',
                'Your payment is confirmed, but your license or workstation is currently blocked. Contact GESTPHAR support.'
            ) }}

        </div>

    @elseif($isPaid)

        <div class="notice">

            <strong>

                {{ $tr(
                    'Licence en préparation',
                    'License being prepared'
                ) }}

            </strong>

            <br>

            {{ $tr(
                'Votre paiement est confirmé. Contactez le support si votre clé de licence reste indisponible.',
                'Your payment is confirmed. Contact support if your license key remains unavailable.'
            ) }}

        </div>

    @endif

    {{-- ============================================
         COMMANDE NON CONFIRMÉE
    ============================================= --}}

    @unless($isPaid)

        <div class="notice">

            {{ $tr(
                'Ce document est un récapitulatif de commande et ne constitue pas une preuve de paiement confirmé.',
                'This document is an order summary and does not constitute proof of confirmed payment.'
            ) }}

        </div>

    @endunless

    {{-- ============================================
         REMERCIEMENTS
    ============================================= --}}

    @if($isPaid)

        <div class="thank-you">

            {{ $tr(
                'Merci pour votre confiance en GESTPHAR.',
                'Thank you for choosing GESTPHAR.'
            ) }}

        </div>

    @endif

    {{-- ============================================
         PIED DE PAGE
    ============================================= --}}

    <div class="footer">

        <div class="footer-brand">

            {{ $siteName }}

        </div>

        <div>

            {{ $tr(
                'Kinshasa, République démocratique du Congo',
                'Kinshasa, Democratic Republic of the Congo'
            ) }}

        </div>

        @if(filled($supportEmail))

            <div>

                {{ $supportEmail }}

            </div>

        @endif

        @if(filled($supportPhone))

            <div>

                {{ $supportPhone }}

            </div>

        @endif

        <div style="margin-top: 10px;">

            {{ $tr(
                'Document généré électroniquement.',
                'Electronically generated document.'
            ) }}

        </div>

        <div>

            &copy; {{ date('Y') }} {{ $siteName }}.

            {{ $tr(
                'Tous droits réservés.',
                'All rights reserved.'
            ) }}

        </div>

    </div>

</body>

</html>