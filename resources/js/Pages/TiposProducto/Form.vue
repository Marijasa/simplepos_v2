<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const SIN_COLOR = '#cbd5e1';

const props = defineProps({
    tipoProducto: { type: Object, default: null },
});

const editando = computed(() => props.tipoProducto !== null);

const form = useForm({
    nombre: props.tipoProducto?.nombre ?? '',
    // Cadena vacía = sin color; el selector nativo no sabe representar «ninguno».
    color: props.tipoProducto?.color ?? '',
});

const colorMuestra = computed(() => form.color || SIN_COLOR);

function enviar() {
    form.transform((datos) => ({ ...datos, color: datos.color || null }));

    if (editando.value) {
        form.put(`/tipos-producto/${props.tipoProducto.id}`);
    } else {
        form.post('/tipos-producto');
    }
}
</script>

<template>
    <Head :title="editando ? 'Editar tipo de producto' : 'Nuevo tipo de producto'" />

    <h1 class="mb-4 text-2xl font-bold">
        {{ editando ? 'Editar tipo de producto' : 'Nuevo tipo de producto' }}
    </h1>

    <form class="max-w-xl space-y-5 rounded-xl bg-white p-6 shadow" @submit.prevent="enviar">
        <div>
            <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
            <input
                id="nombre"
                v-model="form.nombre"
                type="text"
                maxlength="50"
                autofocus
                class="w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
            >
            <p v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">{{ form.errors.nombre }}</p>
        </div>

        <div>
            <label for="color" class="mb-1 block text-sm font-medium text-slate-700">Color</label>
            <div class="flex items-center gap-3">
                <input
                    id="color"
                    :value="colorMuestra"
                    type="color"
                    class="h-10 w-12 cursor-pointer rounded-lg border border-slate-300"
                    @input="form.color = $event.target.value"
                >
                <!-- El hexadecimal también se escribe a mano: así se copia el
                     color exacto de una marca sin pelear con el selector. -->
                <input
                    v-model="form.color"
                    type="text"
                    maxlength="7"
                    placeholder="Sin color"
                    class="w-32 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                    aria-label="Color en hexadecimal"
                >
                <button
                    v-if="form.color"
                    type="button"
                    class="text-sm font-medium text-slate-600 hover:underline"
                    @click="form.color = ''"
                >
                    Quitar color
                </button>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                Identifica la categoría en la pantalla de venta y en el catálogo.
            </p>
            <p v-if="form.errors.color" class="mt-1 text-sm text-red-600">{{ form.errors.color }}</p>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-lg bg-teal-600 px-5 py-2.5 font-semibold text-white hover:bg-teal-700 disabled:opacity-50"
            >
                {{ editando ? 'Guardar cambios' : 'Crear tipo' }}
            </button>
            <Link href="/tipos-producto" class="text-sm font-medium text-slate-600 hover:underline">
                Cancelar
            </Link>
        </div>
    </form>
</template>
