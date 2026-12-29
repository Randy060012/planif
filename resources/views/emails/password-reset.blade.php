<!DOCTYPE html>
<html lang="fr">
<body>
    <p>Bonjour {{ $userName }},</p>
    <p>Un nouveau mot de passe a été demandé pour votre compte :</p>
    <p><a href="{{ $url }}">Choisir un nouveau mot de passe</a></p>
    <p>Ce lien ne sert qu’une fois et expire dans {{ $minutes }} minutes. Si le bouton ne fonctionne pas, copiez cette adresse : {{ $url }}</p>
    <p>Si vous n’avez rien demandé, ignorez ce message : votre mot de passe ne change pas.</p>
</body>
</html>
