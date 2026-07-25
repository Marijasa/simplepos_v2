<script setup>
import { onBeforeUnmount, onMounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { fecha, money } from "../../utils/format";

const props = defineProps({
    venta: { type: Object, required: true },
    autoImprimir: { type: Boolean, default: false },
});

function imprimir() {
    window.print();
}

// RF-19: tras imprimir la venta recién guardada, la caja vuelve a estar lista.
function alTerminarImpresion() {
    router.visit("/ventas/create");
}

onMounted(() => {
    if (!props.autoImprimir) return;

    window.addEventListener("afterprint", alTerminarImpresion);
    // Un tick para que el ticket esté pintado antes de abrir el diálogo.
    setTimeout(imprimir, 300);
});

onBeforeUnmount(() =>
    window.removeEventListener("afterprint", alTerminarImpresion),
);
</script>

<template>
    <Head :title="`Ticket venta #${venta.id}`" />

    <div
        class="no-imprimir mb-4 flex flex-wrap items-center justify-between gap-3"
    >
        <h1 class="text-2xl font-bold">Ticket de la venta #{{ venta.id }}</h1>
        <div class="flex items-center gap-3">
            <button
                type="button"
                class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700"
                @click="imprimir"
            >
                Imprimir
            </button>
            <Link
                href="/ventas/create"
                class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300"
            >
                Nueva venta
            </Link>
            <Link
                href="/ventas"
                class="text-sm font-medium text-slate-600 hover:underline"
                >Historial</Link
            >
        </div>
    </div>

    <!-- 76.2 mm de ancho: lo que se ve en pantalla es lo que sale impreso. -->
    <div
        class="ticket-imprimible mx-auto w-[76.2mm] bg-white p-4 font-mono text-[13px] leading-snug text-black shadow"
    >
        <!-- El cliente encabeza el ticket: es el dato que se busca al entregar el pedido. -->
        <div class="text-center">
            <p class="text-2xl font-bold">{{ venta.nombre_cliente }}</p>
            <p>Ticket de venta</p>
        </div>

        <hr class="my-2 border-dashed border-black" />

        <p>Venta #: {{ venta.id }}</p>
        <p>Fecha: {{ fecha(venta.fecha_venta) }}</p>
        <p>Pago: {{ venta.tipo_pago?.nombre }}</p>

        <hr class="my-2 border-dashed border-black" />

        <table class="w-full">
            <tbody>
                <tr
                    v-for="linea in venta.lineas"
                    :key="linea.id"
                    class="align-top"
                >
                    <td class="pr-1 whitespace-nowrap font-bold">
                        {{ linea.cantidad }}x
                    </td>
                    <td class="w-full pr-1 font-bold">
                        {{ linea.producto?.nombre }}
                    </td>
                    <td class="text-right whitespace-nowrap">
                        {{ money(linea.cantidad * Number(linea.precio)) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <hr class="my-2 border-dashed border-black" />

        <div class="flex justify-between text-base font-bold">
            <span>TOTAL</span>
            <span>{{ money(venta.total) }}</span>
        </div>

        <p class="mt-3 text-center">¡Gracias por su compra!</p>
    </div>
</template>
