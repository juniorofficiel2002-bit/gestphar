<!DOCTYPE html>
<html lang="{{ $mailLocale }}">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    @php

        $tr = fn ($fr, $en) => $isFrench
            ? $fr
            : $en;

        $dateFormat = $isFrench
            ? 'd/m/Y H:i'
            : 'm/d/Y H:i';

        $labelStyle = '
            padding: 10px 18px;
            font-size: 13px;
            color: #64748b;
        ';

        $valueStyle = '
            padding: 10px 18px;
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            word-break: break-word;
        ';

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

    {{-- APERCU DE L'E-MAIL --}}

    <div style="
        display: none;
        max-height: 0;
        overflow: hidden;
        opacity: 0;
        mso-hide: all;
    ">

        {{ $tr(
            'Votre commande GESTPHAR est confirmée. Votre licence est disponible.',
            'Your GESTPHAR order is confirmed. Your license is available.'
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

                    {{-- BORDURE SUPERIEURE --}}

                    <tr>

                        <td style="
                            height: 6px;
                            background-color: #10b981;
                        "></td>

                    </tr>

                    {{-- IDENTITE VISUELLE --}}

                    <tr>

                        <td align="center"
                            style="padding: 32px 25px 20px;">

                            @if(
                                isset($message)
                                && is_readable($logoPath)
                            )

                                <img
                                    src="{{ $message->embed($logoPath) }}"
                                    alt="GESTPHAR"
                                    width="72"
                                    style="
                                        display: block;
                                        width: 72px;
                                        height: auto;
                                        margin: 0 auto 15px;
                                    "
                                >

                            @endif

                            <div style="
                                font-size: 30px;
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

                    {{-- CONFIRMATION --}}

                    <tr>

                        <td align="center"
                            style="padding: 15px 25px 30px;">

                            <div style="
                                display: inline-block;
                                background-color: #d1fae5;
                                color: #047857;
                                padding: 10px 20px;
                                border-radius: 30px;
                                font-size: 12px;
                                font-weight: bold;
                            ">

                                &#10003;

                                {{ $tr(
                                    'COMMANDE CONFIRMÉE',
                                    'ORDER CONFIRMED'
                                ) }}

                            </div>

                            <h1 style="
                                font-size: 27px;
                                color: #0f172a;
                                margin: 20px 0 15px;
                            ">

                                {{ $tr(
                                    'Merci pour votre confiance !',
                                    'Thank you for your trust!'
                                ) }}

                            </h1>

                            <p style="
                                font-size: 14px;
                                color: #334155;
                                line-height: 1.8;
                            ">

                                {{ $tr(
                                    'Bonjour',
                                    'Hello'
                                ) }}

                                @if(filled($customerName))

                                    {{ $customerName }}

                                @endif

                                ,

                            </p>

                            <p style="
                                font-size: 14px;
                                line-height: 1.8;
                                color: #64748b;
                                margin: 0;
                            ">

                                {{ $tr(
                                    'Votre commande a été confirmée. Votre licence GESTPHAR est désormais disponible et vous pouvez procéder à l’installation et à l’activation du logiciel.',
                                    'Your order has been confirmed. Your GESTPHAR license is now available and you can proceed with software installation and activation.'
                                ) }}

                            </p>

                        </td>

                    </tr>

                    {{-- RECAPITULATIF --}}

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
                                            padding: 20px 18px;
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

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Référence',
                                            'Reference'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $orderReference }}

                                    </td>

                                </tr>

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Produit',
                                            'Product'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        GESTPHAR Desktop

                                    </td>

                                </tr>

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Date de commande',
                                            'Order date'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $orderDate?->format(
                                            $dateFormat
                                        ) }}

                                    </td>

                                </tr>

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Date de confirmation',
                                            'Confirmation date'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="{{ $valueStyle }}">

                                        {{ $confirmationDate?->format(
                                            $dateFormat
                                        ) }}

                                    </td>

                                </tr>

                                <tr>

                                    <td style="{{ $labelStyle }}">

                                        {{ $tr(
                                            'Statut',
                                            'Status'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="
                                            {{ $valueStyle }}
                                            color: #047857;
                                        ">

                                        {{ $tr(
                                            'Payée',
                                            'Paid'
                                        ) }}

                                    </td>

                                </tr>

                                {{-- PROMOTIONS --}}

                                @if($hasPromotion)

                                    <tr>

                                        <td colspan="2"
                                            style="padding: 12px 18px;">

                                            <div style="
                                                background-color: #ecfdf5;
                                                border: 1px solid #a7f3d0;
                                                border-radius: 8px;
                                                padding: 14px;
                                                color: #047857;
                                                font-size: 13px;
                                                font-weight: bold;
                                            ">

                                                {{ $tr(
                                                    'Promotion appliquée',
                                                    'Promotion applied'
                                                ) }}

                                                :

                                                {{ number_format(
                                                    $discountPercentage,
                                                    2,
                                                    $isFrench ? ',' : '.',
                                                    ''
                                                ) }} %

                                            </div>

                                        </td>

                                    </tr>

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
                                                text-decoration: line-through;
                                            ">

                                            {{ $formattedOriginal }}

                                        </td>

                                    </tr>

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
                                            ">

                                            {{ $promotionCode }}

                                        </td>

                                    </tr>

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

                                        </td>

                                    </tr>

                                @endif

                                {{-- TOTAL --}}

                                <tr>

                                    <td style="
                                        padding: 20px 18px;
                                        border-top: 1px solid #e2e8f0;
                                        font-size: 15px;
                                        font-weight: bold;
                                        color: #137752;
                                    ">

                                        {{ $tr(
                                            'Montant de votre achat',
                                            'Purchase amount'
                                        ) }}

                                    </td>

                                    <td align="right"
                                        style="
                                            padding: 20px 18px;
                                            border-top: 1px solid #e2e8f0;
                                            font-size: 23px;
                                            font-weight: bold;
                                            color: #137752;
                                        ">

                                        {{ $formattedAmount }}

                                    </td>

                                </tr>

                            </table>

                        </td>

                    </tr>

                    {{-- LICENCE GESTPHAR --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <table role="presentation"
                                   width="100%"
                                   cellspacing="0"
                                   cellpadding="0"
                                   border="0"
                                   style="
                                       background-color: #ecfdf5;
                                       border: 1px solid #a7f3d0;
                                       border-radius: 12px;
                                   ">

                                <tr>

                                    <td align="center"
                                        style="padding: 25px 15px;">

                                        <div style="
                                            font-size: 12px;
                                            font-weight: bold;
                                            color: #047857;
                                            letter-spacing: 1px;
                                        ">

                                            {{ $tr(
                                                'VOTRE CLÉ DE LICENCE',
                                                'YOUR LICENSE KEY'
                                            ) }}

                                        </div>

                                        <div style="
                                            margin: 18px 0;
                                            padding: 20px 10px;
                                            background-color: #ffffff;
                                            border: 1px dashed #10b981;
                                            border-radius: 8px;
                                            font-family: monospace;
                                            font-size: 23px;
                                            font-weight: bold;
                                            color: #065f46;
                                            word-break: break-all;
                                        ">

                                            {{ $licenseKey }}

                                        </div>

                                        <p style="
                                            margin: 0;
                                            font-size: 12px;
                                            line-height: 1.8;
                                            color: #047857;
                                        ">

                                            {{ $tr(
                                                'Conservez cette clé dans un endroit sécurisé. Elle est nécessaire pour activer GESTPHAR Desktop.',
                                                'Keep this key in a secure place. It is required to activate GESTPHAR Desktop.'
                                            ) }}

                                        </p>

                                    </td>

                                </tr>

                            </table>

                        </td>

                    </tr>

                    {{-- FIDELISATION --}}

                    @if($loyaltyPoints > 0)

                        <tr>

                            <td style="padding: 0 25px 25px;">

                                <table role="presentation"
                                       width="100%"
                                       cellspacing="0"
                                       cellpadding="0"
                                       border="0"
                                       style="
                                           background-color: #fffbeb;
                                           border: 1px solid #fde68a;
                                           border-radius: 12px;
                                       ">

                                    <tr>

                                        <td align="center"
                                            style="padding: 22px;">

                                            <div style="
                                                font-size: 13px;
                                                font-weight: bold;
                                                color: #92400e;
                                            ">

                                                {{ $tr(
                                                    'PROGRAMME DE FIDÉLITÉ',
                                                    'LOYALTY PROGRAM'
                                                ) }}

                                            </div>

                                            <div style="
                                                margin: 12px 0;
                                                font-size: 30px;
                                                font-weight: bold;
                                                color: #b45309;
                                            ">

                                                +{{ $loyaltyPoints }}

                                                {{ $tr(
                                                    'points',
                                                    'points'
                                                ) }}

                                            </div>

                                            <p style="
                                                margin: 0;
                                                font-size: 13px;
                                                line-height: 1.8;
                                                color: #92400e;
                                            ">

                                                {{ $tr(
                                                    'Ces points ont été crédités sur votre compte de fidélité.',
                                                    'These points have been credited to your loyalty account.'
                                                ) }}

                                            </p>

                                        </td>

                                    </tr>

                                </table>

                            </td>

                        </tr>

                    @endif

                    {{-- ACCES A LA COMMANDE --}}

                    <tr>

                        <td align="center"
                            style="padding: 10px 25px 30px;">

                            <h2 style="
                                font-size: 19px;
                                color: #0f172a;
                                margin: 0 0 15px;
                            ">

                                {{ $tr(
                                    'Votre logiciel est disponible',
                                    'Your software is available'
                                ) }}

                            </h2>

                            <p style="
                                font-size: 13px;
                                line-height: 1.8;
                                color: #64748b;
                                margin: 0 0 20px;
                            ">

                                {{ $tr(
                                    'Accédez à votre commande pour télécharger GESTPHAR, consulter votre licence et récupérer votre reçu.',
                                    'Access your order to download GESTPHAR, view your license and retrieve your receipt.'
                                ) }}

                            </p>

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
                                               padding: 17px 25px;
                                               color: #ffffff;
                                               font-size: 14px;
                                               font-weight: bold;
                                               text-decoration: none;
                                           ">

                                            {{ $tr(
                                                'ACCÉDER À MON ACHAT',
                                                'ACCESS MY PURCHASE'
                                            ) }}

                                        </a>

                                    </td>

                                </tr>

                            </table>

                            @if($dashboardUrl)

                                <p style="margin: 18px 0;">

                                    <a href="{{ $dashboardUrl }}"
                                       style="
                                           color: #137752;
                                           font-size: 13px;
                                           font-weight: bold;
                                       ">

                                        {{ $tr(
                                            'Accéder à mon espace client',
                                            'Access my customer account'
                                        ) }}

                                    </a>

                                </p>

                            @endif

                            <p style="
                                font-size: 11px;
                                color: #64748b;
                                line-height: 1.7;
                                margin-top: 18px;
                            ">

                                {{ $tr(
                                    'Votre lien est temporaire. Ne le partagez pas.',
                                    'Your link is temporary. Do not share it.'
                                ) }}

                                <br>

                                {{ $tr(
                                    'Expiration :',
                                    'Expires:'
                                ) }}

                                {{ $linkExpiresAt->format(
                                    $dateFormat
                                ) }}

                            </p>

                            @if($recoveryUrl)

                                <p style="
                                    font-size: 12px;
                                    color: #64748b;
                                    line-height: 1.8;
                                ">

                                    {{ $tr(
                                        'Si votre lien a expiré, utilisez le service de récupération des achats.',
                                        'If your link has expired, use the purchase recovery service.'
                                    ) }}

                                </p>

                                <a href="{{ $recoveryUrl }}"
                                   style="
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

                    {{-- INSTALLATION --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <div style="
                                border-top: 1px solid #e2e8f0;
                                padding-top: 22px;
                            ">

                                <h2 style="
                                    font-size: 18px;
                                    color: #0f172a;
                                ">

                                    {{ $tr(
                                        'Installation et activation',
                                        'Installation and activation'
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
                                            'Accédez à votre achat.',
                                            'Access your purchase.'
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
                                            'Lancez GESTPHAR et saisissez votre clé de licence.',
                                            'Launch GESTPHAR and enter your license key.'
                                        ) }}

                                    </li>

                                    <li>

                                        {{ $tr(
                                            'Suivez les instructions d’activation.',
                                            'Follow the activation instructions.'
                                        ) }}

                                    </li>

                                </ol>

                            </div>

                        </td>

                    </tr>

                    {{-- CHANGEMENT DE STATION --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <div style="
                                background-color: #ecfdf5;
                                border: 1px solid #a7f3d0;
                                border-radius: 10px;
                                padding: 20px;
                            ">

                                <h3 style="
                                    margin: 0 0 12px;
                                    color: #047857;
                                    font-size: 15px;
                                ">

                                    {{ $tr(
                                        'Vous changez d’ordinateur ?',
                                        'Changing your computer?'
                                    ) }}

                                </h3>

                                <p style="
                                    color: #065f46;
                                    font-size: 13px;
                                    line-height: 1.8;
                                ">

                                    {{ $tr(
                                        'Vous pouvez réinitialiser votre licence selon les conditions applicables ou contacter notre assistance pour un transfert autorisé.',
                                        'You can reset your license under the applicable conditions or contact our support team for an authorized transfer.'
                                    ) }}

                                </p>

                                @if($resetUrl)

                                    <a href="{{ $resetUrl }}"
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

                                @endif

                            </div>

                        </td>

                    </tr>

                    {{-- SECURITE --}}

                    <tr>

                        <td style="padding: 0 25px 25px;">

                            <div style="
                                background-color: #fffbeb;
                                border: 1px solid #fde68a;
                                border-radius: 10px;
                                padding: 20px;
                            ">

                                <h3 style="
                                    margin: 0 0 12px;
                                    font-size: 15px;
                                    color: #92400e;
                                ">

                                    {{ $tr(
                                        'Conseils de sécurité',
                                        'Security recommendations'
                                    ) }}

                                </h3>

                                <ul style="
                                    padding-left: 18px;
                                    margin: 0;
                                    color: #92400e;
                                    font-size: 12px;
                                    line-height: 1.9;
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
                                            'Ne communiquez jamais votre mot de passe ou votre code PIN Mobile Money.',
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
                                            'Contactez notre assistance en cas d’activité inhabituelle.',
                                            'Contact our support team if you notice unusual activity.'
                                        ) }}

                                    </li>

                                </ul>

                            </div>

                        </td>

                    </tr>

                    {{-- ASSISTANCE CLIENT --}}

                    <tr>

                        <td align="center"
                            style="padding: 10px 25px 30px;">

                            <h2 style="
                                font-size: 19px;
                                color: #0f172a;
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
                                    'Notre équipe vous accompagne dans l’installation, l’activation et l’utilisation de GESTPHAR.',
                                    'Our team can assist you with installing, activating and using GESTPHAR.'
                                ) }}

                            </p>

                            @if($supportUrl)

                                <table role="presentation"
                                       cellspacing="0"
                                       cellpadding="0"
                                       border="0"
                                       style="margin: 20px auto;">

                                    <tr>

                                        <td align="center"
                                            bgcolor="#f1f5f9"
                                            style="
                                                border: 1px solid #e2e8f0;
                                                border-radius: 10px;
                                            ">

                                            <a href="{{ $supportUrl }}"
                                               style="
                                                   display: inline-block;
                                                   padding: 14px 22px;
                                                   color: #137752;
                                                   font-size: 13px;
                                                   font-weight: bold;
                                                   text-decoration: none;
                                               ">

                                                {{ $tr(
                                                    'Contacter l’assistance',
                                                    'Contact support'
                                                ) }}

                                            </a>

                                        </td>

                                    </tr>

                                </table>

                            @endif

                            @if($supportEmail)

                                <p style="margin: 10px 0;">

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
                                    font-size: 13px;
                                    color: #475569;
                                ">

                                    {{ $supportPhone }}

                                </p>

                            @endif

                        </td>

                    </tr>

                    {{-- PIED DE PAGE --}}

                    <tr>

                        <td align="center"
                            style="
                                padding: 28px 25px;
                                background-color: #0f172a;
                                color: #94a3b8;
                            ">

                            <div style="
                                color: #ffffff;
                                font-size: 22px;
                                font-weight: bold;
                            ">

                                {{ $siteName }}

                            </div>

                            <p style="
                                font-size: 12px;
                                line-height: 1.8;
                            ">

                                {{ $tr(
                                    'Kinshasa, République démocratique du Congo',
                                    'Kinshasa, Democratic Republic of the Congo'
                                ) }}

                            </p>

                            @if($homeUrl)

                                <a href="{{ $homeUrl }}"
                                   style="
                                       color: #6ee7b7;
                                       font-size: 12px;
                                   ">

                                    {{ $tr(
                                        'Visiter notre site officiel',
                                        'Visit our official website'
                                    ) }}

                                </a>

                            @endif

                            <p style="
                                margin: 20px 0 0;
                                font-size: 11px;
                                line-height: 1.7;
                            ">

                                &copy; {{ date('Y') }}

                                {{ $siteName }}.

                                {{ $tr(
                                    'Tous droits réservés.',
                                    'All rights reserved.'
                                ) }}

                            </p>

                            <p style="
                                margin: 12px 0 0;
                                font-size: 10px;
                                line-height: 1.8;
                            ">

                                {{ $tr(
                                    'Cet e-mail transactionnel est envoyé automatiquement à la suite de votre commande.',
                                    'This transactional email was automatically sent following your order.'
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