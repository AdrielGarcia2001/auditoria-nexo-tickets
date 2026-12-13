@extends('layouts.app')

@section('title', 'Crear usuario')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('usuarios.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a usuarios</a>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">👤 Crear usuario</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">El administrador crea la cuenta con una contraseña aleatoria. El usuario la cambia al primer ingreso.</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <form method="POST" action="{{ route('usuarios.store') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre y apellido</label>
                    <input id="name" type="text" name="name" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('name') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Email</label>
                    <input id="email" type="email" name="email" required
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('email') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="role" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Rol</label>
                    <select id="role" name="role" required class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <option value="admin">Administrador</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="tecnico">Técnico</option>
                        <option value="auditor">Auditor</option>
                    </select>
                </div>
                <div>
                    <label for="area" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Área (solo técnicos)</label>
                    <select id="area" name="area" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <option value="">— sin área —</option>
                        <option value="mantenimiento">Mantenimiento</option>
                        <option value="limpieza">Limpieza</option>
                    </select>
                </div>
                <div>
                    <label for="telefono" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Teléfono (opcional)</label>
                    <input id="telefono" type="tel" name="telefono"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                </div>
            </div>
            <div class="mt-6 pt-6 border-t border-slate-200 dark:border-white/10 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    👤 Crear usuario
                </button>
            </div>
        </form>
    </div>
@endsection