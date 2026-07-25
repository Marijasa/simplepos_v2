<script setup>
import { Head, Link } from '@inertiajs/vue3';
import BuscadorTabla from '../../Components/BuscadorTabla.vue';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { useBusqueda } from '../../utils/busqueda';
import { fecha, money } from '../../utils/format';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    venta: { type: Object, required: true },
});

// El subtotal no viene en la línea: se calcula para mostrarlo y para ordenar.
const subtotal = (linea) => linea.cantidad * Number(linea.precio);

const buscador = useBusqueda(() => props.venta.lineas, ['producto.nombre']);

const orden = useOrden(() => buscador.filtradas);
</script>

<template>
    <Head :title="`Venta #${venta.id}`" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Venta #{{ venta.id }}</h1>
        <div class="flex items-center gap-3">
            <Link
                :href="`/ventas/${venta.id}/ticket`"
                class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
            >
                Ver ticket
            </Link>
            <Link href="/ventas" class="text-sm font-medium text-slate-600 hover:underline">Volver al historial</Link>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
        <div class="rounded-xl bg-white p-6 shadow">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between py-3">
                    <dt class="text-slate-500">Cliente</dt>
                    <dd class="font-medium">{{ venta.nombre_cliente }}</dd>
                </div>
                <div class="flex justify-between py-3">
                    <dt class="text-slate-500">Forma de pago</dt>
                    <dd class="font-medium">{{ venta.tipo_pago?.nombre }}</dd>
                </div>
                <div class="flex justify-between py-3">
                    <dt class="text-slate-500">Fecha</dt>
                    <dd class="font-medium">{{ fecha(venta.fecha_venta) }}</dd>
                </div>
                <div class="flex justify-between py-3">
                    <dt class="text-slate-500">Total</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ money(venta.total) }}</dd>
                </div>
            </dl>
        </div>

        <div>
            <BuscadorTabla
                v-model="buscador.texto"
                placeholder="Buscar producto…"
                :resultados="buscador.filtradas.length"
                :total="venta.lineas.length"
            />

            <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <ColumnaOrdenable campo="producto.nombre" :orden="orden" class="px-4 py-3">
                                Producto
                            </ColumnaOrdenable>
                            <ColumnaOrdenable campo="cantidad" :orden="orden" class="px-4 py-3 text-right">
                                Cantidad
                            </ColumnaOrdenable>
                            <ColumnaOrdenable campo="precio" :orden="orden" class="px-4 py-3 text-right">
                                Precio
                            </ColumnaOrdenable>
                            <ColumnaOrdenable :campo="subtotal" :orden="orden" class="px-4 py-3 text-right">
                                Subtotal
                            </ColumnaOrdenable>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="linea in orden.ordenadas"
                            :key="linea.id"
                            class="transition-colors even:bg-slate-50 hover:bg-teal-50"
                        >
                            <td class="px-4 py-3 font-medium">{{ linea.producto?.nombre }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ linea.cantidad }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(linea.precio) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ money(subtotal(linea)) }}
                            </td>
                        </tr>
                        <tr v-if="buscador.filtradas.length === 0">
                            <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                                Ningún producto coincide con la búsqueda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
