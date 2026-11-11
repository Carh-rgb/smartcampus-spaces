@use(App\Support\Catalog)

<x-page title="Usuarios y roles" subtitle="Cuentas del sistema, su rol y el historial asociado a cada una.">
    <x-slot:actions>
        @can('create', App\Models\User::class)
            <x-btn :href="route('users.create')">Nueva cuenta</x-btn>
        @endcan
    </x-slot:actions>

    <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end gap-3">
        <div class="w-52">
            <x-select name="role" label="Rol" :options="Catalog::ROLES" :selected="request('role')" placeholder="Todos" />
        </div>
        <x-btn variant="secondary" type="submit">Filtrar</x-btn>
        @if (request()->filled('role'))
            <x-btn variant="secondary" :href="route('users.index')">Limpiar</x-btn>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <table class="w-full text-sm">
            <thead class="border-b border-zinc-200 text-left text-xs uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Usuario</th>
                    <th class="px-4 py-3 font-medium">Rol</th>
                    <th class="px-4 py-3 font-medium">Estado</th>
                    <th class="px-4 py-3 text-right font-medium">Reservas</th>
                    <th class="px-4 py-3 text-right font-medium">Incidentes</th>
                    <th class="px-4 py-3 text-right font-medium">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($users as $user)
                    <tr class="text-zinc-700 dark:text-zinc-300">
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="text-xs font-normal text-zinc-500 dark:text-zinc-400">(tú)</span>
                                @endif
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</p>
                        </td>
                        <td class="px-4 py-3">{{ Catalog::label(Catalog::ROLES, $user->role) }}</td>
                        <td class="px-4 py-3">
                            <x-badge :value="$user->is_active ? 'available' : 'inactive'"
                                :label="$user->is_active ? 'Activa' : 'Desactivada'" />
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $user->reservations_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $user->incidents_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('update', $user)
                                    <x-btn variant="secondary" :href="route('users.edit', $user)">Editar</x-btn>
                                @endcan

                                @can('toggleActive', $user)
                                    <form method="POST" action="{{ route('users.toggle', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-btn variant="secondary" type="submit">
                                            {{ $user->is_active ? 'Desactivar' : 'Activar' }}
                                        </x-btn>
                                    </form>
                                @endcan

                                @can('delete', $user)
                                    <form method="POST" action="{{ route('users.destroy', $user) }}"
                                        onsubmit="return confirm('¿Eliminar la cuenta de {{ $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-btn variant="danger" type="submit">Eliminar</x-btn>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-zinc-500 dark:text-zinc-400">
                            No hay cuentas que coincidan con el filtro.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="text-xs text-zinc-500 dark:text-zinc-400">
        Una cuenta con reservas o incidentes no se puede eliminar: desactívala para conservar su historial.
    </p>
</x-page>
