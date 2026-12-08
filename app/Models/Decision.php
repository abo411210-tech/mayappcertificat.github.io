<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Decision extends Model
{
    public const VALIDEE = 'validee';

    public const REJETEE = 'rejetee';

    protected $fillable = ['demande_id', 'agent_id', 'decision', 'motif'];

    /* ---------- Relations ---------- */

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /* ---------- Scopes ---------- */

    public function scopeValidations(Builder $query): Builder
    {
        return $query->where('decision', self::VALIDEE);
    }

    public function scopeRejets(Builder $query): Builder
    {
        return $query->where('decision', self::REJETEE);
    }

    /* ---------- État ---------- */

    public function estValidation(): bool
    {
        return $this->decision === self::VALIDEE;
    }

    public function estRejet(): bool
    {
        return $this->decision === self::REJETEE;
    }
}
