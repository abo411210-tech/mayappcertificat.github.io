<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalAudit extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'journal_audit';

    protected $fillable = ['user_id', 'action', 'cible_type', 'cible_id', 'adresse_ip', 'user_agent', 'details'];

    protected $casts = ['details' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeAction(Builder $query, string $action): Builder
    {
        return $query->where('action', 'like', "{$action}%");
    }

    public function scopePourCible(Builder $query, Model $cible): Builder
    {
        return $query->where('cible_type', class_basename($cible))
            ->where('cible_id', $cible->getKey());
    }

    /* ---------- Affichage ---------- */

    public function getCibleLibelleAttribute(): ?string
    {
        if (! $this->cible_type) {
            return null;
        }

        return $this->cible_id
            ? "{$this->cible_type} #{$this->cible_id}"
            : $this->cible_type;
    }
}
