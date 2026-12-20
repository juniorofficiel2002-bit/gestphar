<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background: #f7f9fa; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden;">
        <div style="background: #10b981; color: white; padding: 30px; text-align: center;">
            <h1 style="margin: 0;">🎉 Merci pour votre achat !</h1>
        </div>
        <div style="padding: 30px;">
            <p>Bonjour,</p>
            <p>Nous avons reçu votre paiement de <strong>{{ number_format($order->amount) }} {{ $order->currency }}</strong>.</p>
            @if($order->license)
                <div style="background: #1e293b; color: #10b981; padding: 20px; border-radius: 8px; text-align: center; font-family: monospace; font-size: 20px; font-weight: bold; margin: 20px 0;">
                    {{ $order->license->license_key }}
                </div>
            @endif
            <p>Commande : <strong>{{ $order->reference }}</strong></p>
            <p>Cordialement,<br><strong>L'équipe GESTPHAR</strong></p>
        </div>
    </div>
</body>
</html>