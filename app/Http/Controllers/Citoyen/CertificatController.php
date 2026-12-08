<?php

namespace App\Http\Controllers\Citoyen;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;

class CertificatController extends Controller
{
    public function download(Demande $demande)
    {
        $this->authorize('view', $demande);
        $certificat = $demande->certificat()->firstOrFail();
        AuditService::log('certificat.telecharge', $certificat);

        return Storage::disk('local')->download($certificat->chemin_pdf, "{$certificat->numero}.pdf");
    }
}
