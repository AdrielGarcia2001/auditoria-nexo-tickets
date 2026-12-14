@extends('layouts.app')

@section('title', 'Editar usuario')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('usuarios.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver a usuarios</a>
            <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white mt-1">Editar usuario</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                {{ $usuario->name }} · {{ $usuario->perfilLabel() }}
                @if ($usuario->estado_cuenta === \App\Models\User::ESTADO_PENDIENTE)
                    · Si cambiás el correo, se genera una nueva invitación a la dirección nueva.
                @endif
            </p>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <form method="POST" action="{{ route('usuarios.actualizar', $usuario) }}" class="space-y-5"
              x-data="{
                role: '',
                asegurarArea() { if (!['limpieza', 'mantenimiento'].includes(this.$refs.area.value)) this.$refs.area.value = 'limpieza'; },
                init() {
                    this.role = this.$refs.role.value;
                    this.$watch('role', v => { if (v === 'tecnico') this.asegurarArea(); else this.$refs.area.value = ''; });
                    if (this.role === 'tecnico') this.asegurarArea();
                }
              }">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Nombre y apellido</label>
                    <input id="name" type="text" name="name" required value="{{ old('name', $usuario->name) }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('name') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Email</label>
                    <input id="email" type="email" name="email" required value="{{ old('email', $usuario->email) }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('email') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="role" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Rol</label>
                    <select id="role" name="role" required x-ref="role" x-model="role" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @foreach (['admin' => 'Administrador', 'supervisor' => 'Supervisor', 'tecnico' => 'Técnico', 'auditor' => 'Auditor'] as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(old('role', $usuario->role) === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div x-show="role === 'tecnico'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-out duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1">
                    <label for="area" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Área (solo técnicos)</label>
                    <select id="area" name="area" required x-ref="area" :disabled="role !== 'tecnico'" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <option value="limpieza" @selected(old('area', $usuario->area) === 'limpieza')>Limpieza</option>
                        <option value="mantenimiento" @selected(old('area', $usuario->area) === 'mantenimiento')>Cuadrilla técnica</option>
                    </select>
                    @error('area') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="telefono" class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Teléfono (opcional)</label>
                    <input id="telefono" type="tel" name="telefono" value="{{ old('telefono', $usuario->telefono) }}"
                           class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                    @error('telefono') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-6 pt-6 border-t border-slate-200 dark:border-white/10 flex justify-end gap-2">
                <a href="{{ route('usuarios.index') }}" class="rounded-xl bg-slate-100 dark:bg-white/5 px-5 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 ring-1 ring-slate-200 dark:ring-white/10 hover:bg-slate-200 dark:hover:bg-white/10">Cancelar</a>
                <button type="submit" class="rounded-xl bg-cy-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
