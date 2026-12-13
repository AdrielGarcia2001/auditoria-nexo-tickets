@php
    $estilos = [
        'nuevo' => ['bg-cyan-100 text-cyan-700 ring-cyan-200 dark:bg-cy-500/10 dark:text-cy-400 dark:ring-cy-500/20', 'Nuevo'],
        'resuelto' => ['bg-amber-100 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20', 'Resuelto'],
        'cerrado' => ['bg-emerald-100 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20', 'Cerrado'],
    ];
    [$clase, $texto] = $estilos[$estado] ?? ['bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-700/10 dark:text-slate-400 dark:ring-slate-500/20', $estado];
@endphp

<span class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $clase }}">
    {{ $texto }}
</span>