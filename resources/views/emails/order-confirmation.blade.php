<!DOCTYPE html>
<html lang="{{ ($mailLocale ?? 'fr') === 'en' ? 'en' : 'fr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $mailLocale = ($mailLocale ?? 'fr') === 'en' ? 'en' : 'fr';

        $isFrench = $mailLocale === 'fr';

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

        $isPaid = $order->isPaid();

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

        $logoPath = public_path('images/logo.png');

        $labelStyle = 'padding: 10px 18px; font-size: 13px; color: #64748b;';

        $valueStyle = 'padding: 10px 18px; font-size: 13px; font-weight: bold; color: #0f172a; word-break: break-word;';
    @endphp

    <title>
        {{ $tr(
            'Confirmation de commande',
            'Order confirmation'
        ) }}
        - {{ $siteName }}
    </title>

</head>

<body style="
    margin: 0;
    padding: 0;
    background-color: #f1f5f9;
    font-family: Arial, Helvetica, sans-serif;
    color: #334155;
    -webkit-text-size-adjust: 100%;
">

    {{-- ============================================
         APERÇU DANS LA BOÎTE DE RÉCEPTION
    ============================================= --}}

    <div style="
        display: none;
        max-height: 0;
        overflow: hidden;
        opacity: 0;
        mso-hide: all;
    ">

        {{ $isPaid
            ? $tr(
                'Votre paiement GESTPHAR est confirmé. Retrouvez votre commande et votre licence.',
                'Your GESTPHAR payment is confirmed. Access your order and license.'
            )
            : $tr(
                'Consultez les informations de votre commande GESTPHAR.',
                'View your GESTPHAR order information.'
            ) }}

    </div>

    <table role="presentation"
           width="100%"
           cellspacing="0"
           cellpadding="0"
           border="0"
           style="background-color: #f1f5f9;">

        <tr>

            <td align="center"
                style="padding: 30px 12px;">

                <table role="presentation"
                       width="100%"
                       cellspacing="0"
                       cellpadding="0"
                       border="0"
                       style="
                           max-width: 600px;
                           background-color: #ffffff;
                           border: 1px solid #e2e8f0;
                           border-radius: 16px;
                           overflow: hidden;
                       ">

                    {{-- BORDURE SUPÉRIEURE --}}

                    <tr>

                        <td style="
                            height: 6px;
                            background-color: #10b981;
                        "></td>

                    </tr>

                    {{-- ====================================
                         IDENTITÉ GESTPHAR
                    ===================================== --}}

                    <tr>

                        <td align="center"
                            style="padding: 30px 25px 20px;">

                            @if(isset($message) && is_readable($logoPath))

                                <img src="{{ $message->embed($logoPath) }}"
                                     alt="GESTPHAR"
                                     width="65"
                                     style="
                                         display: block;
                                         width: 65px;
                                         height: auto;
                                         margin: 0 auto 12px;
                                     ">

                            @endif

                            <div style="
                                font-size: 28px;
                                font-weight: bold;
                                color: #137752;
                                letter-spacing: -1px;
                            ">

                                {{ $siteName }}

                            </div>

                            <p style="
                                margin: 8px 0 0;
                                font-size: 12px;
                                color: #64748b;
                            ">

                                {{ $tr(
                                    'Logiciel de gestion de pharmacie',
                                    'Pharmacy management software'
                                ) }}

                            </p>

                        </td>

                    </tr>

                    {{-- ====================================
                         CONFIRMATION DE PAIEMENT
                    ===================================== --}}

                    <tr>

                        <td align="center"
                            style="padding: 15px 30px 30px;">

                            @if($isPaid)

                                <div style="
                                    display: inline-block;
                                    padding: 10px 18px;
                                    background-color: #d1fae5;
                                    color: #047857;
                                    border-radius: 30px;
                                    font-size: 12px;
                                    font-weight: bold;
                                ">

                                    &#10003;

                                    {{ $tr(
                                        'Paiement confirmé',
                                        'Payment confirmed'
                                    ) }}

                                </div>

                                <h1 style="
                                    font-size: 27px;
                                    line-height: 1.3;
                                    color: #0f172a;
                                    margin: 20px 0 12px;
                                ">

                                    {{ $tr(
                                        'Merci pour votre achat !',
                                        'Thank you for your purchase!'
                                    ) }}

                                </h1>

                                <p style="
                                    font-size: 14px;
                                    line-height: 1.8;
                                    color: #64748b;
                                    margin: 0;
                                ">

                                    {{ $tr(
                                        'Votre paiement a été confirmé. Vous pouvez maintenant accéder à votre commande et retrouver votre licence GESTPHAR.',
                                        'Your payment has been confirmed. You can now access your order and retrieve your GESTPHAR license.'
                                    ) }}

                                </p>

                            @else

                                <div style="
                                    display: inline-block;
                                    padding: 10px 18px;
                                    background-color: #fef3c7;
                                    color: #92400e;
                                    border-radius: 30px;
                                    font-size: 12px;
                                    font-weight: bold;
                                ">

                                    {{ $tr(
                                        'Commande à vérifier',
                                        'Order under review'
                                    ) }}

                                </div>

                                <h1 style="
                                    font-size: 25px;
                                    color: #0f172a;
                                    margin: 20px 0 12px;
                                ">

                                    {{ $tr(
                                        'Votre commande GESTPHAR',
                                        'Your GESTPHAR order'
                                    ) }}

                                </h1>

                                <p style="
                                    font-size: 14px;
                                    line-height: 1.8;
                                    color: #64748b;
                                ">

                                    {{ $tr(
                                        'Consultez le statut de votre commande avant toute nouvelle tentative de paiement.',
                                        'Check your order status before attempting another payment.'
                                    ) }}

                                </p>

                            @endif

                        </td>

                    </tr>

                    {{-- ====================================
                         RÉCAPITULATIF DE COMMANDE
                    ===================================== --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <table role="presentation"
                                   width="100%"
                                   cellspacing="0"
                                   cellpadding="0"
                                   border="0"
                                   style="
                                       background-color: #f8fafc;
                                       border: 1px solid #e2e8f0;
                                       border-radius: 12px;
                                   ">

                                <tr>

                                    <td colspan="2"
                                        style="
                                            padding: 20px 18px 12px;
                                            font-size: 16px;
                                            font-weight: bold;
                                            color: #0f172a;
                                        ">

                                        {{ $tr(
                                            'Récapitulatif de votre achat',
                                            'Your order summary'
                                        ) }}

                                    </td>

                                </tr>

                                {{-- RÉFÉRENCE --}}

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ __('messages.ref', [], $mailLocale) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $order->reference }}

                                    </td>

                                </tr>

                                {{-- PRODUIT --}}

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr('Produit', 'Product') }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $siteName }}

                                    </td>

                                </tr>

                                {{-- DATE --}}

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Date de commande',
                                            'Order date'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $order->created_at?->format(
                                            $isFrench
                                                ? 'd/m/Y'
                                                : 'm/d/Y'
                                        ) }}

                                    </td>

                                </tr>

                                {{-- RÉFÉRENCE DE TRANSACTION --}}

                                @if(filled($order->simplypaye_order_number))

                                    <tr>

                                        <td style="{{ $labelStyle }}">

                                            {{ $tr(
                                                'Référence de transaction',
                                                'Transaction reference'
                                            ) }}

                                        </td>

                                        <td align="right"
                                            style="{{ $valueStyle }}">

                                            {{ $order->simplypaye_order_number }}

                                        </td>

                                    </tr>

                                @endif

                                {{-- DEVISE --}}

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr('Devise', 'Currency') }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $order->currency }}

                                    </td>

                                </tr>

                                {{-- =================================
                                     INFORMATIONS PROMOTIONNELLES
                                ================================== --}}

                                @if($hasPromotion)

                                    <tr>

                                        <td colspan="2"
                                            style="padding: 10px 18px;">

                                            <div style="
                                                background-color: #ecfdf5;
                                                border: 1px solid #a7f3d0;
                                                border-radius: 8px;
                                                padding: 14px;
                                                color: #047857;
                                                font-size: 13px;
                                                font-weight: bold;
                                            ">

                                                {{ $isPaid
                                                    ? $tr(
                                                        'Promotion appliquée',
                                                        'Promotion applied'
                                                    )
                                                    : $tr(
                                                        'Réduction enregistrée',
                                                        'Discount recorded'
                                                    ) }}

                                                : {{ number_format(
                                                    $discountPercentage,
                                                    2,
                                                    $isFrench ? ',' : '.',
                                                    ''
                                                ) }} %

                                            </div>

                                        </td>

                                    </tr>

                                    {{-- PRIX INITIAL --}}

                                    <tr>

                                        <td style="{{ $labelStyle }}">

                                            {{ $tr(
                                                'Prix initial',
                                                'Original price'
                                            ) }}

                                        </td>

                                        <td align="right"
                                            style="
                                                {{ $valueStyle }}
                                                color: #64748b;
                                                text-decoration: line-through;
                                            ">

                                            {{ $formattedOriginal }}
                                            {{ $order->currency }}

                                        </td>

                                    </tr>

                                    {{-- CODE PROMOTIONNEL --}}

                                    <tr>

                                        <td style="{{ $labelStyle }}">

                                            {{ $tr(
                                                'Code promotionnel',
                                                'Promotion code'
                                            ) }}

                                        </td>

                                        <td align="right"
                                            style="
                                                {{ $valueStyle }}
                                                color: #047857;
                                                font-family: monospace;
                                            ">

                                            {{ $order->promotion_code }}

                                        </td>

                                    </tr>

                                    {{-- RÉDUCTION --}}

                                    <tr>

                                        <td style="{{ $labelStyle }}">

                                            {{ $tr(
                                                'Réduction',
                                                'Discount'
                                            ) }}

                                        </td>

                                        <td align="right"
                                            style="
                                                {{ $valueStyle }}
                                                color: #059669;
                                            ">

                                            -{{ $formattedDiscount }}
                                            {{ $order->currency }}

                                        </td>

                                    </tr>

                                @endif

                                {{-- =================================
                                     MONTANT FINAL
                                ================================== --}}

                                <tr>

                                    <td style="
                                        padding: 18px;
                                        border-top: 1px solid #e2e8f0;
                                        font-size: 14px;
                                        font-weight: bold;
                                        color: #137752;
                                    ">

                                        {{ $isPaid
                                            ? $tr(
                                                'Total payé',
                                                'Total paid'
                                            )
                                            : $tr(
                                                'Total de la commande',
                                                'Order total'
                                            ) }}

                                    </td>

                                    <td align="right"
                                        style="
                                            padding: 18px;
                                            border-top: 1px solid #e2e8f0;
                                            font-size: 22px;
                                            font-weight: bold;
                                            color: #137752;
                                        ">

                                        {{ $formattedAmount }}
                                        {{ $order->currency }}

                                    </td>

                                </tr>

                                @if($hasPromotion && $isPaid)

                                    <tr>

                                        <td colspan="2"
                                            align="right"
                                            style="
                                                padding: 0 18px 18px;
                                                color: #059669;
                                                font-size: 12px;
                                                font-weight: bold;
                                            ">

                                            {{ $tr(
                                                'Vous avez économisé',
                                                'You saved'
                                            ) }}

                                            {{ $formattedDiscount }}
                                            {{ $order->currency }}

                                        </td>

                                    </tr>

                                @endif

                            </table>

                        </td>

                    </tr>

                    {{-- ====================================
                         ACCÈS SÉCURISÉ À LA COMMANDE
                    ===================================== --}}

                    <tr>

                        <td align="center"
                            style="padding: 5px 25px 30px;">

                            <h2 style="
                                font-size: 19px;
                                color: #0f172a;
                                margin: 0 0 12px;
                            ">

                                {{ $tr(
                                    'Accéder à votre achat',
                                    'Access your purchase'
                                ) }}

                            </h2>

                            <p style="
                                font-size: 13px;
                                line-height: 1.8;
                                color: #64748b;
                                margin: 0 0 22px;
                            ">

                                {{ $tr(
                                    'Depuis votre commande, vous pourrez consulter son statut et, lorsque votre licence est disponible, télécharger GESTPHAR et récupérer votre reçu PDF.',
                                    'From your order page, you can check its status and, when your license is available, download GESTPHAR and retrieve your PDF receipt.'
                                ) }}

                            </p>

                            @if(!empty($secureOrderUrl))

                                <table role="presentation"
                                       cellspacing="0"
                                       cellpadding="0"
                                       border="0">

                                    <tr>

                                        <td align="center"
                                            bgcolor="#137752"
                                            style="border-radius: 10px;">

                                            <a href="{{ $secureOrderUrl }}"
                                               style="
                                                   display: inline-block;
                                                   padding: 16px 26px;
                                                   color: #ffffff;
                                                   font-size: 15px;
                                                   font-weight: bold;
                                                   text-decoration: none;
                                               ">

                                                {{ $tr(
                                                    'Accéder à ma commande',
                                                    'Access my order'
                                                ) }}

                                            </a>

                                        </td>

                                    </tr>

                                </table>

                                @if(isset($linkExpiresAt))

                                    <p style="
                                        margin: 18px 0 0;
                                        font-size: 11px;
                                        line-height: 1.7;
                                        color: #64748b;
                                    ">

                                        {{ $tr(
                                            'Ce lien est personnel et temporaire.',
                                            'This link is personal and temporary.'
                                        ) }}

                                    </p>

                                    <p style="
                                        font-size: 11px;
                                        color: #64748b;
                                    ">

                                        {{ $tr(
                                            'Date d’expiration :',
                                            'Expiration date:'
                                        ) }}

                                        {{ $linkExpiresAt->format(
                                            $isFrench
                                                ? 'd/m/Y H:i'
                                                : 'm/d/Y H:i'
                                        ) }}

                                    </p>

                                @endif

                            @endif

                            {{-- RÉCUPÉRATION APRÈS EXPIRATION --}}

                            @if(\Illuminate\Support\Facades\Route::has('recovery.index'))

                                <p style="
                                    margin: 20px 0 0;
                                    font-size: 12px;
                                    line-height: 1.8;
                                    color: #64748b;
                                ">

                                    {{ $tr(
                                        'Si votre lien a expiré ou est indisponible, utilisez notre service sécurisé de récupération des achats.',
                                        'If your link has expired or is unavailable, use our secure purchase recovery service.'
                                    ) }}

                                </p>

                                <a href="{{ route('recovery.index') }}"
                                   style="
                                       display: inline-block;
                                       margin-top: 10px;
                                       color: #137752;
                                       font-size: 13px;
                                       font-weight: bold;
                                   ">

                                    {{ $tr(
                                        'Récupérer mes achats',
                                        'Recover my purchases'
                                    ) }}

                                </a>

                            @endif

                        </td>

                    </tr>

                    {{-- ====================================
                         INSTRUCTIONS D'INSTALLATION
                    ===================================== --}}

                    @if($isPaid)

                        <tr>

                            <td style="padding: 0 25px 25px;">

                                <div style="
                                    border-top: 1px solid #e2e8f0;
                                    padding-top: 25px;
                                ">

                                    <h2 style="
                                        font-size: 18px;
                                        color: #0f172a;
                                        margin: 0 0 15px;
                                    ">

                                        {{ $tr(
                                            'Comment démarrer ?',
                                            'Getting started'
                                        ) }}

                                    </h2>

                                    <ol style="
                                        padding-left: 22px;
                                        font-size: 13px;
                                        line-height: 2;
                                        color: #475569;
                                    ">

                                        <li>

                                            {{ $tr(
                                                'Accédez à votre commande depuis le bouton ci-dessus.',
                                                'Access your order using the button above.'
                                            ) }}

                                        </li>

                                        <li>

                                            {{ $tr(
                                                'Téléchargez l’installateur officiel de GESTPHAR.',
                                                'Download the official GESTPHAR installer.'
                                            ) }}

                                        </li>

                                        <li>

                                            {{ $tr(
                                                'Installez le logiciel sur votre ordinateur.',
                                                'Install the software on your computer.'
                                            ) }}

                                        </li>

                                        <li>

                                            {{ $tr(
                                                'Récupérez votre clé de licence depuis votre commande et activez GESTPHAR.',
                                                'Retrieve your license key from your order and activate GESTPHAR.'
                                            ) }}

                                        </li>

                                    </ol>

                                </div>

                            </td>

                        </tr>

                    @endif

                    {{-- ====================================
                         CHANGEMENT DE STATION
                    ===================================== --}}

                    @if($isPaid)

                        <tr>

                            <td style="padding: 0 25px 25px;">

                                <div style="
                                    background-color: #ecfdf5;
                                    border: 1px solid #a7f3d0;
                                    border-radius: 10px;
                                    padding: 20px;
                                ">

                                    <h3 style="
                                        font-size: 15px;
                                        color: #047857;
                                        margin: 0 0 10px;
                                    ">

                                        {{ $tr(
                                            'Vous changez d’ordinateur ?',
                                            'Changing your computer?'
                                        ) }}

                                    </h3>

                                    <p style="
                                        font-size: 13px;
                                        line-height: 1.8;
                                        color: #065f46;
                                        margin: 0 0 12px;
                                    ">

                                        {{ $tr(
                                            'Vous pouvez réinitialiser votre licence selon les conditions prévues ou contacter notre support pour un changement de station autorisé. Aucun nouvel achat n’est nécessaire pour un transfert autorisé.',
                                            'You can reset your license under the applicable conditions or contact our support team for an authorized workstation transfer. No additional purchase is required for an authorized transfer.'
                                        ) }}

                                    </p>

                                    <a href="{{ route('reset.index') }}"
                                       style="
                                           color: #047857;
                                           font-size: 13px;
                                           font-weight: bold;
                                       ">

                                        {{ $tr(
                                            'Réinitialiser ma licence',
                                            'Reset my license'
                                        ) }}

                                    </a>

                                </div>

                            </td>

                        </tr>

                    @endif

                    {{-- ====================================
                         CONSEILS DE SÉCURITÉ
                    ===================================== --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <div style="
                                background-color: #fffbeb;
                                border: 1px solid #fde68a;
                                border-radius: 10px;
                                padding: 20px;
                            ">

                                <h3 style="
                                    font-size: 15px;
                                    color: #92400e;
                                    margin: 0 0 10px;
                                ">

                                    {{ $tr(
                                        'Conseils de sécurité',
                                        'Security recommendations'
                                    ) }}

                                </h3>

                                <ul style="
                                    font-size: 12px;
                                    line-height: 1.9;
                                    color: #92400e;
                                    padding-left: 18px;
                                    margin: 0;
                                ">

                                    <li>

                                        {{ $tr(
                                            'Ne partagez jamais votre clé de licence.',
                                            'Never share your license key.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Ne transférez pas votre lien personnel à un tiers.',
                                            'Do not forward your personal link to anyone.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Téléchargez GESTPHAR uniquement depuis notre site officiel.',
                                            'Download GESTPHAR only from our official website.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Ne communiquez jamais votre mot de passe ni votre code PIN Mobile Money.',
                                            'Never disclose your password or Mobile Money PIN.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Notre équipe ne vous demandera jamais votre code PIN Mobile Money.',
                                            'Our team will never ask for your Mobile Money PIN.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Contactez notre support si vous constatez une activité inhabituelle.',
                                            'Contact our support team if you notice unusual activity.'
                                        ) }}

                                    </li>

                                </ul>

                            </div>

                        </td>

                    </tr>

                    {{-- ====================================
                         ASSISTANCE CLIENT
                    ===================================== --}}

                    <tr>

                        <td align="center"
                            style="padding: 10px 25px 30px;">

                            <h2 style="
                                font-size: 18px;
                                color: #0f172a;
                                margin: 0 0 12px;
                            ">

                                {{ $tr(
                                    'Besoin d’assistance ?',
                                    'Need assistance?'
                                ) }}

                            </h2>

                            <p style="
                                font-size: 13px;
                                line-height: 1.8;
                                color: #64748b;
                            ">

                                {{ $tr(
                                    'Notre équipe est disponible pour vous accompagner dans l’installation, l’activation et l’utilisation de GESTPHAR.',
                                    'Our team is available to assist you with installing, activating and using GESTPHAR.'
                                ) }}

                            </p>

                            @if(\Illuminate\Support\Facades\Route::has('support.index'))

                                <table role="presentation"
                                       cellspacing="0"
                                       cellpadding="0"
                                       border="0"
                                       style="margin: 18px auto;">

                                    <tr>

                                        <td align="center"
                                            bgcolor="#f1f5f9"
                                            style="
                                                border: 1px solid #e2e8f0;
                                                border-radius: 10px;
                                            ">

                                            <a href="{{ route('support.index') }}"
                                               style="
                                                   display: inline-block;
                                                   padding: 13px 22px;
                                                   color: #137752;
                                                   font-size: 13px;
                                                   font-weight: bold;
                                                   text-decoration: none;
                                               ">

                                                {{ $tr(
                                                    'Contacter le support',
                                                    'Contact support'
                                                ) }}

                                            </a>

                                        </td>

                                    </tr>

                                </table>

                            @endif

                            @if(filled($supportEmail))

                                <p style="margin: 8px 0;">

                                    <a href="mailto:{{ $supportEmail }}"
                                       style="
                                           color: #137752;
                                           font-size: 13px;
                                           font-weight: bold;
                                       ">

                                        {{ $supportEmail }}

                                    </a>

                                </p>

                            @endif

                            @if(filled($supportPhone))

                                <p style="
                                    color: #475569;
                                    font-size: 13px;
                                    margin: 8px 0;
                                ">

                                    {{ $supportPhone }}

                                </p>

                            @endif

                        </td>

                    </tr>

                    {{-- ====================================
                         PIED DE PAGE
                    ===================================== --}}

                    <tr>

                        <td align="center"
                            style="
                                padding: 25px;
                                background-color: #0f172a;
                                color: #94a3b8;
                            ">

                            <div style="
                                color: #ffffff;
                                font-size: 20px;
                                font-weight: bold;
                                margin-bottom: 10px;
                            ">

                                {{ $siteName }}

                            </div>

                            <p style="
                                font-size: 12px;
                                line-height: 1.8;
                                margin: 0 0 10px;
                            ">

                                {{ $tr(
                                    'Kinshasa, République démocratique du Congo',
                                    'Kinshasa, Democratic Republic of the Congo'
                                ) }}

                            </p>

                            <a href="{{ route('home') }}"
                               style="
                                   color: #6ee7b7;
                                   font-size: 12px;
                               ">

                                {{ $tr(
                                    'Visiter notre site officiel',
                                    'Visit our official website'
                                ) }}

                            </a>

                            <p style="
                                margin: 20px 0 0;
                                font-size: 11px;
                                line-height: 1.7;
                            ">

                                &copy; {{ date('Y') }} {{ $siteName }}.

                                {{ $tr(
                                    'Tous droits réservés.',
                                    'All rights reserved.'
                                ) }}

                            </p>

                            <p style="
                                font-size: 10px;
                                line-height: 1.7;
                                margin: 10px 0 0;
                            ">

                                {{ $tr(
                                    'Cet e-mail est envoyé automatiquement à la suite de votre commande.',
                                    'This email was automatically sent following your order.'
                                ) }}

                            </p>

                            <p style="
                                font-size: 10px;
                                line-height: 1.7;
                                margin: 10px 0 0;
                                color: #94a3b8;
                            ">

                                {{ $tr(
                                    'Ce message transactionnel concerne votre achat et ne constitue pas une communication commerciale.',
                                    'This transactional message concerns your purchase and is not a marketing communication.'
                                ) }}

                            </p>

                        </td>

                    </tr>

                </table>

            </td>

        </tr>

    </table>

</body>

</html>