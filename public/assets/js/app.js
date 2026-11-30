/*
 * =====================================================
 * Carpintería Carpin – public/assets/js/app.js
 * Mejoras de la interfaz con JavaScript nativo. Las reglas
 * de negocio viven en el servidor; aquí solo se mejora la
 * experiencia (SRS 14.3, regla 8):
 *   - campana de notificaciones que se actualiza cada 60 s;
 *   - confirmación antes de acciones irreversibles (RNF-07);
 *   - botones de imprimir;
 *   - mostrar u ocultar bloques de formularios;
 *   - bloqueo de caracteres no válidos en campos con formato;
 *   - formas de pago permitidas según el rol y su campo de tarifa;
 *   - cuenta regresiva del tiempo de secado;
 *   - abrir la pestaña indicada en la dirección (#actividades).
 * =====================================================
 */

"use strict";

/* ===== Configuración ===== */

// Cada cuánto se consulta la campana (RF-62)
const INTERVALO_CAMPANA_MS = 60000;

// Cada cuánto se actualiza la cuenta regresiva del secado
const INTERVALO_CUENTA_MS = 30000;

// URL base del sistema, ej. "http://localhost/carpin/public"
const URL_BASE = document.body.dataset.urlBase || "";


/* ===== Campana de notificaciones (RF-60 a RF-62) ===== */

/**
 * Pide al servidor las notificaciones y actualiza la campana.
 * La petición lleva el encabezado X-Carpin-Sondeo para que no
 * cuente como actividad del usuario (RF-02).
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function actualizarCampana() {
    const url = URL_BASE + "/notificaciones/json";

    fetch(url, {
        credentials: "same-origin",
        headers: {
            "Accept": "application/json",
            "X-Carpin-Sondeo": "1"
        }
    })
        .then(respuesta => {
            // Sesión vencida: se regresa al inicio de sesión
            if (respuesta.status === 401) {
                window.location.href = URL_BASE + "/login";
                return null;
            }

            return respuesta.json();
        })
        .then(datos => {
            if (datos !== null) {
                dibujarCampana(datos);
            }
        })
        .catch(error => {
            console.log("No se pudieron consultar las notificaciones:", error);
        });
}

/**
 * Dibuja el contador y la lista de la campana.
 *
 * Recibe: datos, objeto con sinLeer y notificaciones.
 * Devuelve: nada.
 */
function dibujarCampana(datos) {
    const contador = document.getElementById("campanaContador");
    const lista = document.getElementById("campanaLista");

    if (contador === null || lista === null) {
        return;
    }

    // Contador de no leídas
    contador.textContent = datos.sinLeer;
    contador.hidden = datos.sinLeer === 0;

    // Lista de las más recientes
    lista.replaceChildren();

    if (datos.notificaciones.length === 0) {
        const vacia = document.createElement("p");
        vacia.className = "campana__vacia";
        vacia.textContent = "No tienes notificaciones.";
        lista.appendChild(vacia);
        return;
    }

    datos.notificaciones.forEach(notificacion => {
        lista.appendChild(crearElementoCampana(notificacion));
    });
}

/**
 * Crea un aviso de la campana: un formulario que, al pulsarlo,
 * marca la notificación como leída y abre su enlace.
 *
 * Recibe: notificacion, objeto con id, mensaje, fecha y leida.
 * Devuelve: el elemento <form> listo para agregarse.
 */
function crearElementoCampana(notificacion) {
    const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;

    const formulario = document.createElement("form");
    formulario.method = "post";
    formulario.action = URL_BASE + "/notificaciones/" + notificacion.id + "/leer";

    const campoToken = document.createElement("input");
    campoToken.type = "hidden";
    campoToken.name = "_csrf";
    campoToken.value = tokenCsrf;

    const boton = document.createElement("button");
    boton.type = "submit";
    boton.className = "campana__elemento";

    if (!notificacion.leida) {
        boton.classList.add("campana__elemento--nueva");
    }

    const mensaje = document.createElement("span");
    mensaje.className = "campana__mensaje";
    mensaje.textContent = notificacion.mensaje;

    const fecha = document.createElement("span");
    fecha.className = "campana__fecha";
    fecha.textContent = notificacion.fecha;

    boton.append(mensaje, fecha);
    formulario.append(campoToken, boton);

    return formulario;
}


/* ===== Confirmación de acciones irreversibles (RNF-07) ===== */

/**
 * Pide confirmación antes de enviar los formularios que tienen
 * el atributo data-confirmar.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararConfirmaciones() {
    document.querySelectorAll("form[data-confirmar]").forEach(formulario => {
        formulario.addEventListener("submit", evento => {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });
}


/* ===== Botones de imprimir ===== */

/**
 * Hace que los botones con data-imprimir abran el cuadro de impresión.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararImpresion() {
    document.querySelectorAll("[data-imprimir]").forEach(boton => {
        boton.addEventListener("click", () => {
            window.print();
        });
    });
}


/* ===== Mostrar u ocultar bloques de un formulario ===== */

/**
 * Para los radios con data-muestra y data-oculta: al elegirlos,
 * muestra un bloque y oculta otro (ej. cliente nuevo / existente).
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararBloquesAlternos() {
    document.querySelectorAll("input[type=radio][data-muestra]").forEach(radio => {
        radio.addEventListener("change", () => {
            const mostrar = document.querySelector(radio.dataset.muestra);
            const ocultar = document.querySelector(radio.dataset.oculta);

            if (radio.checked && mostrar !== null && ocultar !== null) {
                mostrar.hidden = false;
                ocultar.hidden = true;
            }
        });
    });
}


/* ===== Formas de pago según el rol ===== */

/**
 * En los formularios de usuario, deja disponibles solo las formas de
 * pago que permite el rol elegido. El servidor también lo valida.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararFormasDePago() {
    document.querySelectorAll("select[data-formas-por-rol]").forEach(selectorRol => {
        const formasPorRol = JSON.parse(selectorRol.dataset.formasPorRol);
        const selectorForma = document.querySelector(selectorRol.dataset.selectorForma);

        if (selectorForma === null) {
            return;
        }

        const aplicarRol = () => {
            const permitidas = formasPorRol[selectorRol.value];

            // Sin rol elegido: todas las opciones disponibles
            if (permitidas === undefined) {
                selectorForma.disabled = false;
                return;
            }

            // Administrador: sin forma de pago
            selectorForma.disabled = permitidas.length === 0;

            Array.from(selectorForma.options).forEach(opcion => {
                if (opcion.value !== "") {
                    opcion.disabled = !permitidas.includes(opcion.value);
                }
            });

            const opcionActual = selectorForma.selectedOptions[0];

            if (selectorForma.disabled || (opcionActual && opcionActual.disabled)) {
                selectorForma.value = "";
            }
        };

        selectorRol.addEventListener("change", aplicarRol);
        aplicarRol();
    });
}


/* ===== Campos de tarifa según la forma de pago (HU-30) ===== */

/**
 * En el formulario de forma de pago de un trabajador, muestra solo el
 * campo que corresponde: tarifa por hora, salario diario o la nota de
 * pago por proyecto (elementos con data-forma-pago).
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararCamposFormaPago() {
    const campos = document.querySelectorAll("[data-forma-pago]");
    const selector = document.getElementById("forma_pago");

    if (campos.length === 0 || selector === null) {
        return;
    }

    const mostrarCampo = () => {
        campos.forEach(campo => {
            campo.hidden = campo.dataset.formaPago !== selector.value;
        });
    };

    selector.addEventListener("change", mostrarCampo);
    mostrarCampo();
}


/* ===== Cuenta regresiva del secado (RF-27) ===== */

/**
 * Convierte segundos en un texto como "3 h 20 min".
 *
 * Recibe: segundos, tiempo restante.
 * Devuelve: el texto del tiempo restante.
 */
function textoTiempoRestante(segundos) {
    const horas = Math.floor(segundos / 3600);
    const minutos = Math.ceil((segundos % 3600) / 60);

    if (horas === 0) {
        return minutos + " min";
    }

    return horas + " h " + minutos + " min";
}

/**
 * Actualiza cada elemento con data-fin-secado (fecha ISO de término)
 * con el tiempo que falta, o "Cumplido" si ya terminó.
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function actualizarCuentasRegresivas() {
    document.querySelectorAll("[data-fin-secado]").forEach(elemento => {
        const fin = new Date(elemento.dataset.finSecado).getTime();
        const restante = Math.floor((fin - Date.now()) / 1000);

        if (restante <= 0) {
            elemento.textContent = "Cumplido";
            elemento.classList.add("cuadro-produccion__valor--cumplido");
            return;
        }

        elemento.textContent = textoTiempoRestante(restante);
    });
}


/* ===== Pestaña indicada en la dirección ===== */

/**
 * Si la dirección termina en #nombre y existe una pestaña con ese
 * destino, la abre (ej. /proyectos/5#actividades).
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function abrirPestanaDeDireccion() {
    if (window.location.hash === "" || typeof bootstrap === "undefined") {
        return;
    }

    const selector = '[data-bs-toggle="tab"][data-bs-target="' + window.location.hash + '"]';
    const pestana = document.querySelector(selector);

    if (pestana !== null) {
        bootstrap.Tab.getOrCreateInstance(pestana).show();
    }
}


/* ===== Campos con formato: bloqueo de caracteres no válidos ===== */

// Caracteres que acepta cada tipo de campo (data-solo); el servidor
// vuelve a validar todo (app/core/Validacion.php)
const CARACTERES_PERMITIDOS = {
    letras: /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' -]/u,
    digitos: /[0-9]/,
    decimal: /[0-9.]/,
    folio: /[A-Za-z0-9\-/.]/,
    referencia: /[A-Za-z0-9 \-/.]/,
    granulado: /[0-9 -]/,
    usuario: /[A-Za-z0-9._]/,
    texto: /[\p{L}0-9 .,;:\-–_/()#"'°%&+×]/u,
};

/**
 * Limpia el valor de un campo con data-solo: quita los caracteres que no
 * acepta y, en los decimales, deja un solo punto y los decimales que
 * indique data-decimales (2 por omisión).
 *
 * Recibe: campo, elemento input.
 * Devuelve: nada.
 */
function limpiarCampoRestringido(campo) {
    const permitido = CARACTERES_PERMITIDOS[campo.dataset.solo];
    let valor = Array.from(campo.value).filter(letra => permitido.test(letra)).join("");

    if (campo.dataset.solo === "decimal") {
        const decimales = parseInt(campo.dataset.decimales || "2", 10);
        const [entero, ...resto] = valor.split(".");

        valor = (resto.length > 0) ? entero + "." + resto.join("").slice(0, decimales) : entero;
    }

    if (valor !== campo.value) {
        campo.value = valor;
    }
}

/**
 * Devuelve el campo con data-solo de un evento, si tiene una regla conocida.
 *
 * Recibe: evento, evento de teclado o de entrada.
 * Devuelve: el input, o null si no aplica.
 */
function campoRestringido(evento) {
    const campo = evento.target;
    const esRestringido = campo instanceof HTMLInputElement
        && CARACTERES_PERMITIDOS[campo.dataset.solo] !== undefined;

    return esRestringido ? campo : null;
}

/**
 * Bloquea al escribir o pegar los caracteres que no acepta cada campo con
 * data-solo (nombres, teléfonos, montos, folios, etc.). Escucha en todo el
 * documento para cubrir también los renglones que se agregan después
 * (presupuestos).
 *
 * Recibe: nada.
 * Devuelve: nada.
 */
function prepararCamposRestringidos() {
    document.addEventListener("beforeinput", evento => {
        const campo = campoRestringido(evento);
        const texto = evento.data;

        // Solo se detiene la tecla suelta no válida; lo pegado o insertado en
        // bloque entra y "input" le quita únicamente los caracteres no válidos
        if (campo === null || texto === null || Array.from(texto).length !== 1) {
            return;
        }

        if (!CARACTERES_PERMITIDOS[campo.dataset.solo].test(texto)) {
            evento.preventDefault();
        }
    });

    document.addEventListener("input", evento => {
        const campo = campoRestringido(evento);

        if (campo !== null) {
            limpiarCampoRestringido(campo);
        }
    });

    // Al pegar se limpia primero y después se respeta maxlength, para que
    // "228-123-4567" quede como "2281234567" y no se recorte de más
    document.addEventListener("paste", evento => {
        const campo = campoRestringido(evento);

        if (campo === null) {
            return;
        }

        const permitido = CARACTERES_PERMITIDOS[campo.dataset.solo];
        const pegado = Array.from(evento.clipboardData.getData("text"))
            .filter(letra => permitido.test(letra))
            .join("");
        const inicio = campo.selectionStart ?? campo.value.length;
        const fin = campo.selectionEnd ?? campo.value.length;
        const maximo = (campo.maxLength > 0) ? campo.maxLength : Infinity;
        const espacio = maximo - (campo.value.length - (fin - inicio));

        evento.preventDefault();
        campo.setRangeText(pegado.slice(0, Math.max(0, espacio)), inicio, fin, "end");
        limpiarCampoRestringido(campo);
    });
}


/* ===== Inicio ===== */

document.addEventListener("DOMContentLoaded", () => {
    prepararCamposRestringidos();
    prepararConfirmaciones();
    prepararImpresion();
    prepararBloquesAlternos();
    prepararFormasDePago();
    prepararCamposFormaPago();
    abrirPestanaDeDireccion();

    if (document.querySelector("[data-fin-secado]") !== null) {
        actualizarCuentasRegresivas();
        window.setInterval(actualizarCuentasRegresivas, INTERVALO_CUENTA_MS);
    }

    if (document.getElementById("campanaLista") !== null) {
        actualizarCampana();
        window.setInterval(actualizarCampana, INTERVALO_CAMPANA_MS);
    }
});
