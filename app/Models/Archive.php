<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Archive extends Model
{
    use HasFactory;

    /**
     * Disque utilisé pour stocker les archives (privé).
     * `local` pointe sur storage/app/private (voir config/filesystems.php).
     */
    public const DISK = 'local';

    protected $fillable = [
        'demande_id',
        'chemin_archive',
        'hash_sha256',
        'archivee_at',
        'purge_prevue_le',
    ];

    protected $casts = [
        'archivee_at' => 'datetime',
        'purge_prevue_le' => 'date',
    ];

    /* ---------- Relations ---------- */

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    /* ---------- Scopes ---------- */

    /** Archives dont la date de purge est atteinte. */
    public function scopeAPurger($query)
    {
        return $query->whereNotNull('purge_prevue_le')
            ->whereDate('purge_prevue_le', '<=', now());
    }

    /** Alias lisible du scope de purge. */
    public function scopePurgeables($query)
    {
        return $this->scopeAPurger($query);
    }

    public function estPurgeable(): bool
    {
        return $this->purge_prevue_le !== null
            && $this->purge_prevue_le->lte(today());
    }

    /* ---------- Intégrité ---------- */

    public function fichierExiste(): bool
    {
        return Storage::disk(self::DISK)->exists($this->chemin_archive);
    }

    /** Vérifie que le fichier n'a pas été modifié depuis l'archivage. */
    public function integre(): bool
    {
        if (! $this->fichierExiste()) {
            return false;
        }

        $hash = hash_file(
            'sha256',
            Storage::disk(self::DISK)->path($this->chemin_archive)
        );

        return hash_equals($this->hash_sha256, $hash);
    }

    /* ---------- Cycle de vie ---------- */

    protected static function booted(): void
    {
        // Supprime le fichier physique avec l'enregistrement
        static::deleting(function (Archive $archive) {
            if ($archive->fichierExiste()) {
                Storage::disk(self::DISK)->delete($archive->chemin_archive);
            }
        });
    }
}
