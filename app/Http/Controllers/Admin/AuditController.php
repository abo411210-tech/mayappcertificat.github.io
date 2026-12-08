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
        return Inertia::render('Admin/Audit/Index', [
            'logs' => JournalAudit::with('user:id,nom,prenom')
                ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "{$a}%"))
                ->latest('created_at')->paginate(50)->withQueryString(),
            'filtres' => $request->only('action'),
        ]);
    }
}
