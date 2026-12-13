<p>Bonjour {{ $firstName }},</p>

<p>Le statut de votre dossier de préinscription est maintenant : <strong>{{ $statusLabel }}</strong>.</p>

@if ($publicMessage)
    <p>{{ $publicMessage }}</p>
@endif

<p>Connectez-vous au suivi des admissions sur le site ESAG-NDE avec votre code de suivi.</p>
