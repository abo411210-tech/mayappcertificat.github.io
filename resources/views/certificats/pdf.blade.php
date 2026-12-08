<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
    .entete { text-align: center; line-height: 1.45; padding-bottom: 4px; }
    .entete .republique {
        font-family: "DejaVu Serif", serif;
        font-size: 15px;
        font-weight: bold;
        letter-spacing: 0.6px;
        text-transform: uppercase;
    }
    .entete .ministere {
        font-family: "DejaVu Serif", serif;
        font-size: 11px;
        margin-top: 4px;
    }
    .entete .collectivite {
        font-family: "DejaVu Serif", serif;
        font-size: 12px;
        font-weight: bold;
        margin-top: 2px;
    }
    h1 { text-align: center; text-decoration: underline; margin: 28px 0 18px; font-size: 19px; }
    td { padding: 4px 6px; vertical-align: top; }
    .pied { margin-top: 40px; width: 100%; }
</style>
</head>
<body>
<div class="entete">
    <div class="republique">RÉPUBLIQUE ALGÉRIENNE DÉMOCRATIQUE ET POPULAIRE</div>
    <div class="ministere">Ministère de l'Intérieur</div>
    <div class="collectivite">Wilaya de {{ $demande->commune->wilaya }} — Commune de {{ $demande->commune->nom_fr }}</div>
</div>

<h1>CERTIFICAT DE RÉSIDENCE (HÉBERGEMENT)</h1>
<p style="text-align:center">N° {{ $numero }}</p>

<p>Le Président de l'Assemblée Populaire Communale de {{ $demande->commune->nom_fr }} certifie que :</p>

<table>
    <tr><td width="35%">Nom et prénom</td><td><strong>{{ $demande->demandeur->nomComplet() }}</strong></td></tr>
    <tr><td>Né(e) le</td><td>
        @if($demande->demandeur->date_naissance || $demande->demandeur->lieu_naissance)
            {{ optional($demande->demandeur->date_naissance)->format('d/m/Y') }}@if($demande->demandeur->lieu_naissance) à {{ $demande->demandeur->lieu_naissance }}@endif
        @else
            Non renseigné
        @endif
    </td></tr>
    <tr><td>Réside à</td><td>{{ $demande->adresse_residence }}</td></tr>
    <tr><td>Depuis le</td><td>{{ $demande->date_debut_hebergement->format('d/m/Y') }}</td></tr>
    <tr><td>Hébergé(e) par</td><td>{{ $demande->hebergeur->prenom }} {{ $demande->hebergeur->nom }}
        (pièce n° {{ $demande->hebergeur->num_piece_identite }})</td></tr>
</table>

<p>Le présent certificat est délivré à l'intéressé(e) pour servir et valoir ce que de droit.</p>

<table class="pied">
    <tr>
        <td style="vertical-align:bottom; width:42%">
            <img src="data:image/png;base64,{{ $qr }}" width="110" height="110"><br>
            <small>Vérification en ligne : scannez le QR code</small>
        </td>
        <td style="text-align:right; width:58%">
            Fait à {{ $demande->commune->nom_fr }}, le {{ $date->format('d/m/Y') }}<br><br>
            Le Président de l'Assemblée Populaire Communale
            <table style="width:100%; margin-top:8px;">
                <tr>
                    <td style="text-align:right; vertical-align:middle; padding:0 2px 0 0;">
                        @if(! empty($signature))
                            <img src="data:image/png;base64,{{ $signature }}" alt="Signature du signataire" style="height:52px;">
                        @endif
                    </td>
                    <td style="width:1%; text-align:left; vertical-align:middle; padding:0;">
                        @if(! empty($cachet))
                            <img src="data:image/png;base64,{{ $cachet }}" alt="Cachet de l'Assemblée Populaire Communale" style="height:100px;">
                        @endif
                    </td>
                </tr>
            </table>
            <small>Signé électroniquement le {{ $date->format('d/m/Y à H:i') }}</small>
        </td>
    </tr>
</table>
</body>
</html>
