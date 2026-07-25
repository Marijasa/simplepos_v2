<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AccionTabla from '../../Components/AccionTabla.vue';
import BuscadorTabla from '../../Components/BuscadorTabla.vue';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { useBusqueda } from '../../utils/busqueda';
import { fecha, money } from '../../utils/format';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    ventas: { type: Array, required: true },
});

// La fecha se busca como se ve en pantalla, no como la guarda la base.
const buscador = useBusqueda(() => props.ventas, [
    'id',
    'nombre_cliente',
    'tipo_pago.nombre',
    (venta) => fecha(venta.fecha_venta),
]);

const orden = useOrden(() => buscador.filtradas);

// El pie acompaña lo que se está viendo: con un filtro activo, sumar todo
// el historial daría un total que no corresponde a las filas de la tabla.
const totalListado = computed(() =>
    buscador.filtradas.reduce((suma, venta) => suma + Number(venta.total), 0));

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

    <BuscadorTabla
        v-model="buscador.texto"
        placeholder="Buscar por cliente, fecha, pago o número…"
        :resultados="buscador.filtradas.length"
        :total="ventas.length"
    />

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600">
                <tr>
                    <ColumnaOrdenable campo="id" :orden="orden" class="px-4 py-3">
                        #
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="fecha_venta" :orden="orden" class="px-4 py-3">
                        Fecha
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="nombre_cliente" :orden="orden" class="px-4 py-3">
                        Cliente
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="tipo_pago.nombre" :orden="orden" class="px-4 py-3">
                        Pago
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="unidades" :orden="orden" class="px-4 py-3 text-right">
                        Unidades
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="total" :orden="orden" class="px-4 py-3 text-right">
                        Total
                    </ColumnaOrdenable>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr
                    v-for="venta in orden.ordenadas"
                    :key="venta.id"
                    class="transition-colors even:bg-slate-50 hover:bg-teal-50"
                >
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
                        <div class="inline-flex items-center gap-2">
                            <AccionTabla :href="`/ventas/${venta.id}/ticket`">
                                Ticket
                            </AccionTabla>
                            <AccionTabla :href="`/ventas/${venta.id}/edit?desde=historial`">
                                Editar
                            </AccionTabla>
                            <AccionTabla tono="peligro" @click="eliminar(venta)">
                                Eliminar
                            </AccionTabla>
                        </div>
                    </td>
                </tr>
                <tr v-if="buscador.filtradas.length === 0">
                    <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                        {{ ventas.length
                            ? 'Ninguna venta coincide con la búsqueda.'
                            : 'Todavía no hay ventas registradas.' }}
                    </td>
                </tr>
            </tbody>
            <tfoot v-if="buscador.filtradas.length" class="border-t-2 border-slate-200 bg-slate-100 font-semibold">
                <tr>
                    <td colspan="5" class="px-4 py-3 text-right">{{ buscador.filtradas.length }} ventas</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ money(totalListado) }}</td>
                    <td />
                </tr>
            </tfoot>
        </table>
    </div>
</template>
