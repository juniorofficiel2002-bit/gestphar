<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu de licence - GESTPHAR</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #333; margin: 0; padding: 40px; }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #137752; padding-bottom: 20px; }
        .logo { font-size: 28px; font-weight: bold; color: #137752; }
        .title { font-size: 24px; font-weight: bold; margin-top: 20px; }
        .info-block { margin-bottom: 30px; }
        .info-block h3 { font-size: 16px; color: #555; margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
        .info-row .label { color: #777; }
        .info-row .value { font-weight: bold; }
        .license-box { background: #f0fdf4; border: 2px dashed #137752; padding: 20px; text-align: center; margin: 30px 0; border-radius: 8px; }
        .license-box .key { font-family: 'Courier New', monospace; font-size: 24px; font-weight: bold; color: #137752; letter-spacing: 2px; }
        .footer { text-align: center; font-size: 12px; color: #999; margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">GESTPHAR</div>
        <div class="title">Reçu de Licence Officiel</div>
    </div>

    <div class="info-block">
        <h3>Informations de la commande</h3>
        <div class="info-row">
            <span class="label">Référence :</span>
            <span class="value">{{ $order->reference }}</span>
        </div>
        <div class="info-row">
            <span class="label">Date :</span>
            <span class="value">{{ $date }}</span>
        </div>
        <div class="info-row">
            <span class="label">Statut :</span>
            <span class="value">{{ strtoupper($order->status) }}</span>
        </div>
    </div>

    <div class="info-block">
        <h3>Informations client</h3>
        <div class="info-row">
            <span class="label">Email :</span>
            <span class="value">{{ $order->email }}</span>
        </div>
        <div class="info-row">
            <span class="label">Téléphone :</span>
            <span class="value">{{ $order->phone }}</span>
        </div>
    </div>

    <div class="info-block">
        <h3>Détails du paiement</h3>
        <div class="info-row">
            <span class="label">Montant :</span>
            <span class="value">{{ number_format($order->amount) }} {{ $order->currency }}</span>
        </div>
    </div>

    @if($license)
    <div class="license-box">
        <div style="font-size: 14px; color: #555; margin-bottom: 10px;">Votre clé de licence :</div>
        <div class="key">{{ $license->license_key }}</div>
        <div style="font-size: 12px; color: #777; margin-top: 10px;">Conservez cette clé précieusement pour activer votre logiciel.</div>
    </div>
    @endif

    <div class="footer">
        GESTPHAR — Kinshasa, RDC<br>
        support@gestphar.com — www.gestphar.com
    </div>
</body>
</html>