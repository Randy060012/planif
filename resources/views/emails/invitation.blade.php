<!DOCTYPE html>
<html lang="fr">
<body>
    <p>Bonjour {{ $userName }},</p>
    <p>Vous êtes invité à utiliser le planning de {{ $businessName }}. Choisissez votre mot de passe pour activer votre compte :</p>
    <p><a href="{{ $url }}">Activer mon compte</a></p>
    <p>Ce lien ne sert qu’une fois et expire dans {{ $hours }} heures. Si le bouton ne fonctionne pas, copiez cette adresse : {{ $url }}</p>
    <p>Si vous n’attendiez pas ce message, ignorez-le.</p>
</body>
</html>
