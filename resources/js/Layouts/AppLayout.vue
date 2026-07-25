<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

// RF-26: barra de navegación de la caja.
const enlaces = [
    { href: '/ventas', label: 'Ventas' },
    { href: '/ventas/create', label: 'Nueva venta' },
    { href: '/productos', label: 'Productos' },
    { href: '/productos/create', label: 'Nuevo producto' },
    { href: '/totales', label: 'Totales' },
];

const page = usePage();
const ruta = computed(() => page.url.split('?')[0]);

const activo = (href) => {
    if (ruta.value === href) return true;
    // "Ventas" y "Productos" también se marcan en sus subrutas (detalle, editar),
    // pero no cuando la subruta es el formulario de alta, que tiene su propio enlace.
    if (href !== '/ventas' && href !== '/productos') return false;

    return ruta.value.startsWith(`${href}/`) && !ruta.value.endsWith('/create');
};

// RD-12: mensajes de estado tras cada operación.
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
</script>

<template>
    <div class="min-h-screen bg-slate-100">
        <!-- La barra acompaña el scroll: la caja siempre queda a un clic. -->
        <header class="no-imprimir sticky top-0 z-50 bg-slate-900 text-white shadow">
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

        <div
            v-if="aviso"
            class="no-imprimir mx-auto mt-4 max-w-6xl px-4"
            role="status"
            aria-live="polite"
        >
            <div
                class="rounded-lg border px-4 py-3 text-sm font-medium"
                :class="aviso.tipo === 'success'
                    ? 'border-teal-200 bg-teal-50 text-teal-800'
                    : 'border-red-200 bg-red-50 text-red-800'"
            >
                {{ aviso.texto }}
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <slot />
        </main>
    </div>
</template>
