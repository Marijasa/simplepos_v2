<script setup>
const texto = defineModel({ type: String, default: '' });

defineProps({
    placeholder: { type: String, default: 'Buscar…' },
    // Cuántas filas quedaron a la vista, para avisar mientras se escribe.
    resultados: { type: Number, default: null },
    total: { type: Number, default: null },
});
</script>

<template>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:max-w-sm">
            <svg
                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                viewBox="0 0 20 20"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <circle cx="9" cy="9" r="6" />
                <path d="m14 14 4 4" stroke-linecap="round" />
            </svg>
            <input
                v-model="texto"
                type="search"
                :placeholder="placeholder"
                class="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 shadow-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
            >
        </div>

        <p v-if="texto && resultados !== null" class="text-sm text-slate-500" role="status" aria-live="polite">
            {{ resultados }} de {{ total }}
        </p>
    </div>
</template>
