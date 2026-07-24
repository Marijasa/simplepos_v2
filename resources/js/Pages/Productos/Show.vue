<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { money } from '../../utils/format';

defineProps({
    producto: { type: Object, required: true },
});
</script>

<template>
    <Head :title="producto.nombre" />

    <h1 class="mb-4 text-2xl font-bold">{{ producto.nombre }}</h1>

    <div class="max-w-xl rounded-xl bg-white p-6 shadow">
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="flex justify-between py-3">
                <dt class="text-slate-500">Precio</dt>
                <dd class="font-semibold tabular-nums">{{ money(producto.precio) }}</dd>
            </div>
            <div class="flex justify-between py-3">
                <dt class="text-slate-500">Tipo de producto</dt>
                <dd class="flex items-center gap-2 font-medium">
                    <span
                        class="h-3 w-3 rounded-full"
                        :style="{ backgroundColor: producto.tipo_producto?.color ?? '#cbd5e1' }"
                    />
                    {{ producto.tipo_producto?.nombre }}
                </dd>
            </div>
            <div class="flex justify-between py-3">
                <dt class="text-slate-500">Estado</dt>
                <dd class="font-medium">{{ producto.activo ? 'Activo' : 'Inactivo' }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex items-center gap-3">
            <Link
                :href="`/productos/${producto.id}/edit`"
                class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700"
            >
                Editar
            </Link>
            <Link href="/productos" class="text-sm font-medium text-slate-600 hover:underline">Volver al catálogo</Link>
        </div>
    </div>
</template>
