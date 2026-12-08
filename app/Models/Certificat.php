<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Certificat extends Model
{
    use HasFactory;

    /**
     * Disque utilisé pour stocker les PDF (privé).
     * `local` pointe sur storage/app/private (voir config/filesystems.php).
     */
    public const DISK = 'local';

    protected $fillable = [
        'demande_id', 'numero', 'code_verification', 'date_emission',
        'date_expiration', 'chemin_pdf', 'emis_par',
        'revoque_at', 'motif_revocation',
    ];

    protected $hidden = ['chemin_pdf'];

    protected $casts = [
        'date_emission' => 'date',
        'date_expiration' => 'date',
        'revoque_at' => 'datetime',
    ];

    /* ---------- Relations ---------- */

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function emetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emis_par');
    }

    /* ---------- Scopes ---------- */

    public function scopeValides($query)
    {
        return $query->whereNull('revoque_at')
            ->where(fn ($q) => $q->whereNull('date_expiration')
                ->orWhereDate('date_expiration', '>=', today()));
    }

    public function scopeRevoques($query)
    {
        return $query->whereNotNull('revoque_at');
    }

    public function scopeExpires($query)
    {
        return $query->whereNotNull('date_expiration')
            ->whereDate('date_expiration', '<', today());
    }

    public function scopePourDemande($query, Demande $demande)
    {
        return $query->where('demande_id', $demande->id);
    }

    /* ---------- État ---------- */

    public function estRevoque(): bool
    {
        return $this->revoque_at !== null;
    }

    public function estExpire(): bool
    {
        return $this->date_expiration !== null
            && $this->date_expiration->lt(today());
    }

    public function estValide(): bool
    {
        return ! $this->estRevoque() && ! $this->estExpire();
    }

    /** Statut public utilisé par la page de vérification : valide, revoque ou expire. */
    public function statut(): string
    {
        return match (true) {
            $this->estRevoque() => 'revoque',
            $this->estExpire() => 'expire',
            default => 'valide',
        };
    }

    public function estTelechargeable(): bool
    {
        return $this->fichierExiste();
    }

    public function revoquer(string $motif): void
    {
        if ($this->estRevoque()) {
            return;
        }

        $this->update(['revoque_at' => now(), 'motif_revocation' => $motif]);
    }

    /* ---------- Vérification publique (QR code) ---------- */

    /** URL encodée dans le QR code du PDF. */
    public function getUrlVerificationAttribute(): string
    {
        return static::urlVerification($this->code_verification);
    }

    /**
     * Construit l'URL de vérification publique. Une base dédiée peut être
     * configurée (CERTIFICAT_VERIFICATION_URL) afin que les QR codes
     * pointent vers une adresse accessible depuis un téléphone.
     */
    public static function urlVerification(string $code): string
    {
        $base = config('certificats.url_verification');

        if (filled($base)) {
            return rtrim($base, '/').'/verification/'.$code;
        }

        return route('certificats.verifier', $code);
    }

    public function fichierExiste(): bool
    {
        return $this->chemin_pdf
            && Storage::disk(self::DISK)->exists($this->chemin_pdf);
    }

    /* ---------- Cycle de vie ---------- */

    protected static function booted(): void
    {
        static::creating(function (Certificat $certificat) {
            // Code aléatoire, long, non devinable, unique
            if (empty($certificat->code_verification)) {
                do {
                    $code = Str::random(32);
                } while (static::where('code_verification', $code)->exists());

                $certificat->code_verification = $code;
            }

            // Numéro de secours si l'émission n'en fournit pas (ex. import).
            if (empty($certificat->numero)) {
                do {
                    $numero = sprintf('CR-%s-%s', now()->format('Y'), Str::upper(Str::random(8)));
                } while (static::where('numero', $numero)->exists());

                $certificat->numero = $numero;
            }

            $certificat->date_emission ??= today();
        });

        static::deleting(function (Certificat $certificat) {
            if ($certificat->fichierExiste()) {
                Storage::disk(self::DISK)->delete($certificat->chemin_pdf);
            }
        });
    }
}
