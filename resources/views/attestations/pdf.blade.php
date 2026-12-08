<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
    .entete { text-align: center; line-height: 1.5; }
    h1 { text-align: center; text-decoration: underline; margin: 30px 0 8px; font-size: 19px; }
    .sous-titre { text-align: center; font-size: 12px; margin-bottom: 24px; color: #333; }
    td { padding: 4px 6px; vertical-align: top; }
    .declaration { margin: 16px 0; line-height: 1.6; text-align: justify; }
    .signatures { width: 100%; margin-top: 30px; }
    .signatures td { width: 50%; padding-top: 8px; vertical-align: bottom; }
    .cadre-signature { height: 70px; margin-bottom: 6px; }
    .cadre-signature img { max-height: 68px; max-width: 220px; }
    .signature { margin-top: 36px; }
    .mention { margin-top: 40px; font-size: 9px; color: #555; text-align: center; }
</style>
</head>
<body>
<div class="entete">
    <strong>RÉPUBLIQUE ALGÉRIENNE DÉMOCRATIQUE ET POPULAIRE</strong><br>
    Wilaya de {{ $demande->commune->wilaya }} — Commune de {{ $demande->commune->nom_fr }}
</div>

<h1>ATTESTATION D'HÉBERGEMENT</h1>
<p class="sous-titre">Déclaration sur l'honneur de l'hébergeur et de l'hébergé</p>

<p class="declaration">
    Je soussigné(e) <strong>{{ $attestation->signataire_nom }}</strong>@if($demande->hebergeur?->date_naissance), né(e) le
    {{ $demande->hebergeur->date_naissance->format('d/m/Y') }}@endif
    @if($demande->hebergeur?->lieu_naissance) à {{ $demande->hebergeur->lieu_naissance }}@endif,
    titulaire de la pièce d'identité n° {{ $demande->hebergeur?->num_piece_identite ?: 'non renseignée' }}
    @if($demande->hebergeur?->nin), NIN {{ $demande->hebergeur->nin }}@endif,
    demeurant à {{ $demande->hebergeur?->adresse ?: $demande->adresse_residence }},
    atteste sur l'honneur héberger à mon domicile la personne suivante :
</p>

<table>
    <tr><td width="35%">Nom et prénom</td><td><strong>{{ $demande->demandeur->nomComplet() }}</strong></td></tr>
    <tr><td>NIN</td><td>{{ $demande->demandeur->nin ?: 'Non renseigné' }}</td></tr>
    <tr><td>Adresse de résidence</td><td>{{ $demande->adresse_residence }}</td></tr>
    <tr><td>Hébergé(e) depuis le</td><td>{{ optional($demande->date_debut_hebergement)->format('d/m/Y') ?: 'Non renseigné' }}</td></tr>
    @if($attestation->lien_parente)
        <tr><td>Lien de parenté</td><td>{{ $attestation->lien_parente }}</td></tr>
    @endif
</table>

<p class="declaration">
    L'hébergé(e) déclare accepter cet hébergement et certifie l'exactitude des informations le concernant.
</p>

<p class="declaration">
    La présente attestation est établie pour servir et valoir ce que de droit.
</p>

<p class="signature">
    Fait à {{ $attestation->lieu_signature }}, le {{ optional($attestation->date_signature)->format('d/m/Y') }}
</p>

<table class="signatures">
    <tr>
        <td>
            <div class="cadre-signature">
                @if(! empty($signatureHebergeur))
                    <img src="data:image/png;base64,{{ $signatureHebergeur }}" alt="Signature de l'hébergeur">
                @endif
            </div>
            <strong>Signature de l'hébergeur</strong><br>
            {{ $attestation->signataire_nom }}<br>
            <small>Signé en ligne le {{ optional($attestation->signe_hebergeur_at)->format('d/m/Y à H:i') ?: $attestation->date_signature?->format('d/m/Y') }}</small>
        </td>
        <td>
            <div class="cadre-signature">
                @if(! empty($signatureHeberge))
                    <img src="data:image/png;base64,{{ $signatureHeberge }}" alt="Signature de l'hébergé">
                @endif
            </div>
            <strong>Signature de l'hébergé(e)</strong><br>
            {{ $attestation->signataire_heberge_nom ?: $demande->demandeur->nomComplet() }}<br>
            <small>Signé en ligne le {{ optional($attestation->signe_heberge_at)->format('d/m/Y à H:i') ?: $attestation->date_signature?->format('d/m/Y') }}</small>
        </td>
    </tr>
</table>

<p class="mention">
    Formulaire renseigné par l'hébergé(e) dans l'application — signatures électroniques apposées en ligne, document généré automatiquement.
</p>
</body>
</html>
