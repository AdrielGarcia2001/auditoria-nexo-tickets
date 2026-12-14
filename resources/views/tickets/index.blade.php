@extends('layouts.app')

@section('title', 'Tickets')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Tickets</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Todos los tickets importados del Excel de Formosa.</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if (auth()->user()->isAdmin() || auth()->user()->isSupervisor())
                <a href="{{ route('tickets.crear') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nuevo ticket
                </a>
            @endif
            <a href="{{ route('tickets.exportar') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-5 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                Exportar Excel
            </a>
            @if (auth()->user()->puedeGestionar())
                <a href="{{ route('importar.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-5 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Importar Excel
                </a>
            @endif
        </div>
    </div>

    <livewire:lista-tickets />
@endsection
