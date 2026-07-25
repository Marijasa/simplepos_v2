<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ColumnaOrdenable from '../../Components/ColumnaOrdenable.vue';
import { money } from '../../utils/format';
import { useOrden } from '../../utils/orden';

const props = defineProps({
    productos: { type: Array, required: true },
});

// RD-10: búsqueda por nombre o categoría.
const busqueda = ref('');

const filtrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();
    if (!texto) return props.productos;

    return props.productos.filter((p) =>
        `${p.nombre} ${p.tipo_producto?.nombre ?? ''}`.toLowerCase().includes(texto));
});

// Se ordena lo ya filtrado, no el catálogo completo.
const orden = useOrden(filtrados);

// RD-11: confirmación antes de eliminar.
function eliminar(producto) {
    if (!confirm(`¿Eliminar el producto «${producto.nombre}»?`)) return;
    router.delete(`/productos/${producto.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Productos" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Productos</h1>
        <Link
            href="/productos/create"
            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
        >
            Nuevo producto
        </Link>
    </div>

    <input
        v-model="busqueda"
        type="search"
        placeholder="Buscar por nombre o categoría…"
        class="mb-4 w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none sm:max-w-sm"
    >

    <div class="overflow-x-auto rounded-xl bg-white shadow">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <ColumnaOrdenable campo="nombre" :orden="orden" class="px-4 py-3">
                        Producto
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="tipo_producto.nombre" :orden="orden" class="px-4 py-3">
                        Categoría
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="precio" :orden="orden" class="px-4 py-3 text-right">
                        Precio
                    </ColumnaOrdenable>
                    <ColumnaOrdenable campo="activo" :orden="orden" class="px-4 py-3 text-center">
                        Estado
                    </ColumnaOrdenable>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="producto in orden.ordenadas" :key="producto.id" class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium">
                        <Link :href="`/productos/${producto.id}`" class="hover:text-teal-700 hover:underline">
                            {{ producto.nombre }}
                        </Link>
                    </td>
                    <td class="px-4 py-3">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium"
                        >
                            <span
                                class="h-3 w-3 rounded-full"
                                :style="{ backgroundColor: producto.tipo_producto?.color ?? '#cbd5e1' }"
                            />
                            {{ producto.tipo_producto?.nombre }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ money(producto.precio) }}</td>
                    <td class="px-4 py-3 text-center">
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="producto.activo
                                ? 'bg-teal-100 text-teal-800'
                                : 'bg-slate-200 text-slate-600'"
                        >
                            {{ producto.activo ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link
                            :href="`/productos/${producto.id}/edit`"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            Editar
                        </Link>
                        <button
                            type="button"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"
                            @click="eliminar(producto)"
                        >
                            Eliminar
                        </button>
                    </td>
                </tr>
                <tr v-if="filtrados.length === 0">
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                        {{ productos.length ? 'Ningún producto coincide con la búsqueda.' : 'Todavía no hay productos en el catálogo.' }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
