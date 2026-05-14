<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 100px 25px; }
        body { font-family: 'Helvetica', sans-serif; color: #334155; line-height: 1.5; }
        .header { position: fixed; top: -80px; left: 0; right: 0; border-bottom: 2px solid #0056A6; padding-bottom: 10px; }
        .footer { position: fixed; bottom: -60px; left: 0; right: 0; text-align: center; font-size: 10px; color: #64748B; }
        .title { text-align: center; color: #1E293B; text-transform: uppercase; margin-top: 20px; }
        .section-title { background-color: #F8FAFC; color: #0056A6; padding: 8px; font-weight: bold; border-left: 4px solid #0056A6; margin: 20px 0 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { text-align: left; background-color: #F1F5F9; width: 30%; padding: 10px; border: 1px solid #E2E8F0; font-size: 12px; }
        td { padding: 10px; border: 1px solid #E2E8F0; font-size: 12px; }
        .photo-grid { width: 100%; }
        .photo-container { width: 48%; display: inline-block; margin: 1%; border: 1px solid #E2E8F0; border-radius: 5px; overflow: hidden; }
        .photo-container img { width: 100%; height: auto; }
    </style>
</head>
<body>
    <div class="header">
        <table style="border: none; margin: 0;">
            <tr>
                <td style="border: none; width: 50%;"><strong style="color: #0056A6; font-size: 20px;">AutoClaim</strong></td>
                <td style="border: none; text-align: right;">Fiche Générée le : {{ date('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Page <span class="pagenum"></span> - Document officiel généré par le système de gestion des sinistres.
    </div>

    <h2 class="title">Fiche Descriptive de Sinistre</h2>
    <p style="text-align: center;">Référence du dossier : <strong>SIN-2026-00{{ $sinistre->id }}</strong></p>

    <div class="section-title">Informations du Bénéficiaire</div>
    <table>
        <tr><th>Nom complet</th><td>{{ $sinistre->client->name }}</td></tr>
        <tr><th>Coordonnées Email</th><td>{{ $sinistre->client->email }}</td></tr>
        <tr><th>Numéro de téléphone</th><td>{{ $sinistre->client->telephone ?? 'Non renseigné' }}</td></tr>
    </table>

    <div class="section-title">Détails de l'Évènement</div>
    <table>
        <tr><th>Type de sinistre</th><td>{{ $sinistre->type_accident ?? '-' }}</td></tr>
        <tr><th>Date de l'accident</th><td>{{ !empty($sinistre->date_accident) ? \Carbon\Carbon::parse($sinistre->date_accident)->format('d/m/Y') : '-' }}</td></tr>
        <tr><th>Localisation</th><td>{{ $sinistre->ville ?? '-' }} ({{ $sinistre->lieu_precis ?? '-' }})</td></tr>
        <tr><th>Description des faits</th><td>{{ $sinistre->description ?? '-' }}</td></tr>
    </table>


    <div class="section-title">Commentaires de l'Agent</div>
    <table>
        <tr><th>Statut actuel</th><td><strong>{{ strtoupper($sinistre->statut) }}</strong></td></tr>
        <tr><th>Observations</th><td>{{ $sinistre->commentaire_agent ?? 'Aucune observation particulière.' }}</td></tr>
    </table>

    @if(!empty($photosData) && count($photosData) > 0)
        <div class="section-title">Album Photos (Preuves visuelles)</div>
        <div class="photo-grid">
            @foreach($photosData as $photoBase64)
                <div class="photo-container">
                    <img src="{{ $photoBase64 }}" alt="Preuve">
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
