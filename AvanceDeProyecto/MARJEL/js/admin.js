// MOSTRAR FECHA ACTUAL
const fechaActual = document.getElementById("fechaActual");

if (fechaActual) {

    fechaActual.textContent = new Date().toLocaleDateString("es-MX", {
        day: "numeric",
        month: "long",
        year: "numeric"
    });

}


// MENU PARA CELULARES
const menuMovil = document.getElementById("menuMovil");
const sidebar = document.getElementById("sidebar");

if (menuMovil && sidebar) {

    menuMovil.addEventListener("click", function () {
        sidebar.classList.toggle("sidebar-abierto");
    });

}


// AGREGAR TALLAS, COLORES Y EXISTENCIAS
const botonAgregar = document.getElementById("agregarVariante");
const contenedorVariantes = document.getElementById("contenedor-variantes");

if (botonAgregar && contenedorVariantes) {

    botonAgregar.addEventListener("click", function () {

        const nuevaFila = document.createElement("div");

        nuevaFila.classList.add("fila-variante");

        nuevaFila.innerHTML = `
            <div>
                <label>Talla</label>
                <input
                    type="text"
                    name="talla[]"
                    placeholder="Ej. M"
                    required>
            </div>

            <div>
                <label>Color</label>
                <input
                    type="text"
                    name="color[]"
                    placeholder="Ej. Negro"
                    required>
            </div>

            <div>
                <label>Existencias</label>
                <input
                    type="number"
                    name="existencias[]"
                    min="0"
                    value="0"
                    required>
            </div>

            <button type="button" class="eliminar-variante">
                Eliminar
            </button>
        `;

        contenedorVariantes.appendChild(nuevaFila);

    });

    contenedorVariantes.addEventListener("click", function (evento) {

        if (evento.target.classList.contains("eliminar-variante")) {
            evento.target.parentElement.remove();
        }

    });

}

console.log("JavaScript de agregar productos cargado correctamente");


// REGISTRAR VENTAS

const contenedorPrendas = document.getElementById("contenedorPrendas");
const botonAgregarPrenda = document.getElementById("agregarPrenda");
const formularioVenta = document.getElementById("formularioVenta");
const campoAbono = document.getElementById("abono");


// FORMATO DE DINERO
function formatoDinero(cantidad) {

    return cantidad.toLocaleString("es-MX", {
        style: "currency",
        currency: "MXN"
    });

}


// AGREGAR PRENDA
function agregarPrenda() {

    const fila = document.createElement("div");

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

            <button type="button" class="quitar-prenda">
                ×
            </button>

        </div>

        <div class="prenda-producto-info">

            <img class="imagen-prenda" alt="" style="display:none">

            <span class="nombre-prenda"></span>

        </div>

        <div class="prenda-inferior">

            <select name="id_variante[]" class="seleccionar-variante" required>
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


// CONFIGURAR PRENDA
function configurarPrenda(fila) {

    const productoSelect = fila.querySelector(".seleccionar-producto");
    const varianteSelect = fila.querySelector(".seleccionar-variante");
    const cantidadInput = fila.querySelector(".cantidad-prenda");
    const precioTexto = fila.querySelector(".precio-prenda");
    const disponibilidad = fila.querySelector(".disponibilidad-prenda");
    const imagen = fila.querySelector(".imagen-prenda");
    const nombre = fila.querySelector(".nombre-prenda");


    // SELECCIONAR PRODUCTO
    productoSelect.addEventListener("change", function () {

        const producto = productosDisponibles.find(
            p => p.id == this.value
        );

        varianteSelect.innerHTML =
            '<option value="">Selecciona talla y color</option>';

        cantidadInput.value = 1;
        cantidadInput.removeAttribute("max");

        disponibilidad.textContent = "";


        if (!producto) {

            precioTexto.textContent = formatoDinero(0);
            imagen.style.display = "none";
            imagen.removeAttribute("src");
            nombre.textContent = "";

            actualizarResumen();

            return;

        }


        nombre.textContent = producto.nombre;

        precioTexto.textContent = formatoDinero(producto.precio);


// VISTA PREVIA DE FOTOGRAFIA
document.addEventListener("DOMContentLoaded", function () {

    const imagen = document.getElementById("imagen");
    const vistaPrevia = document.getElementById("vistaPrevia");
    const mensajeFotografia = document.getElementById("mensajeFotografia");

    if (!imagen || !vistaPrevia || !mensajeFotografia) {
        return;
    }

    imagen.addEventListener("change", function () {

        const archivo = this.files[0];

        if (!archivo) {
            return;
        }

        const formatosPermitidos = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!formatosPermitidos.includes(archivo.type)) {

            alert("Selecciona una imagen JPG, PNG o WEBP.");

            this.value = "";
            vistaPrevia.style.display = "none";
            vistaPrevia.src = "";
            mensajeFotografia.style.display = "block";

            return;
        }

        if (archivo.size > 5 * 1024 * 1024) {

            alert("La imagen no debe superar los 5 MB.");

            this.value = "";
            vistaPrevia.style.display = "none";
            vistaPrevia.src = "";
            mensajeFotografia.style.display = "block";

            return;
        }

        const lector = new FileReader();

        lector.onload = function (evento) {

            vistaPrevia.src = evento.target.result;
            vistaPrevia.style.display = "block";
            mensajeFotografia.style.display = "none";

        };

        lector.readAsDataURL(archivo);

    });

});


        // CARGAR TALLAS Y COLORES
        producto.variantes.forEach(variante => {

            const opcion = document.createElement("option");

            opcion.value = variante.id_variante;

            opcion.textContent =
                `${variante.talla} · ${variante.color} · ${variante.existencias} disponibles`;

            opcion.dataset.stock = variante.existencias;

            varianteSelect.appendChild(opcion);

        });

        actualizarResumen();

    });


    // SELECCIONAR TALLA Y COLOR
    varianteSelect.addEventListener("change", function () {

        const opcion = this.options[this.selectedIndex];

        if (opcion.value !== "") {

            const stock = Number(opcion.dataset.stock);

            cantidadInput.max = stock;

            cantidadInput.value = 1;

            disponibilidad.textContent =
                `Disponible: ${stock} piezas`;

        } else {

            cantidadInput.removeAttribute("max");

            disponibilidad.textContent = "";

        }

        actualizarResumen();

    });


    // CAMBIAR CANTIDAD
    cantidadInput.addEventListener("input", actualizarResumen);


    // ELIMINAR PRENDA
    fila.querySelector(".quitar-prenda").addEventListener("click", function () {

        fila.remove();

        actualizarResumen();

    });

}


// ACTUALIZAR RESUMEN
function actualizarResumen() {

    let total = 0;
    let cantidadTotal = 0;

    document.querySelectorAll(".venta-prenda").forEach(fila => {

        const producto = productosDisponibles.find(
            p => p.id == fila.querySelector(".seleccionar-producto").value
        );

        const variante = fila.querySelector(".seleccionar-variante");

        const cantidad = fila.querySelector(".cantidad-prenda");


        if (producto && variante.value) {

            const unidades = Math.max(
                0,
                Number(cantidad.value) || 0
            );

            total += producto.precio * unidades;

            cantidadTotal += unidades;

        }

    });


    const abono = Math.max(
        0,
        Number(campoAbono.value) || 0
    );


    document.getElementById("cantidadPrendas").textContent =
        `${cantidadTotal} prendas`;

    document.getElementById("totalResumen").textContent =
        formatoDinero(total);

    document.getElementById("totalVenta").textContent =
        formatoDinero(total);

    document.getElementById("saldoVenta").textContent =
        formatoDinero(Math.max(0, total - abono));

}


// ACTIVAR FUNCIONES DE VENTAS
if (botonAgregarPrenda && contenedorPrendas) {

    botonAgregarPrenda.addEventListener("click", agregarPrenda);

    campoAbono.addEventListener("input", actualizarResumen);

    agregarPrenda();

}


// VALIDAR FORMULARIO
if (formularioVenta) {

    formularioVenta.addEventListener("submit", function (evento) {

        const filas = document.querySelectorAll(".venta-prenda");

        if (filas.length === 0) {

            evento.preventDefault();

            alert("Agrega al menos una prenda.");

            return;

        }


        for (const fila of filas) {

            const producto =
                fila.querySelector(".seleccionar-producto").value;

            const variante =
                fila.querySelector(".seleccionar-variante");

            const cantidad =
                Number(fila.querySelector(".cantidad-prenda").value);

            const opcion =
                variante.options[variante.selectedIndex];

            const stock =
                Number(opcion?.dataset.stock || 0);


            if (
                !producto ||
                !variante.value ||
                cantidad <= 0 ||
                cantidad > stock
            ) {

                evento.preventDefault();

                alert("Revisa las prendas, tallas, colores y cantidades.");

                return;

            }

        }


        const totalTexto =
            document.getElementById("totalVenta").textContent;

        const total =
            Number(totalTexto.replace(/[^\d.-]/g, ""));

        const abono =
            Number(campoAbono.value) || 0;


        if (abono > total) {

            evento.preventDefault();

            alert("El abono no puede superar el total de la venta.");

        }

    });

}



// SELECTOR DE CLIENTES CON BUSQUEDA

if (window.jQuery && jQuery.fn.select2) {

    jQuery("#id_cliente").select2({
        placeholder: "Escribe para buscar un cliente",
        allowClear: true,
        width: "100%",
        language: {
            noResults: function () {
                return "No se encontró ningún cliente";
            },
            searching: function () {
                return "Buscando...";
            }
        }
    });

}