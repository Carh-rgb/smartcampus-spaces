<x-page title="Nueva cuenta" subtitle="Registra un usuario y asígnale su rol dentro del sistema."
    :back="route('users.index')">

    <form method="POST" action="{{ route('users.store') }}" class="flex flex-col gap-5">
        @csrf

        @include('users.form')

        <div class="flex gap-2">
            <x-btn type="submit">Crear cuenta</x-btn>
            <x-btn variant="secondary" :href="route('users.index')">Cancelar</x-btn>
        </div>
    </form>
</x-page>
