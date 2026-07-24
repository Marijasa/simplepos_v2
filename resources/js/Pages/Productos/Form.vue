<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    producto: { type: Object, default: null },
    tiposProducto: { type: Array, required: true },
});

const editando = computed(() => props.producto !== null);

const form = useForm({
    nombre: props.producto?.nombre ?? '',
    precio: props.producto?.precio ?? '',
    // RN-03: un producto nuevo se crea activo por defecto.
    activo: props.producto ? Boolean(props.producto.activo) : true,
    id_tipo_producto: props.producto?.id_tipo_producto ?? props.tiposProducto[0]?.id ?? null,
});

function enviar() {
    if (editando.value) {
        form.put(`/productos/${props.producto.id}`);
    } else {
        form.post('/productos');
    }
}
</script>

<template>
    <Head :title="editando ? 'Editar producto' : 'Nuevo producto'" />

    <h1 class="mb-4 text-2xl font-bold">{{ editando ? 'Editar producto' : 'Nuevo producto' }}</h1>

    <form class="max-w-xl space-y-5 rounded-xl bg-white p-6 shadow" @submit.prevent="enviar">
        <div>
            <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
            <input
                id="nombre"
                v-model="form.nombre"
                type="text"
                maxlength="100"
                autofocus
                class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
            >
            <p v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">{{ form.errors.nombre }}</p>
        </div>

        <div>
            <label for="precio" class="mb-1 block text-sm font-medium text-slate-700">Precio (₡)</label>
            <input
                id="precio"
                v-model="form.precio"
                type="number"
                min="0"
                step="0.01"
                class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
            >
            <p v-if="form.errors.precio" class="mt-1 text-sm text-red-600">{{ form.errors.precio }}</p>
        </div>

        <div>
            <label for="tipo" class="mb-1 block text-sm font-medium text-slate-700">Tipo de producto</label>
            <select
                id="tipo"
                v-model="form.id_tipo_producto"
                class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
            >
                <option v-for="tipo in tiposProducto" :key="tipo.id" :value="tipo.id">{{ tipo.nombre }}</option>
            </select>
            <p v-if="form.errors.id_tipo_producto" class="mt-1 text-sm text-red-600">
                {{ form.errors.id_tipo_producto }}
            </p>
        </div>

        <label class="flex items-center gap-3">
            <input
                v-model="form.activo"
                type="checkbox"
                class="h-5 w-5 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
            >
            <span class="text-sm font-medium text-slate-700">
                Activo <span class="text-slate-500">(solo los activos aparecen en la pantalla de venta)</span>
            </span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-lg bg-teal-600 px-5 py-2.5 font-semibold text-white hover:bg-teal-700 disabled:opacity-50"
            >
                {{ editando ? 'Guardar cambios' : 'Crear producto' }}
            </button>
            <Link href="/productos" class="text-sm font-medium text-slate-600 hover:underline">Cancelar</Link>
        </div>
    </form>
</template>
