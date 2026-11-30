/*
 * =====================================================
 * Carpintería Carpin – public/assets/js/presupuesto.js
 * Formulario de presupuesto (CU-13): agrega y quita
 * renglones de material y muestra el cálculo RN-14
 * mientras se captura:
 *   M = Σ (cantidad × costo); MO = M × %MO;
 *   Ganancia = (M + MO) × %G; Total = M + MO + Ganancia.
 * Es solo una vista previa: el servidor vuelve a calcular
 * todo al guardar.
 * =====================================================
 */

"use strict";

/* ===== Formato de importes ===== */

/**
 * Convierte centavos en texto de moneda, ej. 182000 → "$1,820.00".
 *
 * Recibe: centavos, número entero.
 * Devuelve: texto con el importe.
 */
function textoDinero(centavos) {
    return "$" + (centavos / 100).toLocaleString("es-MX", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

/**
 * Convierte un número capturado a centésimas (enteros) para no
 * acumular errores de redondeo.
 *
 * Recibe: valor, texto o número.
 * Devuelve: el valor × 100 redondeado (0 si no es número).
 */
function aCentesimas(valor) {
    const numero = parseFloat(valor);

    return Number.isFinite(numero) ? Math.round(numero * 100) : 0;
}


/* ===== Cálculo ===== */

/**
 * Recalcula el subtotal de cada renglón y el resumen RN-14.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function recalcularPresupuesto() {
    const resumen = document.getElementById("resumenPresupuesto");
    const pctManoObra = parseFloat(resumen.dataset.pctManoObra) || 0;
    const pctGanancia = parseFloat(resumen.dataset.pctGanancia) || 0;
    let materiales = 0;

    document.querySelectorAll("#renglonesPresupuesto [data-renglon]").forEach(renglon => {
        const opcion = renglon.querySelector("[data-material]").selectedOptions[0];
        const costo = aCentesimas(opcion ? opcion.dataset.costo : 0);
        const cantidad = aCentesimas(renglon.querySelector("[data-cantidad]").value);
        const subtotal = cantidad > 0 ? Math.round(cantidad * costo / 100) : 0;

        renglon.querySelector("[data-subtotal]").textContent = textoDinero(subtotal);
        materiales += subtotal;
    });

    const manoObra = Math.round(materiales * pctManoObra / 100);
    const ganancia = Math.round((materiales + manoObra) * pctGanancia / 100);
    const valores = {
        materiales: materiales,
        mano_obra: manoObra,
        ganancia: ganancia,
        total: materiales + manoObra + ganancia,
    };

    Object.entries(valores).forEach(([clave, centavos]) => {
        resumen.querySelector(`[data-resumen="${clave}"]`).textContent = textoDinero(centavos);
    });
}


/* ===== Renglones ===== */

/**
 * Agrega un renglón vacío copiando la plantilla.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function agregarRenglon() {
    const plantilla = document.getElementById("plantillaRenglon");
    const contenedor = document.getElementById("renglonesPresupuesto");

    contenedor.appendChild(plantilla.content.cloneNode(true));
    contenedor.lastElementChild.querySelector("[data-material]").focus();
}

/**
 * Quita un renglón. Si es el último, solo lo deja vacío.
 *
 * Recibe: renglon, elemento con data-renglon.
 * Devuelve: nada.
 */
function quitarRenglon(renglon) {
    const contenedor = document.getElementById("renglonesPresupuesto");

    if (contenedor.querySelectorAll("[data-renglon]").length > 1) {
        renglon.remove();
    } else {
        renglon.querySelector("[data-material]").value = "";
        renglon.querySelector("[data-cantidad]").value = "";
    }

    recalcularPresupuesto();
}


/* ===== Inicio ===== */

document.addEventListener("DOMContentLoaded", () => {
    const contenedor = document.getElementById("renglonesPresupuesto");

    if (contenedor === null) {
        return;
    }

    contenedor.addEventListener("input", recalcularPresupuesto);
    contenedor.addEventListener("change", recalcularPresupuesto);
    contenedor.addEventListener("click", evento => {
        const boton = evento.target.closest("[data-quitar]");

        if (boton !== null) {
            quitarRenglon(boton.closest("[data-renglon]"));
        }
    });

    document.getElementById("agregarRenglon").addEventListener("click", agregarRenglon);

    recalcularPresupuesto();
});
