<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        // Le filtre porte sur le code technique de l'action ; on le nettoie pour
        // éviter les recherches vides ou trop longues.
        $action = mb_substr(trim((string) $request->query('action', '')), 0, 100);

        $logs = JournalAudit::with('user:id,nom,prenom')
            ->when($action !== '', fn ($query) => $query->where('action', 'like', $action.'%'))
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        // Seules les actions réellement présentes dans le journal sont proposées
        // au filtre, avec leur nombre d'entrées.
        $actions = JournalAudit::query()
            ->selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->orderBy('action')
            ->get()
            ->map(fn (JournalAudit $ligne) => [
                'action' => $ligne->action,
                'total' => (int) $ligne->total,
            ])
            ->all();

        return Inertia::render('Admin/Audit/Index', [
            'logs' => $logs,
            'actions' => $actions,
            'filtres' => ['action' => $action !== '' ? $action : null],
        ]);
    }
}
