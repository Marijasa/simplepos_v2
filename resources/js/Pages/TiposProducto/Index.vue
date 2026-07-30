<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AccionTabla from '../../Components/AccionTabla.vue';
import BuscadorTabla from '../../Components/BuscadorTabla.vue';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { useBusqueda } from '../../utils/busqueda';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    tiposProducto: { type: Array, required: true },
});

const buscador = useBusqueda(() => props.tiposProducto, ['nombre']);

const orden = useOrden(() => buscador.filtradas);

// RD-11: confirmación antes de eliminar. Los tipos en uso ni siquiera ofrecen
// el botón, así que aquí solo llegan los que están libres.
function eliminar(tipo) {
    if (!confirm(`¿Eliminar el tipo de producto «${tipo.nombre}»?`)) return;
    router.delete(`/tipos-producto/${tipo.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Tipos de producto" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Tipos de producto</h1>
        <Link
            href="/tipos-producto/create"
            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
        >
            Nuevo tipo
        </Link>
    </div>

    <BuscadorTabla
        v-model="buscador.texto"
        placeholder="Buscar tipo…"
        :resultados="buscador.filtradas.length"
        :total="tiposProducto.length"
    />

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full text-sm">
            <thead
                class="border-b border-slate-200 bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600"
            >
                <tr>
                    <ColumnaOrdenable campo="nombre" :orden="orden" class="px-4 py-3">
                        Tipo
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="color" :orden="orden" class="px-4 py-3">
                        Color
                    </ColumnaOrdenable>
                    <ColumnaOrdenable
                        campo="productos_count"
                        :orden="orden"
                        class="px-4 py-3 text-right"
                    >
                        Productos
                    </ColumnaOrdenable>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr
                    v-for="tipo in orden.ordenadas"
                    :key="tipo.id"
                    class="transition-colors even:bg-slate-50 hover:bg-teal-50"
                >
                    <td class="px-4 py-3 font-medium">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium"
                        >
                            <span
                                class="h-3 w-3 rounded-full"
                                :style="{ backgroundColor: tipo.color ?? '#cbd5e1' }"
                            />
                            {{ tipo.nombre }}
                        </span>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-slate-500">
                        {{ tipo.color ?? 'Sin color' }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        <Link
                            v-if="tipo.productos_count"
                            href="/productos"
                            class="hover:text-teal-700 hover:underline"
                        >
                            {{ tipo.productos_count }}
                        </Link>
                        <span v-else class="text-slate-400">0</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-2">
                            <AccionTabla :href="`/tipos-producto/${tipo.id}/edit`">
                                Editar
                            </AccionTabla>
                            <!-- Un tipo en uso no se puede borrar: en vez de dejar
                                 el botón y fallar, se explica por qué no está. -->
                            <AccionTabla
                                v-if="!tipo.productos_count"
                                tono="peligro"
                                @click="eliminar(tipo)"
                            >
                                Eliminar
                            </AccionTabla>
                            <span v-else class="text-xs text-slate-400">En uso</span>
                        </div>
                    </td>
                </tr>
                <tr v-if="buscador.filtradas.length === 0">
                    <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                        {{
                            tiposProducto.length
                                ? 'Ningún tipo coincide con la búsqueda.'
                                : 'Todavía no hay tipos de producto.'
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
