<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import UltimaVentaBurbuja from '../../Components/UltimaVentaBurbuja.vue';
import { money } from '../../utils/format';

const props = defineProps({
    productos: { type: Array, required: true },
    tiposPago: { type: Array, required: true },
    // RD-13: cuando llega una venta, la caja funciona como formulario de corrección.
    venta: { type: Object, default: null },
    ultimaVenta: { type: Object, default: null },
});

const editando = computed(() => props.venta !== null);

// RD-10: filtro rápido de productos durante la venta.
const busqueda = ref('');

const visibles = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();
    if (!texto) return props.productos;

    return props.productos.filter((p) =>
        `${p.nombre} ${p.tipo_producto?.nombre ?? ''}`.toLowerCase().includes(texto));
});

// Cantidades por id de producto. RN-10: nunca bajan de 0.
const cantidades = reactive({});

const form = useForm({
    nombre_cliente: props.venta?.nombre_cliente ?? '',
    id_tipo_pago: props.venta?.id_tipo_pago ?? props.tiposPago[0]?.id ?? null,
    // Al corregir no se reimprime salvo que el cajero lo pida.
    reimprimir: false,
    lineas: [],
});

const pagaCon = ref('');
const pagaConTocado = ref(false);

/** Deja la pantalla en el estado de `venta`, o en blanco si viene null. */
function cargarDesde(venta) {
    Object.keys(cantidades).forEach((id) => delete cantidades[id]);
    venta?.lineas?.forEach((linea) => {
        cantidades[linea.id_producto] = linea.cantidad;
    });

    form.defaults({
        nombre_cliente: venta?.nombre_cliente ?? '',
        id_tipo_pago: venta?.id_tipo_pago ?? props.tiposPago[0]?.id ?? null,
        reimprimir: false,
        lineas: [],
    });
    form.reset();
    form.clearErrors();

    pagaCon.value = '';
    pagaConTocado.value = false;
    busqueda.value = '';
}

cargarDesde(props.venta);

// Inertia reutiliza este componente al pasar de corregir una venta a cobrar la
// siguiente, así que las cantidades de la venta anterior sobrevivirían al cambio
// de props. Se sigue el id: si solo cambia el contenido (por ejemplo al volver
// con errores de validación), no se pisa lo que el cajero lleva escrito.
watch(() => props.venta?.id ?? null, () => cargarDesde(props.venta));

const lineas = computed(() =>
    props.productos
        .filter((producto) => (cantidades[producto.id] ?? 0) > 0)
        .map((producto) => ({
            producto,
            cantidad: cantidades[producto.id],
            subtotal: Number(producto.precio) * cantidades[producto.id],
        })));

// RF-12: el total se recalcula solo y no es editable.
const total = computed(() => lineas.value.reduce((suma, linea) => suma + linea.subtotal, 0));

const unidades = computed(() => lineas.value.reduce((suma, linea) => suma + linea.cantidad, 0));

// RN-12: "Paga con" se inicializa igual al total mientras el cajero no lo cambie.
watch(total, (valor) => {
    if (!pagaConTocado.value) pagaCon.value = valor ? String(valor) : '';
}, { immediate: true });

const vuelto = computed(() => (Number(pagaCon.value) || 0) - total.value);

function agregar(producto) {
    cantidades[producto.id] = (cantidades[producto.id] ?? 0) + 1;
}

function quitar(producto) {
    const actual = cantidades[producto.id] ?? 0;
    if (actual <= 1) {
        delete cantidades[producto.id];
        return;
    }
    cantidades[producto.id] = actual - 1;
}

// RF-16
function limpiar() {
    cargarDesde(props.venta);
}

function guardar() {
    form.transform((datos) => ({
        ...datos,
        lineas: lineas.value.map((linea) => ({
            id_producto: linea.producto.id,
            cantidad: linea.cantidad,
        })),
    }));

    if (editando.value) {
        form.put(`/ventas/${props.venta.id}`);
        return;
    }

    // El formulario se limpia al volver a esta pantalla desde el ticket.
    form.post('/ventas', { onSuccess: () => limpiar() });
}
</script>

<template>
    <Head :title="editando ? `Editar venta #${venta.id}` : 'Nueva venta'" />

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">
                    {{ editando ? `Editar venta #${venta.id}` : 'Nueva venta' }}
                </h1>
                <input
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar producto…"
                    class="rounded-lg border border-slate-300 px-4 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                >
            </div>

            <p
                v-if="editando"
                class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            >
                Está corrigiendo una venta ya cobrada. Los productos que ya estaban en el ticket
                conservan el precio con que se cobraron.
            </p>

            <p v-if="form.errors.lineas" class="mb-3 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ form.errors.lineas }}
            </p>

            <div v-if="visibles.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                <article
                    v-for="producto in visibles"
                    :key="producto.id"
                    class="flex flex-col justify-between rounded-xl border-4 bg-white p-3 shadow-sm"
                    :style="{ borderColor: producto.tipo_producto?.color ?? '#cbd5e1' }"
                >
                    <button
                        type="button"
                        class="mb-2 text-left"
                        @click="agregar(producto)"
                    >
                        <span class="block text-sm leading-tight font-semibold">
                            {{ producto.nombre }}
                            <span v-if="!producto.activo" class="text-xs font-normal text-slate-400">(inactivo)</span>
                        </span>
                        <span class="mt-1 block text-xs text-slate-500 tabular-nums">{{ money(producto.precio) }}</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="h-12 w-12 shrink-0 rounded-lg bg-slate-200 text-2xl font-bold text-slate-700 hover:bg-slate-300 active:scale-95 disabled:opacity-40"
                            :disabled="!cantidades[producto.id]"
                            :aria-label="`Quitar una unidad de ${producto.nombre}`"
                            @click="quitar(producto)"
                        >
                            −
                        </button>
                        <span class="flex-1 text-center text-xl font-bold tabular-nums">
                            {{ cantidades[producto.id] ?? 0 }}
                        </span>
                        <button
                            type="button"
                            class="h-12 w-12 shrink-0 rounded-lg bg-teal-600 text-2xl font-bold text-white hover:bg-teal-700 active:scale-95"
                            :aria-label="`Agregar una unidad de ${producto.nombre}`"
                            @click="agregar(producto)"
                        >
                            +
                        </button>
                    </div>
                </article>
            </div>

            <p v-else class="rounded-xl bg-white px-4 py-10 text-center text-slate-500 shadow">
                {{ productos.length
                    ? 'Ningún producto activo coincide con la búsqueda.'
                    : 'No hay productos activos en el catálogo.' }}
            </p>
        </section>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <form class="space-y-4 rounded-xl bg-white p-5 shadow" @submit.prevent="guardar">
                <h2 class="text-lg font-bold">Detalle</h2>

                <ul v-if="lineas.length" class="divide-y divide-slate-100 text-sm">
                    <li v-for="linea in lineas" :key="linea.producto.id" class="flex justify-between gap-2 py-2">
                        <span class="font-medium">{{ linea.cantidad }} × {{ linea.producto.nombre }}</span>
                        <span class="tabular-nums">{{ money(linea.subtotal) }}</span>
                    </li>
                </ul>
                <p v-else class="py-2 text-sm text-slate-500">Sin productos todavía.</p>

                <div class="flex items-baseline justify-between border-t border-slate-200 pt-3">
                    <span class="text-sm font-medium text-slate-600">Total ({{ unidades }} u.)</span>
                    <span class="text-2xl font-bold tabular-nums">{{ money(total) }}</span>
                </div>

                <div>
                    <label for="cliente" class="mb-1 block text-sm font-medium text-slate-700">Cliente</label>
                    <input
                        id="cliente"
                        v-model="form.nombre_cliente"
                        type="text"
                        maxlength="255"
                        placeholder="Cliente Anónimo"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                    >
                    <p v-if="form.errors.nombre_cliente" class="mt-1 text-sm text-red-600">
                        {{ form.errors.nombre_cliente }}
                    </p>
                </div>

                <fieldset>
                    <legend class="mb-1 block text-sm font-medium text-slate-700">Forma de pago</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label
                            v-for="tipo in tiposPago"
                            :key="tipo.id"
                            class="cursor-pointer rounded-lg border-2 px-3 py-3 text-center text-sm font-semibold transition"
                            :class="form.id_tipo_pago === tipo.id
                                ? 'border-teal-600 bg-teal-50 text-teal-800'
                                : 'border-slate-200 text-slate-600 hover:border-slate-300'"
                        >
                            <input v-model="form.id_tipo_pago" type="radio" :value="tipo.id" class="sr-only">
                            {{ tipo.nombre }}
                        </label>
                    </div>
                    <p v-if="form.errors.id_tipo_pago" class="mt-1 text-sm text-red-600">
                        {{ form.errors.id_tipo_pago }}
                    </p>
                </fieldset>

                <div>
                    <label for="paga-con" class="mb-1 block text-sm font-medium text-slate-700">Paga con</label>
                    <input
                        id="paga-con"
                        v-model="pagaCon"
                        type="number"
                        min="0"
                        step="0.01"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-right tabular-nums focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                        @input="pagaConTocado = true"
                    >
                </div>

                <div class="flex items-baseline justify-between rounded-lg bg-slate-50 px-3 py-2">
                    <span class="text-sm font-medium text-slate-600">Vuelto</span>
                    <span
                        class="text-lg font-bold tabular-nums"
                        :class="vuelto < 0 ? 'text-red-600' : 'text-slate-900'"
                    >
                        {{ money(vuelto) }}
                    </span>
                </div>

                <label v-if="editando" class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5">
                    <input
                        v-model="form.reimprimir"
                        type="checkbox"
                        class="h-5 w-5 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                    >
                    <span class="text-sm font-medium text-slate-700">Reimprimir el ticket</span>
                </label>

                <div class="space-y-2 pt-1">
                    <button
                        type="submit"
                        :disabled="form.processing || lineas.length === 0"
                        class="w-full rounded-lg bg-teal-600 px-4 py-3 font-semibold text-white hover:bg-teal-700 disabled:opacity-50"
                    >
                        {{ editando ? 'Guardar cambios' : 'Guardar e imprimir' }}
                    </button>
                    <Link
                        v-if="editando"
                        href="/ventas/create"
                        class="block w-full rounded-lg bg-slate-100 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-200"
                    >
                        Cancelar
                    </Link>
                    <button
                        v-else
                        type="button"
                        class="w-full rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-200"
                        @click="limpiar"
                    >
                        Limpiar
                    </button>
                </div>
            </form>
        </aside>
    </div>

    <UltimaVentaBurbuja v-if="ultimaVenta" :venta="ultimaVenta" />
</template>
