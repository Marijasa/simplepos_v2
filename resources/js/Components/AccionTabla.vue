<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    // Con href navega (Link de Inertia); sin él es un botón que emite el clic.
    href: { type: String, default: null },
    // 'peligro' para lo destructivo, que debe distinguirse de un vistazo.
    tono: { type: String, default: 'neutro' },
});

const tonos = {
    neutro: 'border-slate-300 text-slate-700 hover:border-slate-400 hover:bg-slate-100',
    peligro: 'border-red-200 text-red-700 hover:border-red-300 hover:bg-red-50',
};
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href"
        :type="href ? null : 'button'"
        class="inline-flex items-center rounded-lg border bg-white px-3 py-1.5 text-xs font-semibold shadow-sm transition-colors"
        :class="tonos[tono]"
    >
        <slot />
    </component>
</template>
