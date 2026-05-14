<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport d'Expertise - {{ $sinistre->numero_sinistre }}</title>
    <style>
        @page { margin: 1.5cm; }
        body { font-family: 'Helvetica', sans-serif; font-size: 10px; color: #333; }
        .bg-blue { background-color: #0055a4; color: white; padding: 5px 10px; font-weight: bold; text-transform: uppercase; margin-top: 15px; }
        .info-table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .info-table td { border: 1px solid #ccc; padding: 6px; }
        .label { background: #f2f2f2; font-weight: bold; width: 20%; }
        
        /* Grid de cases à cocher */
        .check-grid { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .check-grid td { border: 1px solid #eee; padding: 4px; width: 25%; }
        .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #000; margin-right: 5px; vertical-align: middle; }
        
        .maquette-box { text-align: center; padding: 10px; border: 1px solid #ccc; margin-top: 10px; }
        .photo-gallery { margin-top: 20px; width: 100%; clear: both; }
.photo-item { 
    width: 45%; 
    margin: 2%; 
    float: left; /* Utiliser float est souvent plus stable avec DomPDF */
    text-align: center; 
}
.photo-item img { 
    max-width: 100%; 
    height: 200px; /* Force une hauteur fixe pour l'uniformité */
    object-fit: cover; 
    border: 1px solid #ddd; 
}
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 8px; border-top: 1px solid #ccc; padding-top: 5px; }
    </style>
</head>
<body>

    <table style="width: 100%;">
        <tr>
            <td style="width: 30%;">
                @if($logoBase64) <img src="{{ $logoBase64 }}" style="width: 120px;"> @endif
            </td>
            <td style="text-align: right;">
                <h2 style="color: #0055a4; margin: 0;">RAPPORT D'EXPERTISE TECHNIQUE</h2>
                <p>N° Sinistre : <strong>{{ $sinistre->id }}</strong></p>
            </td>
        </tr>
    </table>

    <div class="bg-blue">1. Identification</div>
    <table class="info-table">
        <tr>
            <td class="label">Assuré</td>
            <td>{{ optional($sinistre->client)->name ?? '-' }}</td>
            <td class="label">N° Police</td>
            <td><strong>{{ optional($sinistre->client->client)->num_police ?? 'Non renseigné' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Véhicule</td>
            <td>{{ $rapport->marque_modele ?? '-' }}</td>
            <td class="label">Immatriculation</td>
            <td>{{ $rapport->immatriculation ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">N° Châssis</td>
            <td colspan="3">{{ $rapport->vin ?? '-' }}</td>
        </tr>
    </table>

    <div class="bg-blue">2. Examen Technique Détaillé</div>
    <table class="check-grid">
        <tr>
            <td><div class="box"></div> Pare-chocs AV</td>
            <td><div class="box"></div> Optiques AV</td>
            <td><div class="box"></div> Capot moteur</td>
            <td><div class="box"></div> Aile AV D/G</td>
        </tr>
        <tr>
            <td><div class="box"></div> Pare-brise</td>
            <td><div class="box"></div> Rétroviseurs</td>
            <td><div class="box"></div> Portières AV</td>
            <td><div class="box"></div> Portières AR</td>
        </tr>
        <tr>
            <td><div class="box"></div> Pavillon</td>
            <td><div class="box"></div> Bas de caisse</td>
            <td><div class="box"></div> Train AV/AR</td>
            <td><div class="box"></div> Jantes/Pneus</td>
        </tr>
        <tr>
            <td><div class="box"></div> Malle AR</td>
            <td><div class="box"></div> Pare-chocs AR</td>
            <td><div class="box"></div> Feux AR</td>
            <td><div class="box"></div> Radiateurs</td>
        </tr>
    </table>

    <div class="bg-blue">3. Localisation des Dommages (Maquette)</div>
    <div class="maquette-box">
        @if($maquetteBase64)
            <img src="{{ $maquetteBase64 }}" style="max-width: 400px; height: auto;">
        @else
            <p style="color: red; font-weight: bold;">[ IMAGE MAQUETTE NON DISPONIBLE ]</p>
            <p style="font-size: 8px;">Vérifiez le fichier : {{ $rapport->maquette_path }}</p>
        @endif
    </div>

    <div class="bg-blue">4. Galerie Photos</div>
    <div class="photo-gallery">
        @foreach($photosData as $photo)
            <div class="photo-item">
                <img src="{{ $photo }}" style="max-width: 500px; height: auto;">
            </div>
        @endforeach
    </div>

    <div style="page-break-before: always;"></div>
    
    <div class="bg-blue">5. Chiffrage & Conclusion</div>
    <table class="info-table">
        <tr style="font-weight: bold; font-size: 12px;">
            <td class="label">TOTAL ESTIMÉ HT</td>
            <td style="text-align: right; color: #0055a4;">{{ number_format($rapport->total_ht, 2) }} DH</td>
        </tr>
    </table>
    
    <div style="margin-top: 10px; border: 1px solid #ccc; padding: 10px; min-height: 100px;">
        <strong>Observations de l'expert :</strong><br>
        {{ $rapport->commentaires }}
    </div>

    <table style="width: 100%; margin-top: 30px;">
        <tr>
            <td style="text-align: center; width: 50%;">
                <strong>L'Expert</strong><br><br><br>
                {{ $expertName }}
            </td>
            <td style="text-align: center; width: 50%;">
                <strong>Cachet Agence</strong><br><br><br>
                Fait le {{ date('d/m/Y') }}
            </td>
        </tr>
    </table>

    <div class="footer">
        Document confidentiel SANLAM - Généré par {{ $expertName }} (ID: {{ $expertId }})
    </div>

</body>
</html>