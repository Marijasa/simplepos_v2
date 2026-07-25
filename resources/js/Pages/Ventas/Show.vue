<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { fecha, money } from '../../utils/format';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    venta: { type: Object, required: true },
});

// El subtotal no viene en la línea: se calcula para mostrarlo y para ordenar.
const subtotal = (linea) => linea.cantidad * Number(linea.precio);

const orden = useOrden(() => props.venta.lineas);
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

        <div class="overflow-x-auto rounded-xl bg-white shadow">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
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
                    <tr v-for="linea in orden.ordenadas" :key="linea.id">
                        <td class="px-4 py-3 font-medium">{{ linea.producto?.nombre }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ linea.cantidad }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ money(linea.precio) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ money(subtotal(linea)) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
