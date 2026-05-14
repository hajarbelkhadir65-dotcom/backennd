<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Récapitulatif Sinistre #{{ $sinistre->id }}</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; }
        .header { text-align: center; margin-bottom: 50px; border-bottom: 2px solid #0056A6; padding-bottom: 20px; }
        .title { color: #0056A6; font-size: 24px; text-transform: uppercase; }
        .section { margin-bottom: 30px; }
        .section-title { font-weight: bold; font-size: 16px; background: #F1F5F9; padding: 10px; border-left: 5px solid #0056A6; }
        .info-group { margin-top: 15px; }
        .label { font-weight: bold; color: #64748B; width: 150px; display: inline-block; }
        .footer { margin-top: 50px; text-align: center; font-size: 12px; color: #94A3B8; }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="title">Récapitulatif de Déclaration</h1>
        <p>Référence : SIN-{{ date('Y') }}-{{ str_pad($sinistre->id, 3, '0', STR_PAD_LEFT) }}</p>
    </div>

    <div class="section">
        <div class="section-title">Informations Générales</div>
        <div class="info-group">
            <p><span class="label">Type d'accident:</span> {{ $sinistre->type_accident }}</p>
            <p><span class="label">Statut actuel:</span> {{ $sinistre->statut }}</p>
            <p><span class="label">Date:</span> {{ \Carbon\Carbon::parse($sinistre->date_accident)->format('d/m/Y') }} à {{ $sinistre->heure_accident }}</p>
            <p><span class="label">Ville:</span> {{ $sinistre->ville }}</p>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Description des faits</div>
        <p style="margin-top: 10px;">{{ $sinistre->description }}</p>
        <p><strong>Lieu précis :</strong> {{ $sinistre->lieu_precis ?? 'Non spécifié' }}</p>
    </div>

    @if(isset($photosData) && count($photosData) > 0)
    <div class="section">
        <div class="section-title">Album Photos (Preuves visuelles)</div>
        <div class="photo-grid">
            @foreach($photosData as $photoBase64)
                <div class="photo-container">
                    <img src="{{ $photoBase64 }}" alt="Photo preuve">
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <style>
        .photo-grid { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 10px; 
            margin-top: 10px; 
        }
        .photo-container { 
            flex: 1 1 45%; 
            border: 1px solid #E2E8F0; 
            border-radius: 5px; 
            overflow: hidden; 
        }
        .photo-container img { 
            width: 100%; 
            height: auto; 
        }
    </style>

    <div class="footer">
        <p>Ce document est une preuve de votre déclaration effectuée sur notre plateforme en ligne.</p>
        <p>Généré le {{ date('d/m/Y H:i') }}</p>
    </div>
    
    </body>
</html>
