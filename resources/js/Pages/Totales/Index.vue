<script setup>
import { nextTick, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import BuscadorTabla from '../../Components/BuscadorTabla.vue';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { useBusqueda } from '../../utils/busqueda';
import { fecha, money } from '../../utils/format';
import { imprimirHoja } from '../../utils/imprimir';
import { useOrden } from '../../utils/orden';

const TITULO = 'Reporte de totales';

const props = defineProps({
    totalGeneral: { type: Number, required: true },
    cantidadVentas: { type: Number, required: true },
    porFormaPago: { type: Array, required: true },
    porProducto: { type: Array, required: true },
});

const buscador = useBusqueda(() => props.porProducto, ['nombre']);

const orden = useOrden(() => buscador.filtradas);

// El PDF sale con lo que hay en pantalla: el filtro y el orden que eligió quien
// lo imprime, más un encabezado que solo existe en el papel.
const hoja = ref(null);
const emitido = ref('');

async function imprimir() {
    emitido.value = fecha(new Date());
    await nextTick();
    imprimirHoja(hoja.value, { titulo: TITULO });
}
</script>

<template>
    <Head :title="TITULO" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ TITULO }}</h1>
        <button
            type="button"
            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
            @click="imprimir"
        >
            Imprimir PDF
        </button>
    </div>

    <div ref="hoja">
        <!-- Encabezado del PDF: en pantalla el título ya está arriba. -->
        <div class="mb-4 hidden print:block">
            <h2 class="text-xl font-bold">{{ TITULO }}</h2>
            <p class="text-sm text-slate-600">Emitido el {{ emitido }}</p>
            <p v-if="buscador.texto" class="text-sm text-slate-600">
                Filtro «{{ buscador.texto }}»: {{ buscador.filtradas.length }} de
                {{ porProducto.length }} productos
            </p>
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- RF-23 -->
            <div class="rounded-xl bg-slate-900 p-5 text-white shadow">
                <p class="text-xs uppercase tracking-wide text-slate-400">Total vendido</p>
                <p class="mt-1 text-3xl font-bold tabular-nums">{{ money(totalGeneral) }}</p>
                <p class="mt-1 text-sm text-slate-400">{{ cantidadVentas }} ventas</p>
            </div>

            <!-- RF-24 -->
            <div
                v-for="forma in porFormaPago"
                :key="forma.id"
                class="rounded-xl bg-white p-5 shadow"
            >
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ forma.nombre }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ money(forma.monto) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ forma.ventas }} ventas</p>
            </div>
        </div>

        <!-- RF-25. El buscador es una herramienta de pantalla, no va en el PDF. -->
        <div class="no-imprimir">
            <BuscadorTabla
                v-model="buscador.texto"
                placeholder="Buscar producto…"
                :resultados="buscador.filtradas.length"
                :total="porProducto.length"
            />
        </div>

        <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <ColumnaOrdenable campo="nombre" :orden="orden" class="px-4 py-3">
                            Producto
                        </ColumnaOrdenable>
                        <ColumnaOrdenable campo="cantidad" :orden="orden" class="px-4 py-3 text-right">
                            Unidades
                        </ColumnaOrdenable>
                        <ColumnaOrdenable campo="monto" :orden="orden" class="px-4 py-3 text-right">
                            Monto
                        </ColumnaOrdenable>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr
                        v-for="fila in orden.ordenadas"
                        :key="fila.id"
                        class="transition-colors even:bg-slate-50 hover:bg-teal-50"
                    >
                        <td class="px-4 py-3 font-medium">{{ fila.nombre }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ fila.cantidad }}</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ money(fila.monto) }}</td>
                    </tr>
                    <tr v-if="buscador.filtradas.length === 0">
                        <td colspan="3" class="px-4 py-10 text-center text-slate-500">
                            {{ porProducto.length
                                ? 'Ningún producto coincide con la búsqueda.'
                                : 'Todavía no hay ventas registradas.' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
