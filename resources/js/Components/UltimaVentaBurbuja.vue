<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { fecha, money } from '../utils/format';

defineProps({
    venta: { type: Object, required: true },
});

// La burbuja flota sobre la caja: el cajero puede quitarla de en medio.
const visible = ref(true);
</script>

<template>
    <div v-if="visible" class="no-imprimir fixed bottom-4 left-4 z-40 w-72 max-w-[calc(100vw-2rem)]">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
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
                    @click="visible = false"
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
        </div>
    </div>
</template>
