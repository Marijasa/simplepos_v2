<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { fecha, money } from '../../utils/format';

const props = defineProps({
    ventas: { type: Array, required: true },
});

const totalListado = computed(() =>
    props.ventas.reduce((suma, venta) => suma + Number(venta.total), 0));

// RD-11: confirmación antes de eliminar.
function eliminar(venta) {
    if (!confirm(`¿Eliminar la venta #${venta.id} por ${money(venta.total)}?`)) return;
    router.delete(`/ventas/${venta.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Ventas" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Ventas</h1>
        <Link
            href="/ventas/create"
            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
        >
            Nueva venta
        </Link>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white shadow">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Pago</th>
                    <th class="px-4 py-3 text-right">Unidades</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="venta in ventas" :key="venta.id" class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-semibold tabular-nums">
                        <Link :href="`/ventas/${venta.id}`" class="hover:text-teal-700 hover:underline">
                            {{ venta.id }}
                        </Link>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ fecha(venta.fecha_venta) }}</td>
                    <td class="px-4 py-3">{{ venta.nombre_cliente }}</td>
                    <td class="px-4 py-3">{{ venta.tipo_pago?.nombre }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ venta.unidades ?? 0 }}</td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ money(venta.total) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link
                            :href="`/ventas/${venta.id}/ticket`"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            Ticket
                        </Link>
                        <Link
                            :href="`/ventas/${venta.id}/edit?desde=historial`"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            Editar
                        </Link>
                        <button
                            type="button"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"
                            @click="eliminar(venta)"
                        >
                            Eliminar
                        </button>
                    </td>
                </tr>
                <tr v-if="ventas.length === 0">
                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                        Todavía no hay ventas registradas.
                    </td>
                </tr>
            </tbody>
            <tfoot v-if="ventas.length" class="bg-slate-50 font-semibold">
                <tr>
                    <td colspan="5" class="px-4 py-3 text-right">{{ ventas.length }} ventas</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ money(totalListado) }}</td>
                    <td />
                </tr>
            </tfoot>
        </table>
    </div>
</template>
