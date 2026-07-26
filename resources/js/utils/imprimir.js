// Impresión en hoja completa de una sección de la pantalla (reportes en PDF).
//
// Las reglas de @media print de la app son globales y están hechas para el
// ticket de 76.2 mm: llamar a window.print() desde el reporte lo sacaría en
// papel de rollo y con todo oculto. Por eso el bloque a imprimir se copia a un
// iframe aparte, con los estilos de la app más su propio tamaño de página.

const HOJA = `
    @page { size: A4 portrait; margin: 14mm; }

    html, body {
        background: #fff;
        /* Los recuadros del reporte pierden sentido sin su color de fondo. */
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Las reglas del ticket esconden todo lo que no sea el ticket. */
    body, body * { visibility: visible !important; }

    /* En papel las sombras solo ensucian, y ninguna fila se parte a la mitad. */
    * { box-shadow: none !important; }
    tr { break-inside: avoid; }
    thead { display: table-header-group; }
`;

// Ancho de A4 a 96 ppp: el iframe se maqueta como la hoja, no como una ventana
// de cero píxeles, para que los breakpoints responsivos den el mismo resultado.
const ANCHO_A4 = 794;
const ALTO_A4 = 1123;

export function imprimirHoja(nodo, { titulo = document.title } = {}) {
    if (!nodo) return;

    const marco = document.createElement('iframe');
    marco.setAttribute('aria-hidden', 'true');
    marco.style.cssText =
        `position:fixed;left:-10000px;top:0;width:${ANCHO_A4}px;height:${ALTO_A4}px;border:0;`;
    document.body.appendChild(marco);

    const doc = marco.contentDocument;
    doc.open();
    doc.write('<!doctype html><html lang="es"><head><meta charset="utf-8"></head><body></body></html>');
    doc.close();
    // Chrome propone este texto como nombre del PDF al guardarlo.
    doc.title = titulo;

    // Se reutilizan las hojas de estilo de la app para que el papel se parezca
    // a la pantalla; las <link> hay que esperarlas o saldría todo sin formato.
    const pendientes = [];

    document.querySelectorAll('link[rel="stylesheet"], style').forEach((estilo) => {
        const copia = doc.head.appendChild(estilo.cloneNode(true));
        if (copia.tagName !== 'LINK') return;

        pendientes.push(new Promise((listo) => {
            copia.addEventListener('load', listo, { once: true });
            copia.addEventListener('error', listo, { once: true });
        }));
    });

    const propios = doc.createElement('style');
    propios.textContent = HOJA;
    doc.head.appendChild(propios);

    doc.body.appendChild(doc.importNode(nodo, true));

    Promise.all(pendientes).then(() => {
        requestAnimationFrame(() => {
            marco.contentWindow.focus();
            marco.contentWindow.print();
            // print() es modal: cuando devuelve, el diálogo ya se cerró.
            setTimeout(() => marco.remove(), 500);
        });
    });
}
