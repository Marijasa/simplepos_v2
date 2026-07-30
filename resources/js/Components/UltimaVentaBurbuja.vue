<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { fecha, money } from '../utils/format';

const props = defineProps({
    venta: { type: Object, required: true },
});

// Lo mismo que duran los avisos del layout, para que la caja se comporte igual.
const VIDA = 5000;

// La burbuja flota sobre la caja: se va sola y el cajero puede adelantarlo.
const visible = ref(true);
let temporizador = null;

// La barra vacía no se anima con JS: se le da el ancho final y el navegador la
// mueve durante VIDA. `corriendo` distingue ese viaje del salto que la vuelve a
// llenar, que debe ser instantáneo.
const restante = ref(100);
const corriendo = ref(false);

function ocultar() {
    visible.value = false;
    clearTimeout(temporizador);
}

// Cada venta reinicia la cuenta. Sin esto, la burbuja de la venta recién hecha
// no aparecería: la anterior ya se había ocultado y el componente se reutiliza.
watch(
    () => props.venta.id,
    async () => {
        visible.value = true;
        corriendo.value = false;
        restante.value = 100;
        clearTimeout(temporizador);

        // Dos cuadros: uno para que el navegador pinte la barra llena y otro
        // para que el cambio a 0 le resulte una transición y no el estado inicial.
        await nextTick();
        requestAnimationFrame(() => requestAnimationFrame(() => {
            corriendo.value = true;
            restante.value = 0;
        }));

        temporizador = setTimeout(ocultar, VIDA);
    },
    { immediate: true },
);

onBeforeUnmount(() => clearTimeout(temporizador));
</script>

<template>
    <!-- Se desvanece en vez de desaparecer de golpe: el cajero está mirando la
         pantalla y un salto en seco se lee como un error. -->
    <Transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-300 ease-in"
        leave-to-class="translate-y-2 opacity-0"
    >
    <div v-if="visible" class="no-imprimir fixed bottom-4 left-4 z-40 w-72 max-w-[calc(100vw-2rem)]">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
            <div class="mb-2 flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Última venta</p>
                    <p class="text-lg font-bold">
                        #{{ venta.id }}
                        <span class="text-base font-semibold tabular-nums">· {{ money(venta.total) }}</span>
                    </p>
                </div>
                <button
                    type="button"
                    class="-mt-1 -mr-1 rounded-lg px-2 py-1 text-lg leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Ocultar la última venta"
                    @click="ocultar"
                >
                    ×
                </button>
            </div>

            <p class="truncate text-sm text-slate-600">{{ venta.nombre_cliente }}</p>
            <p class="text-xs text-slate-500">
                {{ venta.unidades ?? 0 }} u. · {{ venta.tipo_pago?.nombre }} · {{ fecha(venta.fecha_venta) }}
            </p>

            <Link
                :href="`/ventas/${venta.id}/edit`"
                class="mt-3 block rounded-lg bg-slate-900 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-slate-700"
            >
                Editar esta venta
            </Link>

            <!-- Cuánto le queda a la burbuja antes de irse sola. -->
            <div class="-mx-4 -mb-4 mt-4 h-1 bg-slate-100" aria-hidden="true">
                <div
                    class="h-full bg-teal-500 ease-linear"
                    :style="{
                        width: `${restante}%`,
                        transitionProperty: 'width',
                        transitionDuration: corriendo ? `${VIDA}ms` : '0ms',
                    }"
                />
            </div>
        </div>
    </div>
    </Transition>
</template>
