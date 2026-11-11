{{--
    Retroalimentacion al usuario despues de una accion.

    Los mensajes de exito y de error se muestran como notificacion flotante
    (toast) que se cierra sola a los seis segundos o con el boton; los
    errores de validacion se quedan fijos en el formulario, porque el
    usuario necesita leerlos mientras corrige los campos.
--}}

@php
    $tipo = session('success') ? 'success' : (session('error') ? 'error' : null);
    $mensaje = $tipo ? session($tipo) : null;

    $estilos = [
        'success' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-950 dark:text-emerald-100',
        'error' => 'border-red-300 bg-red-50 text-red-900 dark:border-red-500/40 dark:bg-red-950 dark:text-red-100',
    ];
@endphp

@if ($mensaje)
    <div role="status" aria-live="polite" x-data="{ visible: true }"
        x-init="setTimeout(() => visible = false, 6000)" x-show="visible"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-end="opacity-0 -translate-y-2"
        class="fixed right-4 top-4 z-50 flex max-w-sm items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-lg {{ $estilos[$tipo] }}">
        <p class="flex-1">{{ $mensaje }}</p>
        <button type="button" x-on:click="visible = false" aria-label="Cerrar aviso"
            class="shrink-0 text-lg leading-none opacity-60 hover:opacity-100">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
        <p class="font-medium">Revisa los datos del formulario:</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
