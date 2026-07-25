<script setup>
import { Head } from '@inertiajs/vue3';
import BuscadorTabla from '../../Components/BuscadorTabla.vue';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { useBusqueda } from '../../utils/busqueda';
import { money } from '../../utils/format';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    totalGeneral: { type: Number, required: true },
    cantidadVentas: { type: Number, required: true },
    porFormaPago: { type: Array, required: true },
    porProducto: { type: Array, required: true },
});

const buscador = useBusqueda(() => props.porProducto, ['nombre']);

const orden = useOrden(() => buscador.filtradas);
</script>

<template>
    <Head title="Reporte de totales" />

    <h1 class="mb-4 text-2xl font-bold">Reporte de totales</h1>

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

    <!-- RF-25 -->
    <BuscadorTabla
        v-model="buscador.texto"
        placeholder="Buscar producto…"
        :resultados="buscador.filtradas.length"
        :total="porProducto.length"
    />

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
</template>
