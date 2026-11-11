<x-page :title="'Editar: '.$user->name" subtitle="Actualiza los datos, el rol o el estado de la cuenta."
    :back="route('users.index')">

    <form method="POST" action="{{ route('users.update', $user) }}" class="flex flex-col gap-5">
        @csrf
        @method('PUT')

        @include('users.form')

        <div class="flex gap-2">
            <x-btn type="submit">Guardar cambios</x-btn>
            <x-btn variant="secondary" :href="route('users.index')">Cancelar</x-btn>
        </div>
    </form>
</x-page>
