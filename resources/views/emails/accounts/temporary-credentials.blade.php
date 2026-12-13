<p>Bonjour {{ $name }},</p>

<p>Votre compte ESAG-NDE a été créé. Utilisez les informations suivantes pour vous connecter :</p>

<ul>
    <li>Identifiant : {{ $email }}</li>
    <li>Mot de passe provisoire : {{ $temporaryPassword }}</li>
</ul>

<p>Ce mot de passe expire dans 24 heures. Vous devrez le remplacer lors de votre première connexion.</p>
