@extends('layouts.app')

@section('title', 'Importar Excel')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Importar Excel</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Subí el archivo <code class="rounded bg-slate-200 dark:bg-white/10 px-1">.xlsx</code> de tickets,
                revisá el preview completo y confirmá la importación.
            </p>
        </div>
    </div>

    <livewire:importador-excel />
@endsection
