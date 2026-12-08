
const reducirMovimiento = matchMedia("(prefers-reduced-motion: reduce)").matches;

// AVISAR QUE JAVASCRIPT CARGO
document.documentElement.classList.add("js");


// FOTOS DIFUMINADAS Y SE ENFOCAN UNA TRAS OTRA
document.querySelectorAll(".foto img").forEach((imagen, n) => {

    imagen.classList.add("carga");

    const mostrar = () => {
        setTimeout(() => imagen.classList.add("lista"), reducirMovimiento ? 0 : 80 + n * 110);
    };

    if (imagen.complete) {
        mostrar();
    } else {
        imagen.addEventListener("load", mostrar);
        imagen.addEventListener("error", mostrar);
    }

});


// ELEMENTOS QUE APARECEN MIENTRAS SCROLLEO
const selector = ".portada__texto, .titulo-seccion, .tarjeta, .encabezado-pagina, .caja, .formulario, .foto--ancha, .footer, .filtros";

const observador = ("IntersectionObserver" in window && !reducirMovimiento)
    ? new IntersectionObserver((entradas) => {

        entradas.forEach((entrada) => {

            if (entrada.isIntersecting) {
                entrada.target.classList.add("visible");
                observador.unobserve(entrada.target);
            }

        });

    }, { threshold: 0.12 })
    : null;


document.querySelectorAll(selector).forEach((elemento, n) => {

    elemento.classList.add("rv");

    elemento.style.setProperty("--retraso", (n % 3) * 0.12 + "s");

    if (observador) {
        observador.observe(elemento);
    } else {
        elemento.classList.add("visible");
    }

});


// MENU QUE SE OCULTA AL SCROLLEAR
const menu = document.querySelector("header.contenedor");

let ultimaPosicion = 0;

if (menu) {

    addEventListener("scroll", () => {

        const posicion = window.scrollY;

        menu.classList.toggle("sombra", posicion > 10);

        menu.classList.toggle(
            "oculto",
            posicion > ultimaPosicion && posicion > 160
        );

        ultimaPosicion = posicion;

    }, { passive: true });

}


// =========================================
// BUSCADOR Y FILTROS DEL CATALOGO
// =========================================

const buscador = document.querySelector("#buscador");
const tarjetas = document.querySelectorAll(".grid .tarjeta[data-grupo]");

if (buscador && tarjetas.length) {

    const chips = document.querySelectorAll(".filtros__grupos .chip");
    const estado = document.querySelector("#estado-filtros");
    const vacio = document.querySelector(".sin-resultados");
    const limpiarBoton = document.querySelector(".limpiar-filtros");

    let grupoActivo = "todo";

    const limpiar = (texto) => texto
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();

    const catalogo = Array.from(tarjetas).map((tarjeta) => ({
        tarjeta,
        grupo: tarjeta.dataset.grupo,
        texto: limpiar(tarjeta.textContent)
    }));

    // MOSTRAR PRODUCTOS SEGUN BUSQUEDA Y CATEGORIA
    const filtrar = () => {

        const palabras = limpiar(buscador.value)
            .split(/\s+/)
            .filter(Boolean);

        let visibles = 0;

        catalogo.forEach(({ tarjeta, grupo, texto }) => {

            const coincideCategoria =
                grupoActivo === "todo" || grupo === grupoActivo;

            const coincideTexto =
                palabras.every(palabra => texto.includes(palabra));

            const mostrar = coincideCategoria && coincideTexto;

            tarjeta.hidden = !mostrar;

            if (mostrar) {
                visibles++;
                tarjeta.classList.add("visible");
            }

        });

        if (vacio) {
            vacio.hidden = visibles > 0;
        }

        if (estado) {
            estado.textContent =
                "Mostrando " + visibles +
                " de " + catalogo.length + " prendas.";
        }

    };

    // BUSCADOR
    buscador.addEventListener("input", filtrar);

    // BOTONES DE CATEGORIAS
    chips.forEach((chip) => {

        chip.addEventListener("click", () => {

            grupoActivo = chip.dataset.filtro;

            chips.forEach((otro) => {
                otro.setAttribute(
                    "aria-pressed",
                    String(otro === chip)
                );
            });

            filtrar();

        });

    });

    // LIMPIAR FILTROS
    if (limpiarBoton) {

        limpiarBoton.addEventListener("click", () => {

            buscador.value = "";
            grupoActivo = "todo";

            chips.forEach((chip) => {
                chip.setAttribute(
                    "aria-pressed",
                    String(chip.dataset.filtro === "todo")
                );
            });

            filtrar();
            buscador.focus();

        });

    }

    filtrar();

}

// CONTENEDOR DE PRENDAS

const contenedorPrendas = document.getElementById("contenedorPrendas");

const botonAgregar = document.getElementById("agregarPrenda");


// RESUMEN
const cantidadPrendas = document.getElementById("cantidadPrendas");

const totalResumen = document.getElementById("totalResumen");

const totalVenta = document.getElementById("totalVenta");

const saldoVenta = document.getElementById("saldoVenta");

const campoAbono = document.getElementById("abono");

const formularioVenta = document.getElementById("formularioVenta");


// FORMATO DE DINERO
function formatoDinero(cantidad) {

    return cantidad.toLocaleString("es-MX", {
        style: "currency",
        currency: "MXN"
    });

}


// FUNCIONES DE VENTA
if (
    botonAgregar &&
    contenedorPrendas &&
    campoAbono &&
    cantidadPrendas &&
    totalResumen &&
    totalVenta &&
    saldoVenta &&
    typeof productosDisponibles !== "undefined"
) {


    // AGREGAR PRENDA
    function agregarPrenda() {

        let fila = document.createElement("div");

        fila.className = "venta-prenda";

        fila.innerHTML = `
            <div class="prenda-superior">

                <select class="seleccionar-producto" required>
                    <option value="">Selecciona una prenda</option>

                    ${productosDisponibles.map(producto => `
                        <option value="${producto.id}">
                            ${producto.nombre}
                        </option>
                    `).join("")}

                </select>

                <button type="button" class="quitar-prenda">×</button>

            </div>

            <div class="prenda-inferior">

                <select class="seleccionar-variante" name="id_variante[]" required>
                    <option value="">Selecciona talla y color</option>
                </select>

                <input
                    type="number"
                    name="cantidad[]"
                    class="cantidad-prenda"
                    min="1"
                    value="1"
                    required>

                <span class="precio-prenda">$0.00</span>

            </div>

            <small class="disponibilidad-prenda"></small>
        `;

        contenedorPrendas.appendChild(fila);

        configurarPrenda(fila);

    }


    // CONFIGURAR SELECTORES
    function configurarPrenda(fila) {

        const productoSelect = fila.querySelector(".seleccionar-producto");

        const varianteSelect = fila.querySelector(".seleccionar-variante");

        const cantidadInput = fila.querySelector(".cantidad-prenda");

        const precioTexto = fila.querySelector(".precio-prenda");

        const disponibilidad = fila.querySelector(".disponibilidad-prenda");


        productoSelect.addEventListener("change", function () {

            varianteSelect.innerHTML = `
                <option value="">Selecciona talla y color</option>
            `;

            let producto = productosDisponibles.find(
                p => p.id == this.value
            );

            if (producto) {

                producto.variantes.forEach(variante => {

                    let opcion = document.createElement("option");

                    opcion.value = variante.id_variante;

                    opcion.textContent =
                        variante.talla + " · " +
                        variante.color + " · " +
                        variante.existencias + " disponibles";

                    opcion.dataset.stock = variante.existencias;

                    varianteSelect.appendChild(opcion);

                });

                precioTexto.textContent = formatoDinero(
                    Number(producto.precio)
                );

            } else {

                precioTexto.textContent = "$0.00";

            }

            disponibilidad.textContent = "";

            actualizarResumen();

        });


        varianteSelect.addEventListener("change", function () {

            let opcion = this.options[this.selectedIndex];

            if (opcion.value !== "") {

                let stock = Number(opcion.dataset.stock);

                cantidadInput.max = stock;

                cantidadInput.value = 1;

                disponibilidad.textContent =
                    "Disponible: " + stock + " piezas";

            } else {

                disponibilidad.textContent = "";

            }

            actualizarResumen();

        });


        cantidadInput.addEventListener("input", actualizarResumen);


        fila.querySelector(".quitar-prenda").addEventListener("click", function () {

            fila.remove();

            actualizarResumen();

        });

    }


    // CALCULAR TOTAL Y SALDO
    function actualizarResumen() {

        let total = 0;

        let cantidad = 0;

        document.querySelectorAll(".venta-prenda").forEach(fila => {

            const productoSelect = fila.querySelector(".seleccionar-producto");

            const varianteSelect = fila.querySelector(".seleccionar-variante");

            const cantidadInput = fila.querySelector(".cantidad-prenda");

            let producto = productosDisponibles.find(
                p => p.id == productoSelect.value
            );

            let variante = varianteSelect.value;

            if (producto && variante) {

                let unidades = Math.max(
                    0,
                    Number(cantidadInput.value)
                );

                total += Number(producto.precio) * unidades;

                cantidad += unidades;

            }

        });


        let abono = Math.max(0, Number(campoAbono.value));

        if (abono > total) {
            abono = total;
        }

        cantidadPrendas.textContent = cantidad + " prendas";

        totalResumen.textContent = formatoDinero(total);

        totalVenta.textContent = formatoDinero(total);

        saldoVenta.textContent = formatoDinero(total - abono);

    }


    // EVENTOS
    botonAgregar.addEventListener("click", agregarPrenda);

    campoAbono.addEventListener("input", actualizarResumen);


    // AGREGAR LA PRIMERA PRENDA
    agregarPrenda();


    // VALIDAR FORMULARIO SOLAMENTE SI EXISTE
    if (formularioVenta) {

        formularioVenta.addEventListener("submit", function (e) {

            let prendas = document.querySelectorAll(".venta-prenda");

            if (prendas.length === 0) {

                e.preventDefault();

                alert("Agrega al menos una prenda.");

                return;

            }

            for (let fila of prendas) {

                let producto = fila.querySelector(".seleccionar-producto").value;

                let varianteSelect = fila.querySelector(".seleccionar-variante");

                let variante = varianteSelect.value;

                let cantidad = Number(
                    fila.querySelector(".cantidad-prenda").value
                );

                let stock = Number(
                    varianteSelect.selectedOptions[0]?.dataset.stock || 0
                );

                if (
                    !producto ||
                    !variante ||
                    cantidad <= 0 ||
                    cantidad > stock
                ) {

                    e.preventDefault();

                    alert("Revisa las prendas y sus existencias.");

                    return;

                }

            }

        });

    }

}
