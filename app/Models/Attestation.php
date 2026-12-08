<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attestation extends Model
{
    protected $fillable = [
        'demande_id', 'signataire_nom', 'signataire_heberge_nom',
        'signature_hebergeur_path', 'signature_heberge_path',
        'signe_hebergeur_at', 'signe_heberge_at',
        'lieu_signature', 'date_signature', 'lien_parente', 'piece_jointe_id',
    ];

    protected $casts = [
        'date_signature' => 'date',
        'signe_hebergeur_at' => 'datetime',
        'signe_heberge_at' => 'datetime',
    ];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function pieceJointe(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class);
    }
}
