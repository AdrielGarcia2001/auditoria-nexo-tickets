@php
    $colores = [
        '24 horas' => 'bg-red-100 text-red-700 ring-red-200 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/20',
        '48 horas' => 'bg-orange-100 text-orange-700 ring-orange-200 dark:bg-orange-500/10 dark:text-orange-400 dark:ring-orange-500/20',
        '72 horas' => 'bg-amber-100 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
        '7 Días' => 'bg-yellow-100 text-yellow-700 ring-yellow-200 dark:bg-yellow-500/10 dark:text-yellow-400 dark:ring-yellow-500/20',
        '15 Días' => 'bg-cyan-100 text-cyan-700 ring-cyan-200 dark:bg-cy-500/10 dark:text-cy-400 dark:ring-cy-500/20',
        '30 Días' => 'bg-indigo-100 text-indigo-700 ring-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-400 dark:ring-indigo-500/20',
        'Programado Mensual' => 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-500/10 dark:text-slate-400 dark:ring-slate-500/20',
    ];
    $clave = trim((string) $prioridad);
@endphp

<span class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1
             {{ $colores[$clave] ?? 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-700/10 dark:text-slate-400 dark:ring-slate-500/20' }}">
    {{ $prioridad ?: 'sin prioridad' }}
</span>