// RNF-03 / RN-20: los importes se muestran en colones costarricenses.
const colones = new Intl.NumberFormat('es-CR', {
    style: 'currency',
    currency: 'CRC',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

export function money(valor) {
    return colones.format(Number(valor) || 0);
}

const fechaHora = new Intl.DateTimeFormat('es-CR', {
    dateStyle: 'short',
    timeStyle: 'short',
});

export function fecha(valor) {
    if (!valor) return '';
    return fechaHora.format(new Date(valor));
}
