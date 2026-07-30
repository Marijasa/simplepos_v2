<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

// RF-26: barra de navegación de la caja.
const enlaces = [
    { href: '/ventas', label: 'Ventas' },
    { href: '/ventas/create', label: 'Nueva venta' },
    { href: '/productos', label: 'Productos' },
    { href: '/productos/create', label: 'Nuevo producto' },
    { href: '/tipos-producto', label: 'Tipos de producto' },
    { href: '/totales', label: 'Totales' },
];

// Estos tienen su propio enlace para dar de alta, así que la sección no se
// marca cuando se está en su formulario de creación.
const conAltaPropia = ['/ventas', '/productos'];

const page = usePage();
const ruta = computed(() => page.url.split('?')[0]);

// Cada sección se marca también en sus subrutas (detalle, editar, alta).
const activo = (href) => {
    if (ruta.value === href) return true;
    if (!ruta.value.startsWith(`${href}/`)) return false;

    return !(conAltaPropia.includes(href) && ruta.value.endsWith('/create'));
};

// RD-12: mensajes de estado tras cada operación. El aviso flota sobre la
// pantalla: al cobrar una venta no debe correr la caja hacia abajo.
const aviso = ref(null);
let temporizador = null;

watch(
    () => page.props.flash,
    (flash) => {
        const mensaje = flash?.success ?? flash?.error;
        if (!mensaje) return;

        aviso.value = { texto: mensaje, tipo: flash.success ? 'success' : 'error' };
        clearTimeout(temporizador);
        temporizador = setTimeout(() => (aviso.value = null), 5000);
    },
    { immediate: true, deep: true },
);

onBeforeUnmount(() => clearTimeout(temporizador));

// La barra crece cuando los enlaces se acomodan en varias filas, así que el
// aviso se cuelga de su alto real en lugar de un margen fijo que la taparía.
const barra = ref(null);
const altoBarra = ref(0);
let observador = null;

onMounted(() => {
    observador = new ResizeObserver(() => {
        altoBarra.value = barra.value?.offsetHeight ?? 0;
    });
    observador.observe(barra.value);
});

onBeforeUnmount(() => observador?.disconnect());
</script>

<template>
    <div class="min-h-screen bg-slate-100">
        <!-- La barra acompaña el scroll: la caja siempre queda a un clic. -->
        <header ref="barra" class="no-imprimir sticky top-0 z-50 bg-slate-900 text-white shadow">
            <nav class="mx-auto flex max-w-6xl flex-wrap items-center gap-2 px-4 py-3">
                <Link href="/" class="mr-4 text-lg font-bold tracking-tight">SimplePOS</Link>
                <Link
                    v-for="enlace in enlaces"
                    :key="enlace.href"
                    :href="enlace.href"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition"
                    :class="activo(enlace.href)
                        ? 'bg-teal-500 text-white'
                        : 'text-slate-300 hover:bg-slate-700 hover:text-white'"
                >
                    {{ enlace.label }}
                </Link>
            </nav>
        </header>

        <!-- Arriba a la derecha: la burbuja de la última venta ocupa la esquina
             inferior izquierda y el botón de cobrar, la columna derecha. -->
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="-translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="-translate-y-2 opacity-0"
        >
            <div
                v-if="aviso"
                class="no-imprimir fixed right-4 z-50 w-80 max-w-[calc(100vw-2rem)]"
                :style="{ top: `${altoBarra + 16}px` }"
                role="status"
                aria-live="polite"
            >
                <div
                    class="flex items-start gap-2 rounded-lg border px-4 py-3 text-sm font-medium shadow-lg"
                    :class="aviso.tipo === 'success'
                        ? 'border-teal-200 bg-teal-50 text-teal-800'
                        : 'border-red-200 bg-red-50 text-red-800'"
                >
                    <span class="flex-1">{{ aviso.texto }}</span>
                    <button
                        type="button"
                        class="-mt-1 -mr-1 rounded-lg px-2 py-1 text-lg leading-none opacity-60 hover:opacity-100"
                        aria-label="Cerrar el aviso"
                        @click="aviso = null"
                    >
                        ×
                    </button>
                </div>
            </div>
        </Transition>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <slot />
        </main>
    </div>
</template>
