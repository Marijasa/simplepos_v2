<script setup>
import { computed } from 'vue';

const props = defineProps({
    // Ruta al valor de la columna ('total', 'tipo_pago.nombre') o función.
    campo: { type: [String, Function], required: true },
    // El objeto que devuelve useOrden().
    orden: { type: Object, required: true },
});

const activo = computed(() => props.orden.campo === props.campo);

const flecha = computed(() => {
    if (!activo.value) return '↕';

    return props.orden.direccion === 'asc' ? '↑' : '↓';
});

// Lectores de pantalla: anuncia el estado de la columna.
const anuncio = computed(() => {
    if (!activo.value) return 'none';

    return props.orden.direccion === 'asc' ? 'ascending' : 'descending';
});
</script>

<template>
    <!--
        El clic va en el th completo, no en un botón interno: así toda la celda
        (texto, flecha y relleno) ordena, sin tener que apuntarle a la flecha.
        Las clases de la página (px-4, text-right…) caen sobre este th.
    -->
    <th
        scope="col"
        tabindex="0"
        :aria-sort="anuncio"
        class="group cursor-pointer select-none whitespace-nowrap transition-colors hover:bg-slate-200 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-500"
        @click="orden.alternar(campo)"
        @keydown.enter.prevent="orden.alternar(campo)"
        @keydown.space.prevent="orden.alternar(campo)"
    >
        <span class="inline-flex items-center gap-1">
            <slot />
            <span
                class="text-xs"
                :class="activo ? 'text-teal-600' : 'text-slate-400 opacity-0 group-hover:opacity-100'"
            >
                {{ flecha }}
            </span>
        </span>
    </th>
</template>
