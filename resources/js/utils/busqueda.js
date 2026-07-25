import { computed, reactive, ref, toValue } from 'vue';
import { valorDe } from './orden';

/**
 * Filtro de texto para una tabla: deja las filas donde alguno de los campos
 * indicados contiene lo que se escribió.
 *
 * @param  filas  arreglo (o computed) con las filas de la tabla
 * @param  campos  rutas ('nombre', 'tipo_pago.nombre') o funciones por fila
 */
export function useBusqueda(filas, campos) {
    const texto = ref('');

    const filtradas = computed(() => {
        const original = toValue(filas) ?? [];
        const buscado = normalizar(texto.value);
        if (!buscado) return original;

        return original.filter((fila) =>
            campos.some((campo) => normalizar(valorDe(fila, campo)).includes(buscado)));
    });

    // reactive() para leer `buscador.texto` sin `.value` en la plantilla.
    return reactive({ texto, filtradas });
}

const ACENTOS = /[̀-ͯ]/g;

/**
 * En la caja se escribe rápido y sin acentos: "cafe" tiene que encontrar
 * "CAFÉ" y "prestinos" a "PRESTIÑOS".
 */
function normalizar(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(ACENTOS, '');
}
