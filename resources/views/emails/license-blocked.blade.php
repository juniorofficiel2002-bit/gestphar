<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background: #f7f9fa; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden;">
        <div style="background: #dc2626; color: white; padding: 30px; text-align: center;">
            <h1 style="margin: 0;">🔒 Licence bloquée</h1>
        </div>
        <div style="padding: 30px;">
            <p>Bonjour,</p>
            <p>Votre licence <strong>{{ $license->license_key }}</strong> a été bloquée.</p>
            @if($reason)<p><strong>Raison :</strong> {{ $reason }}</p>@endif
            <p>Cordialement,<br><strong>L'équipe GESTPHAR</strong></p>
        </div>
    </div>
</body>
</html>