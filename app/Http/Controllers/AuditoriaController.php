<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaTrabajo;
use Illuminate\Support\Facades\Gate;

/** Listado de auditorias de trabajos (admin y auditor). */
class AuditoriaController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', AuditoriaTrabajo::class);

        $auditorias = AuditoriaTrabajo::with(['ticket', 'auditor'])
            ->latest('created_at')
            ->paginate(30);

        return view('auditorias.index', compact('auditorias'));
    }
}
