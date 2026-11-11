@use(App\Support\Catalog)

<div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
    <div class="grid gap-5 md:grid-cols-2">
        <x-input name="name" label="Nombre completo" :value="$user->name" required maxlength="255" />

        <x-input name="email" label="Correo electrónico" type="email" :value="$user->email" required maxlength="255" />

        <x-select name="role" label="Rol" :options="Catalog::ROLES" :selected="$user->role ?? 'student'" required
            help="El administrador gestiona espacios, aprueba reservas y cierra incidentes." />

        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $user->is_active ?? true))
                    class="size-4 rounded border-zinc-300 dark:border-zinc-600">
                Cuenta activa
            </label>
        </div>

        <x-input name="password" label="{{ $user->exists ? 'Nueva contraseña (opcional)' : 'Contraseña' }}"
            type="password" :required="! $user->exists"
            help="{{ $user->exists ? 'Déjala en blanco para conservar la actual.' : 'Mínimo 8 caracteres.' }}" />

        <x-input name="password_confirmation" label="Confirmar contraseña" type="password" :required="! $user->exists" />
    </div>

    @unless ($user->is_active ?? true)
        <p class="mt-4 text-sm text-amber-700 dark:text-amber-400">
            Esta cuenta está desactivada: conserva su historial, pero no puede iniciar sesión.
        </p>
    @endunless
</div>
