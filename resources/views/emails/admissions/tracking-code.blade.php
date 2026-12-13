<p>Bonjour {{ $firstName }},</p>

@if ($verificationUrl)
    <p>Pour confirmer l’adresse e-mail de votre préinscription, ouvrez ce lien dans l’heure :</p>
    <p><a href="{{ $verificationUrl }}">Confirmer mon adresse e-mail</a></p>
    <p>Votre code de suivi est <strong>{{ $code }}</strong>. Il sera utilisable après confirmation de l’adresse.</p>
@else
    <p>Votre nouveau code de suivi est <strong>{{ $code }}</strong>.</p>
    <p>Utilisez-le sur le site ESAG-NDE pour consulter l’état de votre dossier.</p>
@endif

<p>Ne partagez pas ce code : il permet d’accéder aux informations de suivi du dossier.</p>
