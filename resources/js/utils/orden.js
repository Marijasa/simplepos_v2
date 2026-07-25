import { computed, reactive, ref, toValue } from 'vue';

/**
 * Ordena las filas de una tabla por la columna que elija el usuario.
 *
 * Sin campo seleccionado se respeta el orden que llega del servidor, así que
 * agregar el ordenamiento a una tabla no cambia cómo se ve al entrar.
 *
 * @param  filas  arreglo (o computed) con las filas ya filtradas
 * @param  campoInicial  columna ordenada de entrada; null deja el orden del servidor
 */
export function useOrden(filas, campoInicial = null, direccionInicial = 'asc') {
    const campo = ref(campoInicial);
    const direccion = ref(direccionInicial);

    // Volver a hacer clic en la misma columna invierte la dirección.
    function alternar(nuevo) {
        if (campo.value === nuevo) {
            direccion.value = direccion.value === 'asc' ? 'desc' : 'asc';
            return;
        }

        campo.value = nuevo;
        direccion.value = 'asc';
    }

    const ordenadas = computed(() => {
        const original = toValue(filas) ?? [];
        if (!campo.value) return original;

        const signo = direccion.value === 'asc' ? 1 : -1;

        // Se ordena sobre una copia: las props que llegan de Inertia no se mutan.
        return [...original].sort(
            (a, b) => signo * comparar(valorDe(a, campo.value), valorDe(b, campo.value)),
        );
    });

    // reactive() para que en la plantilla se lea `orden.campo` sin `.value`.
    return reactive({ campo, direccion, alternar, ordenadas });
}

/** Acepta 'nombre', una ruta anidada como 'tipo_producto.nombre' o una función. */
export function valorDe(fila, campo) {
    if (typeof campo === 'function') return campo(fila);

    return campo.split('.').reduce((valor, clave) => valor?.[clave], fila);
}

function comparar(a, b) {
    if (a === b) return 0;
    // Las celdas vacías quedan al final del orden ascendente.
    if (a === null || a === undefined || a === '') return 1;
    if (b === null || b === undefined || b === '') return -1;

    // Precios y cantidades llegan como texto desde la base: se comparan como números.
    const numeroA = Number(a);
    const numeroB = Number(b);
    if (!Number.isNaN(numeroA) && !Number.isNaN(numeroB)) return numeroA - numeroB;

    // Nombres en español: la ñ y los acentos ordenan donde corresponde.
    return String(a).localeCompare(String(b), 'es', { sensitivity: 'base' });
}
