// JavaScript unificado, separado por pantalla.
const paginaActual = window.location.pathname.split('/').pop();

if (paginaActual === 'index.html' || paginaActual === '') {
// ===== LOGIN =====
document
    .getElementById('formLogin')
    .addEventListener('submit', function(event) {

        event.preventDefault();

        const usuario = document
            .getElementById('usuario')
            .value
            .trim();

        const clave = document
            .getElementById('clave')
            .value;

        const mensaje = document
            .getElementById('mensaje');

        fetch(
            'api.php?accion=login',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    usuario: usuario,
                    clave: clave
                })
            }
        )
        .then(response => response.text())
        .then(texto => {

            let data;

            try {
                data = JSON.parse(texto);
            } catch (error) {

                console.error(
                    'Respuesta no válida del servidor:',
                    texto
                );

                mensaje.innerHTML = `
                    <div class="alert alert-danger">
                        Error del servidor. Revisa la conexión con la base de datos.
                    </div>
                `;

                return;
            }

            if (data.success) {
                window.location.href = 'panel.php';
                return;
            }

            mensaje.innerHTML = `
                <div class="alert alert-danger">
                    ${data.message}
                </div>
            `;

            if (data.bloqueado) {

                document
                    .getElementById('usuario')
                    .disabled = true;

                document
                    .getElementById('clave')
                    .disabled = true;

                event.target
                    .querySelector('button[type="submit"]')
                    .disabled = true;
            }

        })
        .catch(error => {

            console.error(
                'Error al iniciar sesión:',
                error
            );

            mensaje.innerHTML = `
                <div class="alert alert-danger">
                    No se pudo comunicar con el servidor.
                </div>
            `;

        });

    });


}

if (paginaActual === 'productos.php') {
// ===== PRODUCTOS =====
let datos = [];

const editarOK = Number(
    document.body.dataset.editar
);

const eliminarOK = Number(
    document.body.dataset.eliminar
);


function cargar() {

    fetch('api.php?accion=lista_productos')
        .then(response => response.json())
        .then(data => {

            datos = data;

            let filas = '';

            data.forEach(function(producto) {

                let acciones = '';

                if (editarOK) {

                    acciones += `
                        <button
                            class="btn btn-warning btn-sm"
                            onclick="editar(${producto.id_producto})">
                            Editar
                        </button>
                    `;

                    if (eliminarOK) {

                        acciones += `
                            <button
                                class="btn btn-danger btn-sm"
                                onclick="eliminar(${producto.id_producto})">
                                Eliminar
                            </button>
                        `;
                    }
                }

                const badgesStock = `
                    <span class="badge bg-success">${producto.cantidad} disp.</span>
                    ${Number(producto.stock_reservado || 0) > 0 ? `<span class="badge bg-warning text-dark d-block mt-1">${producto.stock_reservado} reserv.</span>` : ''}
                    ${Number(producto.stock_defectuoso || 0) > 0 ? `<span class="badge bg-danger d-block mt-1">${producto.stock_defectuoso} defect.</span>` : ''}
                    ${Number(producto.stock_revision || 0) > 0 ? `<span class="badge bg-info text-dark d-block mt-1">${producto.stock_revision} rev.</span>` : ''}
                `;

                filas += `
                    <tr>
                        <td><code>${producto.cod_barras}</code></td>
                        <td>
                            <div class="fw-semibold">${producto.nombre}</div>
                            <small class="text-info">${producto.categoria || 'Componentes'} · Garantía: ${producto.meses_garantia || 12} meses</small>
                        </td>
                        <td>${badgesStock}</td>
                        <td>${producto.proveedor || ''}</td>
                        <td>${producto.especificaciones || ''}</td>
                        <td>${producto.fecha_caducidad || ''}</td>
                        <td>$${Number(producto.costo_compra).toFixed(2)}</td>
                        <td>$${Number(producto.costo_venta).toFixed(2)}</td>
                        ${editarOK ? `<td class="text-nowrap">${acciones}</td>` : ''}
                    </tr>
                `;

            });

            document.getElementById('tabla').innerHTML = `
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Producto / Categoría</th>
                            <th>Inventario</th>
                            <th>Proveedor</th>
                            <th>Especificaciones</th>
                            <th>Caducidad</th>
                            <th>Compra</th>
                            <th>Venta</th>
                            ${editarOK ? '<th>Acciones</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
                        ${filas}
                    </tbody>
                </table>
            `;

        })
        .catch(error => {
            console.error('Error al cargar 1000:', error);
        });
}


function limpiar() {

    const formulario = document
        .getElementById('formProducto');

    if (!formulario) {
        return;
    }

    formulario.reset();

    document
        .getElementById('id_producto')
        .value = '';
}


function editar(idProducto) {

    const producto = datos.find(function(item) {
        return Number(item.id_producto) === Number(idProducto);
    });

    if (!producto) {
        return;
    }

    const campos = [
        'id_producto',
        'cod_barras',
        'nombre',
        'cantidad',
        'proveedor',
        'categoria',
        'especificaciones',
        'fecha_caducidad',
        'costo_compra',
        'costo_venta',
        'meses_garantia'
    ];

    campos.forEach(function(campo) {

        const elemento = document
            .getElementById(campo);

        if (elemento) {
            elemento.value = producto[campo] || '';
        }

    });

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}


const formProducto = document
    .getElementById('formProducto');


if (formProducto) {

    formProducto.addEventListener('submit', function(event) {

        event.preventDefault();

        const campos = [
            'id_producto',
            'cod_barras',
            'nombre',
            'cantidad',
            'proveedor',
            'categoria',
            'especificaciones',
            'fecha_caducidad',
            'costo_compra',
            'costo_venta',
            'meses_garantia'
        ];

        const formulario = new FormData();

        campos.forEach(function(campo) {
            const el = document.getElementById(campo);
            if (el) {
                formulario.append(campo, el.value);
            }
        });

        fetch(
            'api.php?accion=guardar_producto',
            {
                method: 'POST',
                body: formulario
            }
        )
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            if (data.success) {
                limpiar();
                cargar();
            }

        });

    });
}


function eliminar(idProducto) {

    if (!confirm('¿Eliminar producto?')) {
        return;
    }

    fetch('api.php?accion=eliminar_producto&id=' + idProducto)
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            cargar();
        });
}


cargar();


}

if (paginaActual === 'usuarios.php') {
// ===== USUARIOS =====
let datos = [];


function cargar() {

    fetch('api.php?accion=lista_usuarios')
        .then(response => response.json())
        .then(data => {

            datos = data;

            let filas = '';
            const puedeEliminarUsuario = document.body.dataset.eliminar !== '0';

            data.forEach(function(usuario) {

                filas += `
                    <tr>
                        <td>${usuario.usuario}</td>
                        <td>${usuario.alias}</td>
                        <td>${usuario.telefono}</td>
                        <td>${usuario.correo}</td>
                        <td>${usuario.sexo}</td>
                        <td class="text-nowrap">
                            <button
                                class="btn btn-warning btn-sm"
                                onclick="editar(${usuario.id})">
                                Editar
                            </button>

                            ${puedeEliminarUsuario ? `
                            <button
                                class="btn btn-danger btn-sm"
                                onclick="eliminar(${usuario.id})">
                                Eliminar
                            </button>
                            ` : ''}
                        </td>
                    </tr>
                `;

            });

            document.getElementById('tabla').innerHTML = `
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Alias</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Sexo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filas}
                    </tbody>
                </table>
            `;

        })
        .catch(error => {
            console.error('Error al cargar usuarios:', error);
        });
}


function editar(idUsuario) {

    const usuario = datos.find(function(item) {
        return Number(item.id) === Number(idUsuario);
    });

    if (!usuario) {
        return;
    }

    document.getElementById('id').value = usuario.id;
    document.getElementById('usuario').value = usuario.usuario;
    document.getElementById('alias').value = usuario.alias;
    document.getElementById('telefono').value = usuario.telefono;
    document.getElementById('correo').value = usuario.correo;
    document.getElementById('sexo').value = usuario.sexo;
    document.getElementById('clave').value = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}


function limpiar() {

    document
        .getElementById('formCuenta')
        .reset();

    document
        .getElementById('id')
        .value = '';
}


document
    .getElementById('formCuenta')
    .addEventListener('submit', function(event) {

        event.preventDefault();

        const campos = [
            'id',
            'usuario',
            'alias',
            'clave',
            'telefono',
            'correo',
            'sexo'
        ];

        const formulario = new FormData();

        campos.forEach(function(campo) {
            formulario.append(
                campo,
                document.getElementById(campo).value
            );
        });

        formulario.append(
            'rol',
            'usuario'
        );

        fetch(
            'api.php?accion=guardar_cuenta',
            {
                method: 'POST',
                body: formulario
            }
        )
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            if (data.success) {
                limpiar();
                cargar();
            }

        });

    });


function eliminar(idUsuario) {

    if (!confirm('¿Eliminar usuario?')) {
        return;
    }

    fetch('api.php?accion=eliminar_cuenta&id=' + idUsuario)
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            cargar();
        });
}


cargar();


}

if (paginaActual === 'empleados.php') {
// ===== EMPLEADOS =====
let datos = [];


function cargar() {

    fetch('api.php?accion=lista_empleados')
        .then(response => response.json())
        .then(data => {

            datos = data;

            let filas = '';

            data.forEach(function(empleado) {

                filas += `
                    <tr>
                        <td>${empleado.usuario}</td>
                        <td>${empleado.alias}</td>
                        <td>${empleado.telefono}</td>
                        <td>${empleado.correo}</td>
                        <td>${empleado.sexo}</td>
                        <td>${empleado.rol}</td>
                        <td class="text-nowrap">
                            <button
                                class="btn btn-warning btn-sm"
                                onclick="editar(${empleado.id})">
                                Editar
                            </button>

                            <button
                                class="btn btn-danger btn-sm"
                                onclick="eliminar(${empleado.id})">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                `;

            });

            document.getElementById('tabla').innerHTML = `
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Alias</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Sexo</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filas}
                    </tbody>
                </table>
            `;

        })
        .catch(error => {
            console.error('Error al cargar empleados:', error);
        });
}


function editar(idEmpleado) {

    const empleado = datos.find(function(item) {
        return Number(item.id) === Number(idEmpleado);
    });

    if (!empleado) {
        return;
    }

    document.getElementById('id').value = empleado.id;
    document.getElementById('usuario').value = empleado.usuario;
    document.getElementById('alias').value = empleado.alias;
    document.getElementById('telefono').value = empleado.telefono;
    document.getElementById('correo').value = empleado.correo;
    document.getElementById('sexo').value = empleado.sexo;
    document.getElementById('rol').value = empleado.rol;
    document.getElementById('clave').value = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}


function limpiar() {

    document
        .getElementById('formCuenta')
        .reset();

    document
        .getElementById('id')
        .value = '';
}


document
    .getElementById('formCuenta')
    .addEventListener('submit', function(event) {

        event.preventDefault();

        const campos = [
            'id',
            'usuario',
            'alias',
            'clave',
            'telefono',
            'correo',
            'sexo',
            'rol'
        ];

        const formulario = new FormData();

        campos.forEach(function(campo) {
            formulario.append(
                campo,
                document.getElementById(campo).value
            );
        });

        fetch(
            'api.php?accion=guardar_cuenta',
            {
                method: 'POST',
                body: formulario
            }
        )
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            if (data.success) {
                limpiar();
                cargar();
            }

        });

    });


function eliminar(idEmpleado) {

    if (!confirm('¿Eliminar empleado?')) {
        return;
    }

    fetch('api.php?accion=eliminar_cuenta&id=' + idEmpleado)
        .then(response => response.json())
        .then(data => {

            document.getElementById('mensaje').innerHTML = `
                <div class="alert alert-${data.success ? 'success' : 'danger'}">
                    ${data.message}
                </div>
            `;

            cargar();
        });
}


cargar();

}

const esPantallaVentas = (paginaActual === 'ventas.php') || Boolean(document.getElementById('formPagoVenta'));
const esPantallaCompras = (paginaActual === 'compras.php') || Boolean(document.getElementById('formPagoCompra'));

if (esPantallaVentas || esPantallaCompras) {
// ===== MÓDULOS DE VENTAS (EMPLEADOS) Y COMPRAS (CLIENTES) =====
const esModoVentaEmpleado = esPantallaVentas;

let catalogoProductos = Array.isArray(window.PRODUCTOS_INICIALES) ? window.PRODUCTOS_INICIALES : [];
let carrito = [];
let procesandoOperacion = false;
let tokenOperacionActual = generarTokenUnico();

/**
 * Normaliza un texto eliminando acentos y diacríticos para búsquedas flexibles (ej. "mecanico" = "mecánico").
 */
function normalizarTextoBusqueda(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

/**
 * Genera un identificador único por operación para impedir registros duplicados por doble clic.
 */
function generarTokenUnico() {
    return 'OP-' + Date.now() + '-' + Math.random().toString(36).substring(2, 11);
}

/**
 * Formatea una cantidad numérica como moneda en pesos mexicanos ($X,XXX.XX).
 */
function formatoMoneda(valor) {
    const numero = Number(valor) || 0;
    return '$' + numero.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

/**
 * Escapa caracteres HTML especiales para prevenir inyección en la vista.
 */
function escaparHTML(texto) {
    const div = document.createElement('div');
    div.textContent = texto ?? '';
    return div.innerHTML;
}

/**
 * Muestra una alerta informativa o de error en el contenedor principal de mensajes.
 */
function mostrarAlerta(mensajeTexto, tipo = 'danger') {
    const contenedor = document.getElementById('mensaje');
    if (!contenedor) {
        return;
    }

    contenedor.innerHTML = `
        <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
            ${mensajeTexto}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    `;
}

/**
 * Calcula el importe total actual del carrito tomando los precios oficiales del catálogo.
 */
/**
 * Calcula el subtotal de los productos en el carrito tomando los precios oficiales del catálogo.
 */
function obtenerSubtotalCarrito() {
    let subtotal = 0;
    carrito.forEach(function(item) {
        const prodOriginal = catalogoProductos.find(function(p) {
            return Number(p.id_producto) === Number(item.id_producto);
        });
        const precioReal = prodOriginal ? Number(prodOriginal.costo_venta) : Number(item.precio);
        subtotal += precioReal * Number(item.cantidad);
    });
    return Math.round(subtotal * 100) / 100;
}

/**
 * Formatea una cadena para dejar únicamente dígitos con el formato 0000-0000-0000-0000 (máx. 16 dígitos).
 */
function formatearNumeroTarjetaGuiones(valor) {
    const soloDigitos = String(valor || '').replace(/\D/g, '').slice(0, 16);
    const bloques = soloDigitos.match(/.{1,4}/g);
    return bloques ? bloques.join('-') : '';
}

/**
 * Identifica automáticamente el banco de una tarjeta mediante los primeros 4 dígitos ingresados:
 * - 1000: Banorte (0.08% extra)
 * - 1100: BBVA (0.08% extra)
 * - 1110: Banamex (0.08% extra)
 * - 1111: Banco Azteca (0.10% extra)
 * - 1112: Santander (0.10% extra)
 * - 1122: American Express (0.10% extra)
 * - 1123: Otro (0.15% extra)
 */
function detectarMarcaTarjetaJS(numeroLimpio) {
    if (!numeroLimpio || numeroLimpio.length < 4) {
        return null;
    }

    const prefijo = numeroLimpio.substring(0, 4);
    const catalogoBancos = {
        '1000': {
            marca: 'Banorte',
            porcentajeExtra: 0.08,
            tasaExtra: 0.0008,
            claseBadge: 'badge-tarjeta-banorte',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1100': {
            marca: 'BBVA',
            porcentajeExtra: 0.08,
            tasaExtra: 0.0008,
            claseBadge: 'badge-tarjeta-bbva',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1110': {
            marca: 'Banamex',
            porcentajeExtra: 0.08,
            tasaExtra: 0.0008,
            claseBadge: 'badge-tarjeta-banamex',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1111': {
            marca: 'Banco Azteca',
            porcentajeExtra: 0.10,
            tasaExtra: 0.0010,
            claseBadge: 'badge-tarjeta-azteca',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1112': {
            marca: 'Santander',
            porcentajeExtra: 0.10,
            tasaExtra: 0.0010,
            claseBadge: 'badge-tarjeta-santander',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1122': {
            marca: 'American Express',
            porcentajeExtra: 0.10,
            tasaExtra: 0.0010,
            claseBadge: 'bg-info text-dark',
            longitudes: [16],
            cvvLongitud: [3, 4]
        },
        '1123': {
            marca: 'Otro',
            porcentajeExtra: 0.15,
            tasaExtra: 0.0015,
            claseBadge: 'bg-secondary text-white',
            longitudes: [16],
            cvvLongitud: [3, 4]
        }
    };

    return catalogoBancos[prefijo] || null;
}

/**
 * Genera un logotipo SVG compacto e institucional para cada banco detectado.
 */
function obtenerLogoBancoSVG(nombreBanco) {
    const logos = {
        'Banorte': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#eb0029"/><circle cx="8" cy="8" r="4" fill="#fff"/></svg>',
        'BBVA': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#072146"/><path d="M3 11L6 5h2l-3 6H3zm5 0l3-6h2l-3 6H8z" fill="#2dcccd"/></svg>',
        'Banamex': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#004785"/><path d="M3 10c2-3 8-3 10 0" stroke="#ef3340" stroke-width="2" fill="none"/></svg>',
        'Banco Azteca': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#009739"/><polygon points="8,2 13,13 3,13" fill="#ffd100"/></svg>',
        'Santander': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#ec0000"/><path d="M8 3c1.8 2 2.5 3.6 2.5 5.4a2.5 2.5 0 0 1-5 0C5.5 6.6 6.2 5 8 3z" fill="#fff"/></svg>',
        'American Express': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#016fd0"/><text x="8" y="11" text-anchor="middle" font-size="8" font-weight="bold" fill="#fff">AX</text></svg>',
        'Otro': '<svg width="14" height="14" viewBox="0 0 16 16" class="me-1" style="vertical-align:-2px;"><rect width="16" height="16" rx="3" fill="#495057"/><path d="M2 7l6-4 6 4v1H2V7zm1 2h10v4H3V9z" fill="#fff"/></svg>'
    };
    return logos[nombreBanco] || logos['Otro'];
}

/**
 * Detecta el banco para una transferencia bancaria (tarjeta 16 dígitos o CLABE interbancaria 18 dígitos).
 */
function detectarBancoTransferenciaJS(limpio) {
    if (!limpio || limpio.length < 3) {
        return null;
    }

    if (limpio.length >= 4) {
        const porTarjeta = detectarMarcaTarjetaJS(limpio);
        if (porTarjeta) {
            return {
                banco: porTarjeta.marca,
                claseBadge: porTarjeta.claseBadge
            };
        }
    }

    const pref3 = limpio.substring(0, 3);
    const mapaClabe = {
        '072': { banco: 'Banorte',          claseBadge: 'badge-tarjeta-banorte' },
        '012': { banco: 'BBVA',             claseBadge: 'badge-tarjeta-bbva' },
        '002': { banco: 'Banamex',          claseBadge: 'badge-tarjeta-banamex' },
        '127': { banco: 'Banco Azteca',     claseBadge: 'badge-tarjeta-azteca' },
        '014': { banco: 'Santander',        claseBadge: 'badge-tarjeta-santander' },
        '103': { banco: 'American Express', claseBadge: 'bg-info text-dark' },
        '999': { banco: 'Otro',             claseBadge: 'bg-secondary text-white' }
    };

    return mapaClabe[pref3] || null;
}

/**
 * Formatea el campo de cuenta/CLABE en transferencias (acepta solo números; 16 dígitos con guiones o 18 dígitos CLABE).
 */
function formatearCuentaOClabeJS(valor) {
    const digitos = String(valor || '').replace(/\D/g, '').slice(0, 18);
    if (digitos.length <= 16) {
        const bloques = digitos.match(/.{1,4}/g);
        return bloques ? bloques.join('-') : '';
    }
    return digitos;
}

/**
 * Actualiza visualmente la detección y validación de datos bancarios para Transferencia Bancaria.
 */
function actualizarEstadoVisualTransferencia() {
    const inputCuenta = document.getElementById('cuentaTransferencia');
    const badgeBanco = document.getElementById('badgeBancoTransferencia');
    const feedback = document.getElementById('feedbackTransferencia');

    if (!inputCuenta || !badgeBanco || !feedback) {
        return { valido: false, mensaje: 'Formulario de transferencia no disponible.' };
    }

    const formateado = formatearCuentaOClabeJS(inputCuenta.value);
    if (inputCuenta.value !== formateado) {
        inputCuenta.value = formateado;
    }

    const limpio = formateado.replace(/\D/g, '');
    actualizarResumenTotalesDOM();

    if (limpio === '') {
        badgeBanco.className = 'badge bg-secondary';
        badgeBanco.textContent = 'Sin detectar';
        feedback.innerHTML = '';
        return { valido: false, mensaje: 'Ingresa tu número de tarjeta (16 dígitos) o CLABE interbancaria (18 dígitos).' };
    }

    const bancoInfo = detectarBancoTransferenciaJS(limpio);

    if (limpio.length < 3) {
        badgeBanco.className = 'badge bg-secondary';
        badgeBanco.textContent = 'Identificando...';
        feedback.innerHTML = '<span class="text-secondary">Escribe los primeros dígitos de tu tarjeta o CLABE para identificar el banco...</span>';
        return { valido: false, mensaje: 'Completa los 16 dígitos (tarjeta) o 18 dígitos (CLABE).' };
    }

    if (!bancoInfo) {
        badgeBanco.className = 'badge bg-danger';
        badgeBanco.textContent = 'Banco no identificado';
        feedback.innerHTML = '<span class="text-danger"><strong>Banco no identificado</strong>. Verifica los primeros dígitos de tu tarjeta (1000, 1100, 1110, 1111, 1112, 1122, 1123) o CLABE (072, 012, 002, 127, 014, 103).</span>';
        return { valido: false, mensaje: 'Banco no identificado. Verifica los datos bancarios ingresados.' };
    }

    badgeBanco.className = 'badge ' + bancoInfo.claseBadge;
    badgeBanco.innerHTML = obtenerLogoBancoSVG(bancoInfo.banco) + escaparHTML(bancoInfo.banco);

    if (limpio.length !== 16 && limpio.length !== 18) {
        feedback.innerHTML = `<span class="text-info">Banco detectado: <strong>${escaparHTML(bancoInfo.banco)}</strong>. Longitud requerida: 16 dígitos (tarjeta) o 18 dígitos (CLABE). Actual: ${limpio.length}.</span>`;
        return {
            valido: false,
            mensaje: `Longitud bancaria incompleta (${limpio.length} dígitos). Ingresa 16 dígitos de tarjeta o 18 dígitos de CLABE interbancaria.`
        };
    }

    const tipoDesc = (limpio.length === 18) ? 'CLABE interbancaria (18 dígitos)' : 'Tarjeta/Cuenta (16 dígitos)';
    feedback.innerHTML = `<span class="text-info">✓ ${obtenerLogoBancoSVG(bancoInfo.banco)}<strong>${escaparHTML(bancoInfo.banco)}</strong> · ${tipoDesc} (terminación **** ${limpio.slice(-4)}).</span>`;
    return {
        valido: true,
        banco: bancoInfo.banco,
        limpio: limpio,
        tipo: (limpio.length === 18) ? 'clabe' : 'tarjeta'
    };
}

window.copiarDatoBancario = function(idElemento) {
    const el = document.getElementById(idElemento);
    if (!el) return;
    const texto = el.textContent.trim();
    if (navigator.clipboard) {
        navigator.clipboard.writeText(texto).then(() => {
            mostrarAlerta(`Dato bancario copiado: <strong>${escaparHTML(texto)}</strong>`, 'info');
        });
    }
};

/**
 * Obtiene el banco actualmente detectado en el campo de tarjeta (solo si el método de pago es tarjeta).
 */
function obtenerInfoBancoTarjetaActual() {
    const selectMP = document.getElementById('metodoPago');
    const metodoSeleccionado = selectMP
        ? selectMP.value
        : (esModoVentaEmpleado ? 'efectivo' : 'tarjeta');

    if (metodoSeleccionado !== 'tarjeta') {
        return null;
    }

    const inputNumero = document.getElementById('numeroTarjeta');
    if (!inputNumero) {
        return null;
    }

    const numeroLimpio = inputNumero.value.replace(/\D/g, '');
    return detectarMarcaTarjetaJS(numeroLimpio);
}

/**
 * Calcula el desglose completo de cobro (subtotal, porcentaje extra, cargo extra y total final).
 */
function obtenerDesgloseCobroCarrito() {
    const subtotal = obtenerSubtotalCarrito();
    const infoBanco = obtenerInfoBancoTarjetaActual();

    let porcentajeExtra = 0;
    let cargoExtra = 0;
    let banco = null;

    if (subtotal > 0 && infoBanco) {
        banco = infoBanco.marca;
        porcentajeExtra = infoBanco.porcentajeExtra;
        cargoExtra = Math.round((subtotal * infoBanco.tasaExtra) * 100) / 100;
    }

    const total = Math.round((subtotal + cargoExtra) * 100) / 100;

    return {
        subtotal: subtotal,
        banco: banco,
        porcentajeExtra: porcentajeExtra,
        cargoExtra: cargoExtra,
        total: total
    };
}

/**
 * Actualiza visualmente el resumen de subtotal, cargo extra por banco y total final.
 */
function actualizarResumenTotalesDOM() {
    const spanSubtotal = document.getElementById('subtotalOperacionTexto');
    const filaCargoExtra = document.getElementById('filaCargoExtraTarjeta');
    const etiquetaCargoExtra = document.getElementById('etiquetaCargoExtraTarjeta');
    const montoCargoExtra = document.getElementById('montoCargoExtraTarjeta');
    const spanTotal = document.getElementById('totalOperacionTexto');

    const desglose = obtenerDesgloseCobroCarrito();

    if (spanSubtotal) {
        spanSubtotal.textContent = formatoMoneda(desglose.subtotal) + ' MXN';
    }

    if (filaCargoExtra && etiquetaCargoExtra && montoCargoExtra) {
        if (desglose.banco) {
            filaCargoExtra.classList.remove('d-none');
            etiquetaCargoExtra.textContent = `Cargo extra ${desglose.banco} (${desglose.porcentajeExtra.toFixed(2)}%):`;
            montoCargoExtra.textContent = '+' + formatoMoneda(desglose.cargoExtra) + ' MXN';
        } else {
            filaCargoExtra.classList.add('d-none');
        }
    }

    if (spanTotal) {
        spanTotal.textContent = formatoMoneda(desglose.total) + ' MXN';
    }

    const spanTrfImporte = document.getElementById('trfImporteExacto');
    if (spanTrfImporte) {
        spanTrfImporte.textContent = formatoMoneda(desglose.subtotal) + ' MXN';
    }
    const spanTrfRef = document.getElementById('trfReferenciaSugerida');
    if (spanTrfRef && spanTrfRef.textContent === 'NX-SPEI') {
        spanTrfRef.textContent = 'NX-' + Date.now().toString().slice(-6);
    }
}

/**
 * Calcula el importe total final actual del carrito (incluyendo porcentaje extra si aplica pago con tarjeta).
 */
function obtenerTotalCarrito() {
    return obtenerDesgloseCobroCarrito().total;
}

/**
 * Comprueba la validez estructural del número de tarjeta mediante el algoritmo de Luhn.
 */
function validarAlgoritmoLuhnJS(numeroLimpio) {
    if (!/^\d+$/.test(numeroLimpio)) {
        return false;
    }

    let suma = 0;
    let alternar = false;

    for (let i = numeroLimpio.length - 1; i >= 0; i--) {
        let digito = parseInt(numeroLimpio.charAt(i), 10);

        if (alternar) {
            digito *= 2;
            if (digito > 9) {
                digito -= 9;
            }
        }

        suma += digito;
        alternar = !alternar;
    }

    return suma > 0 && (suma % 10 === 0);
}

/**
 * Valida la fecha de vencimiento en formato MM/AA o MM/AAAA y comprueba que no haya expirado.
 */
function validarFechaVencimientoJS(valor) {
    const limpio = (valor || '').trim();
    const match = limpio.match(/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/);

    if (!match) {
        return {
            valido: false,
            mensaje: 'Ingresa la fecha de vencimiento en formato MM/AA (ejemplo: 12/28).'
        };
    }

    const mes = parseInt(match[1], 10);
    let anio = parseInt(match[2], 10);
    if (anio < 100) {
        anio += 2000;
    }

    const ahora = new Date();
    const anioActual = ahora.getFullYear();
    const mesActual = ahora.getMonth() + 1;

    if (anio < anioActual || (anio === anioActual && mes < mesActual)) {
        return {
            valido: false,
            mensaje: 'La tarjeta ha expirado. Utiliza una tarjeta con vigencia actual.'
        };
    }

    if (anio > anioActual + 25) {
        return {
            valido: false,
            mensaje: 'El año de vencimiento indicado no es válido.'
        };
    }

    return {
        valido: true,
        mensaje: 'Fecha de vencimiento vigente.'
    };
}

/**
 * Actualiza visualmente la detección del banco, el formato 0000-0000-0000-0000 y el porcentaje extra mientras se escribe.
 */
function actualizarEstadoVisualTarjeta() {
    const inputNumero = document.getElementById('numeroTarjeta');
    const badgeMarca = document.getElementById('badgeMarcaTarjeta');
    const feedbackNumero = document.getElementById('feedbackNumeroTarjeta');

    if (!inputNumero || !badgeMarca || !feedbackNumero) {
        return { valido: false, mensaje: 'Formulario de tarjeta no disponible.' };
    }

    // Formatear automáticamente a 0000-0000-0000-0000 aceptando únicamente números
    const formateado = formatearNumeroTarjetaGuiones(inputNumero.value);
    if (inputNumero.value !== formateado) {
        inputNumero.value = formateado;
    }

    const numeroLimpio = formateado.replace(/\D/g, '');
    actualizarResumenTotalesDOM();

    if (numeroLimpio === '') {
        badgeMarca.className = 'badge bg-secondary';
        badgeMarca.textContent = 'Sin detectar';
        feedbackNumero.innerHTML = '';
        return { valido: false, mensaje: 'Ingresa el número de la tarjeta.' };
    }

    if (numeroLimpio.length < 4) {
        const prefijosValidos = ['1000', '1100', '1110', '1111', '1112', '1122', '1123'];
        const coincideParcial = prefijosValidos.some(function(p) {
            return p.startsWith(numeroLimpio);
        });

        if (!coincideParcial) {
            badgeMarca.className = 'badge bg-danger';
            badgeMarca.textContent = 'Banco no identificado';
            feedbackNumero.innerHTML = '<span class="text-danger"><strong>Banco no identificado</strong>. Verifica los primeros 4 dígitos.</span>';
            return { valido: false, mensaje: 'Banco no identificado.' };
        }

        badgeMarca.className = 'badge bg-secondary';
        badgeMarca.textContent = 'Identificando...';
        feedbackNumero.innerHTML = '<span class="text-secondary">Escribe los primeros 4 dígitos para identificar el banco...</span>';
        return { valido: false, mensaje: 'Completa los 16 dígitos de la tarjeta (0000-0000-0000-0000).' };
    }

    const infoMarca = detectarMarcaTarjetaJS(numeroLimpio);

    if (!infoMarca) {
        badgeMarca.className = 'badge bg-danger';
        badgeMarca.textContent = 'Banco no identificado';
        feedbackNumero.innerHTML = '<span class="text-danger"><strong>Banco no identificado</strong>. Los primeros 4 dígitos no coinciden con ningún banco registrado.</span>';
        return { valido: false, mensaje: 'Banco no identificado.' };
    }

    badgeMarca.className = 'badge ' + infoMarca.claseBadge;
    badgeMarca.innerHTML = obtenerLogoBancoSVG(infoMarca.marca) + `${escaparHTML(infoMarca.marca)} (+${infoMarca.porcentajeExtra.toFixed(2)}%)`;

    const desglose = obtenerDesgloseCobroCarrito();
    const textoComision = desglose.subtotal > 0
        ? ` · Cargo extra: <strong>+${formatoMoneda(desglose.cargoExtra)} MXN (${infoMarca.porcentajeExtra.toFixed(2)}%)</strong>`
        : ` · Comisión adicional: <strong>+${infoMarca.porcentajeExtra.toFixed(2)}%</strong>`;

    if (numeroLimpio.length < 16) {
        feedbackNumero.innerHTML = `<span class="text-info">Banco identificado: <strong>${infoMarca.marca}</strong>${textoComision}. Completa los 16 dígitos (${numeroLimpio.length}/16).</span>`;
        return {
            valido: false,
            mensaje: `Completa los 16 dígitos de la tarjeta ${infoMarca.marca} con formato 0000-0000-0000-0000.`
        };
    }

    feedbackNumero.innerHTML = `<span class="text-info">✓ Banco: <strong>${infoMarca.marca}</strong> (terminación **** ${numeroLimpio.slice(-4)})${textoComision}.</span>`;
    return {
        valido: true,
        marca: infoMarca.marca,
        infoMarca: infoMarca,
        numeroLimpio: numeroLimpio
    };
}

/**
 * Rellena el formulario con una tarjeta de prueba según los prefijos de 4 dígitos configurados.
 */
window.llenarTarjetaPrueba = function(tipo) {
    const inputNumero = document.getElementById('numeroTarjeta');
    const inputVencimiento = document.getElementById('vencimientoTarjeta');
    const inputCvv = document.getElementById('cvvTarjeta');
    const inputTitular = document.getElementById('titularTarjeta');

    if (!inputNumero) {
        return;
    }

    if (tipo === 'banorte') {
        inputNumero.value = '1000-2345-6789-8811';
        if (inputCvv) inputCvv.value = '654';
    } else if (tipo === 'bbva') {
        inputNumero.value = '1100-2345-6789-5675';
        if (inputCvv) inputCvv.value = '321';
    } else if (tipo === 'banamex') {
        inputNumero.value = '1110-2345-6789-4412';
        if (inputCvv) inputCvv.value = '123';
    } else if (tipo === 'azteca') {
        inputNumero.value = '1111-2345-6789-7424';
        if (inputCvv) inputCvv.value = '246';
    } else if (tipo === 'santander') {
        inputNumero.value = '1112-2345-6789-9108';
        if (inputCvv) inputCvv.value = '579';
    } else if (tipo === 'amex') {
        inputNumero.value = '1122-2345-6789-0005';
        if (inputCvv) inputCvv.value = '123';
    } else if (tipo === 'otro') {
        inputNumero.value = '1123-2345-6789-3309';
        if (inputCvv) inputCvv.value = '789';
    }

    if (inputVencimiento && !inputVencimiento.value) {
        inputVencimiento.value = '12/28';
    }
    if (inputTitular && !inputTitular.value.trim()) {
        inputTitular.value = 'Cliente Prueba Nexus';
    }

    actualizarEstadoVisualTarjeta();
    const feedbackExtra = document.getElementById('feedbackExtraTarjeta');
    if (feedbackExtra) {
        feedbackExtra.innerHTML = '<span class="text-info">Datos de tarjeta de prueba cargados.</span>';
    }
};

/**
 * Calcula y muestra el estado del dinero recibido y el cambio en pagos en efectivo.
 */
function actualizarEstadoEfectivo() {
    const inputRecibido = document.getElementById('montoRecibido');
    const contenedorEstado = document.getElementById('estadoEfectivo');

    if (!inputRecibido || !contenedorEstado) {
        return { valido: false, mensaje: 'Campo de efectivo no disponible.' };
    }

    const total = obtenerTotalCarrito();
    const valorTexto = inputRecibido.value.trim();

    if (total <= 0) {
        contenedorEstado.innerHTML = `
            <div class="alert alert-secondary py-2 mb-0 small">
                Agrega productos a la lista para calcular el cambio en efectivo.
            </div>
        `;
        return { valido: false, mensaje: 'Agrega productos antes de registrar el pago.' };
    }

    if (valorTexto === '' || isNaN(Number(valorTexto))) {
        contenedorEstado.innerHTML = `
            <div class="alert alert-warning py-2 mb-0 small">
                Introduce la cantidad de dinero recibido para validar el pago.
            </div>
        `;
        return { valido: false, mensaje: 'Introduce la cantidad de dinero recibido.' };
    }

    const recibido = Math.round(Number(valorTexto) * 100) / 100;

    if (recibido < total) {
        const faltante = Math.round((total - recibido) * 100) / 100;
        const msgInsuficiente = `El dinero recibido es insuficiente. Faltan ${formatoMoneda(faltante)} para completar el pago.`;
        contenedorEstado.innerHTML = `
            <div class="alert alert-danger py-2 mb-0 fw-semibold">
                ${msgInsuficiente}
            </div>
        `;
        return { valido: false, mensaje: msgInsuficiente };
    }

    if (Math.abs(recibido - total) < 0.005) {
        const msgExacto = 'Pago exacto. No hay cambio.';
        contenedorEstado.innerHTML = `
            <div class="alert alert-info py-2 mb-0 fw-semibold">
                ${msgExacto}
            </div>
        `;
        return { valido: true, recibido: recibido, cambio: 0, mensaje: msgExacto };
    }

    const cambio = Math.round((recibido - total) * 100) / 100;
    const msgCambio = `Cambio a entregar: ${formatoMoneda(cambio)}`;
    contenedorEstado.innerHTML = `
        <div class="alert alert-success py-2 mb-0 fw-semibold">
            ${msgCambio}
        </div>
    `;
    return { valido: true, recibido: recibido, cambio: cambio, mensaje: msgCambio };
}

/**
 * Botones rápidos para asignar efectivo recibido en el mostrador.
 */
window.asignarEfectivoRapido = function(modo) {
    const inputRecibido = document.getElementById('montoRecibido');
    if (!inputRecibido) {
        return;
    }

    const total = obtenerTotalCarrito();
    if (modo === 'exacto') {
        inputRecibido.value = total > 0 ? total.toFixed(2) : '0.00';
    } else {
        inputRecibido.value = Number(modo).toFixed(2);
    }

    actualizarEstadoEfectivo();
};

/**
 * Carga la lista de productos desde el servidor y actualiza la vista activa.
 */
function cargarInventarioDisponible() {
    fetch('api.php?accion=lista_productos')
        .then(response => response.json())
        .then(data => {
            catalogoProductos = Array.isArray(data) ? data : [];

            // Sincronizar existencias y precios reales con los elementos que ya estén en el carrito
            carrito = carrito.filter(function(item) {
                const prodActual = catalogoProductos.find(function(p) {
                    return Number(p.id_producto) === Number(item.id_producto);
                });
                if (!prodActual || Number(prodActual.cantidad) <= 0) {
                    return false;
                }
                item.precio = Number(prodActual.costo_venta);
                item.existencias = Number(prodActual.cantidad);
                item.nombre = prodActual.nombre;
                item.cod_barras = prodActual.cod_barras;
                if (item.cantidad > item.existencias) {
                    item.cantidad = item.existencias;
                }
                return true;
            });

            renderizarProductosDisponibles();
            renderizarCarrito();
        })
        .catch(error => {
            console.error('Error al cargar inventario:', error);
            mostrarAlerta('No se pudo cargar el inventario de productos.', 'danger');
        });
}

window.cargarProductosVenta = cargarInventarioDisponible;
window.cargarCatalogoCompras = cargarInventarioDisponible;

/**
 * Ejecuta el filtrado de productos manualmente al presionar el botón Buscar.
 */
window.ejecutarBusquedaProductos = function() {
    renderizarProductosDisponibles();
};

/**
 * Limpia el cuadro de búsqueda y muestra nuevamente todos los productos disponibles.
 */
window.limpiarBusquedaProductos = function() {
    const inputBuscar = document.getElementById('buscarProducto');
    if (inputBuscar) {
        inputBuscar.value = '';
        inputBuscar.focus();
    }
    renderizarProductosDisponibles();
};

/**
 * Renderiza la tabla de productos (empleado) o las tarjetas de catálogo (cliente) según el filtro de búsqueda.
 */
function renderizarProductosDisponibles() {
    const inputBuscar = document.getElementById('buscarProducto');
    const filtroNormalizado = normalizarTextoBusqueda(inputBuscar ? inputBuscar.value : '');
    const palabrasFiltro = filtroNormalizado ? filtroNormalizado.split(/\s+/) : [];

    const filtrados = catalogoProductos.filter(function(prod) {
        if (palabrasFiltro.length === 0) {
            return true;
        }
        const textoProducto = normalizarTextoBusqueda(
            (prod.cod_barras || '') + ' ' +
            (prod.nombre || '') + ' ' +
            (prod.especificaciones || '') + ' ' +
            (prod.proveedor || '')
        );
        return palabrasFiltro.every(function(palabra) {
            return textoProducto.includes(palabra);
        });
    });

    const contadorElem = document.getElementById('contadorResultadosProductos');
    if (contadorElem) {
        contadorElem.textContent = `Mostrando ${filtrados.length} de ${catalogoProductos.length} productos`;
    }

    if (esModoVentaEmpleado) {
        const contenedorTabla = document.getElementById('contenedorProductosVenta');
        if (!contenedorTabla) {
            return;
        }

        if (filtrados.length === 0) {
            contenedorTabla.innerHTML = `
                <div class="p-3 text-center text-secondary">
                    No se encontraron productos que coincidan con la búsqueda.
                </div>
            `;
            return;
        }

        let filas = '';
        filtrados.forEach(function(prod) {
            const existencias = Number(prod.cantidad);
            const sinStock = existencias <= 0;
            const badgeStock = sinStock
                ? '<span class="badge bg-danger">Agotado (0)</span>'
                : `<span class="badge bg-success">${existencias} disp.</span>`;

            filas += `
                <tr>
                    <td><code>${escaparHTML(prod.cod_barras)}</code></td>
                    <td>
                        <div class="fw-semibold">${escaparHTML(prod.nombre)}</div>
                        <small class="text-secondary">${escaparHTML(prod.especificaciones || '')}</small>
                    </td>
                    <td class="fw-bold text-info">${formatoMoneda(prod.costo_venta)}</td>
                    <td class="text-center">${badgeStock}</td>
                    <td style="width: 165px;">
                        <div class="input-group input-group-sm">
                            <input
                                type="number"
                                id="cant_prod_${prod.id_producto}"
                                class="form-control text-center"
                                value="1"
                                min="1"
                                max="${Math.max(1, existencias)}"
                                ${sinStock ? 'disabled' : ''}>
                            <button
                                type="button"
                                class="btn btn-primary"
                                onclick="agregarAlCarrito(${prod.id_producto})"
                                ${sinStock ? 'disabled' : ''}>
                                Agregar
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        contenedorTabla.innerHTML = `
            <table class="table table-bordered table-hover align-middle">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Precio venta</th>
                        <th>Existencias</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    ${filas}
                </tbody>
            </table>
        `;
    } else {
        const contenedorTarjetas = document.getElementById('catalogoProductosCliente');
        if (!contenedorTarjetas) {
            return;
        }

        if (filtrados.length === 0) {
            contenedorTarjetas.innerHTML = `
                <div class="col-12">
                    <div class="p-4 text-center text-secondary">
                        No se encontraron productos disponibles con ese criterio.
                    </div>
                </div>
            `;
            return;
        }

        let tarjetasHTML = '';
        filtrados.forEach(function(prod) {
            const existencias = Number(prod.cantidad);
            const sinStock = existencias <= 0;
            const etiquetaStock = sinStock
                ? '<span class="badge bg-danger">Agotado</span>'
                : `<span class="badge bg-success">${existencias} disponibles</span>`;

            tarjetasHTML += `
                <div class="col-md-6">
                    <div class="producto-card h-100 d-flex flex-column justify-content-between p-3">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h6 class="fw-bold text-white mb-0">${escaparHTML(prod.nombre)}</h6>
                                ${etiquetaStock}
                            </div>
                            <div class="small text-secondary mb-2">
                                Código: <code>${escaparHTML(prod.cod_barras)}</code>
                            </div>
                            <p class="small text-light mb-3">
                                ${escaparHTML(prod.especificaciones || 'Componente de computación garantizado.')}
                            </p>
                        </div>
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-secondary small">Precio unitario:</span>
                                <span class="fs-5 fw-bold text-info">${formatoMoneda(prod.costo_venta)} MXN</span>
                            </div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Cant.</span>
                                <input
                                    type="number"
                                    id="cant_prod_${prod.id_producto}"
                                    class="form-control text-center"
                                    value="1"
                                    min="1"
                                    max="${Math.max(1, existencias)}"
                                    ${sinStock ? 'disabled' : ''}>
                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    onclick="agregarAlCarrito(${prod.id_producto})"
                                    ${sinStock ? 'disabled' : ''}>
                                    Agregar al carrito
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        contenedorTarjetas.innerHTML = tarjetasHTML;
    }
}

/**
 * Agrega un producto al carrito validando existencias y cantidades positivas.
 */
window.agregarAlCarrito = function(idProducto) {
    const producto = catalogoProductos.find(function(item) {
        return Number(item.id_producto) === Number(idProducto);
    });

    if (!producto) {
        mostrarAlerta('El producto seleccionado no se encuentra disponible.', 'danger');
        return;
    }

    const inputCantidad = document.getElementById('cant_prod_' + idProducto);
    const cantidadSolicitada = inputCantidad ? parseInt(inputCantidad.value, 10) : 1;

    if (isNaN(cantidadSolicitada) || cantidadSolicitada <= 0) {
        mostrarAlerta('La cantidad a agregar debe ser un número entero mayor a cero.', 'warning');
        return;
    }

    const existenciasDisponibles = Number(producto.cantidad);
    if (existenciasDisponibles <= 0) {
        mostrarAlerta(`El producto "${escaparHTML(producto.nombre)}" no tiene existencias disponibles.`, 'danger');
        return;
    }

    const itemExistente = carrito.find(function(item) {
        return Number(item.id_producto) === Number(idProducto);
    });

    const cantidadActualEnCarrito = itemExistente ? Number(itemExistente.cantidad) : 0;
    const nuevaCantidadTotal = cantidadActualEnCarrito + cantidadSolicitada;

    if (nuevaCantidadTotal > existenciasDisponibles) {
        mostrarAlerta(
            `No puedes agregar ${nuevaCantidadTotal} unidades de "${escaparHTML(producto.nombre)}". Solo hay ${existenciasDisponibles} en existencia.`,
            'warning'
        );
        return;
    }

    if (itemExistente) {
        itemExistente.cantidad = nuevaCantidadTotal;
    } else {
        carrito.push({
            id_producto: Number(producto.id_producto),
            cod_barras: producto.cod_barras,
            nombre: producto.nombre,
            precio: Number(producto.costo_venta),
            cantidad: cantidadSolicitada,
            existencias: existenciasDisponibles
        });
    }

    if (inputCantidad) {
        inputCantidad.value = '1';
    }

    document.getElementById('mensaje').innerHTML = '';
    renderizarCarrito();
};

/**
 * Modifica la cantidad de un producto dentro del carrito (+1, -1 o valor directo).
 */
window.cambiarCantidadCarrito = function(idProducto, nuevaCantidad) {
    const indice = carrito.findIndex(function(item) {
        return Number(item.id_producto) === Number(idProducto);
    });

    if (indice === -1) {
        return;
    }

    const item = carrito[indice];
    const prodCatalogo = catalogoProductos.find(function(p) {
        return Number(p.id_producto) === Number(idProducto);
    });
    const maxStock = prodCatalogo ? Number(prodCatalogo.cantidad) : Number(item.existencias);

    const cantidadEntera = parseInt(nuevaCantidad, 10);

    if (isNaN(cantidadEntera) || cantidadEntera <= 0) {
        mostrarAlerta('La cantidad debe ser al menos 1 unidad. Para quitar el artículo usa el botón Eliminar.', 'warning');
        renderizarCarrito();
        return;
    }

    if (cantidadEntera > maxStock) {
        mostrarAlerta(
            `Existencias insuficientes para "${escaparHTML(item.nombre)}". Máximo disponible: ${maxStock} unidades.`,
            'warning'
        );
        item.cantidad = maxStock;
        renderizarCarrito();
        return;
    }

    item.cantidad = cantidadEntera;
    renderizarCarrito();
};

/**
 * Elimina un producto del carrito.
 */
window.eliminarDelCarrito = function(idProducto) {
    carrito = carrito.filter(function(item) {
        return Number(item.id_producto) !== Number(idProducto);
    });
    renderizarCarrito();
};

/**
 * Vacía todos los productos del carrito.
 */
window.vaciarCarrito = function() {
    carrito = [];
    renderizarCarrito();
};

/**
 * Renderiza el contenido del carrito, subtotales, resumen de pedido y actualiza el total en MXN.
 */
function renderizarCarrito() {
    const contenedor = document.getElementById('contenedorCarrito');
    const spanArticulos = document.getElementById('totalArticulos');
    const spanTotal = document.getElementById('totalOperacionTexto');
    const resumenRevision = document.getElementById('resumenRevisionPedido');

    if (!contenedor) {
        return;
    }

    let sumaUnidades = 0;
    const totalActual = obtenerTotalCarrito();

    if (carrito.length === 0) {
        contenedor.innerHTML = `
            <div class="p-3 text-center text-secondary">
                No hay productos agregados en este momento.
            </div>
        `;
        if (spanArticulos) spanArticulos.textContent = '0';
        actualizarResumenTotalesDOM();
        if (resumenRevision) {
            resumenRevision.innerHTML = 'No hay productos seleccionados.';
        }
        if (esModoVentaEmpleado) {
            actualizarEstadoEfectivo();
        } else {
            actualizarEstadoVisualTarjeta();
        }
        return;
    }

    let filas = '';
    let lineasRevision = [];

    carrito.forEach(function(item) {
        const prodOriginal = catalogoProductos.find(function(p) {
            return Number(p.id_producto) === Number(item.id_producto);
        });
        const precioUnitario = prodOriginal ? Number(prodOriginal.costo_venta) : Number(item.precio);
        const subtotal = Math.round(precioUnitario * Number(item.cantidad) * 100) / 100;
        sumaUnidades += Number(item.cantidad);

        lineasRevision.push(
            `${escaparHTML(item.nombre)} × ${item.cantidad} = <strong>${formatoMoneda(subtotal)}</strong>`
        );

        filas += `
            <tr>
                <td>
                    <div class="fw-semibold small">${escaparHTML(item.nombre)}</div>
                    <small class="text-secondary">${formatoMoneda(precioUnitario)} c/u</small>
                </td>
                <td style="width: 130px;">
                    <div class="input-group input-group-sm">
                        <button
                            type="button"
                            class="btn btn-outline-secondary text-light"
                            onclick="cambiarCantidadCarrito(${item.id_producto}, ${item.cantidad - 1})">−</button>
                        <input
                            type="number"
                            class="form-control text-center px-1"
                            value="${item.cantidad}"
                            min="1"
                            max="${item.existencias}"
                            onchange="cambiarCantidadCarrito(${item.id_producto}, this.value)">
                        <button
                            type="button"
                            class="btn btn-outline-secondary text-light"
                            onclick="cambiarCantidadCarrito(${item.id_producto}, ${item.cantidad + 1})">+</button>
                    </div>
                </td>
                <td class="text-end fw-bold text-info">${formatoMoneda(subtotal)}</td>
                <td class="text-center">
                    <button
                        type="button"
                        class="btn btn-danger btn-sm py-0 px-2"
                        title="Eliminar producto"
                        onclick="eliminarDelCarrito(${item.id_producto})">
                        ×
                    </button>
                </td>
            </tr>
        `;
    });

    contenedor.innerHTML = `
        <table class="table table-bordered table-sm align-middle">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="text-center">Cant.</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-center">Quitar</th>
                </tr>
            </thead>
            <tbody>
                ${filas}
            </tbody>
        </table>
    `;

    if (spanArticulos) {
        spanArticulos.textContent = String(sumaUnidades);
    }
    actualizarResumenTotalesDOM();
    if (resumenRevision) {
        resumenRevision.innerHTML = lineasRevision.join('<br>');
    }

    if (esModoVentaEmpleado) {
        actualizarEstadoEfectivo();
        if (document.getElementById('metodoPago')?.value === 'tarjeta') {
            actualizarEstadoVisualTarjeta();
        }
    } else {
        actualizarEstadoVisualTarjeta();
    }
}

/**
 * Carga el historial de ventas para el módulo de empleados.
 */
window.cargarHistorialVentas = function() {
    const contenedor = document.getElementById('tablaHistorialVentas');
    if (!contenedor) {
        return;
    }

    fetch('api.php?accion=historial_ventas')
        .then(response => response.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                contenedor.innerHTML = `
                    <div class="p-3 text-center text-secondary">
                        Aún no se han registrado ventas en el sistema.
                    </div>
                `;
                return;
            }

            let filas = '';
            data.forEach(function(venta) {
                let detallePago = '';
                let badgeClase = 'bg-success';
                if (venta.metodo_pago === 'efectivo') {
                    detallePago = `Efectivo (Recibido: ${formatoMoneda(venta.monto_recibido)} · Cambio: ${formatoMoneda(venta.cambio)})`;
                } else if (venta.metodo_pago === 'transferencia') {
                    detallePago = `Transferencia ${escaparHTML(venta.banco_transferencia || '')} (**** ${escaparHTML(venta.cuenta_origen_ultimos4 || '')}) · Ref: <code>${escaparHTML(venta.referencia_transferencia || '')}</code>`;
                    if (venta.estado_transferencia === 'Rechazada') badgeClase = 'bg-danger';
                    else if (venta.estado_transferencia !== 'Confirmada') badgeClase = 'bg-warning text-dark';
                } else {
                    detallePago = `Tarjeta ${escaparHTML(venta.marca_tarjeta || '')} (**** ${escaparHTML(venta.ultimos_cuatro || '')})`;
                }

                filas += `
                    <tr>
                        <td class="fw-bold text-info">${escaparHTML(venta.folio)}</td>
                        <td>${escaparHTML(venta.fecha_operacion)}</td>
                        <td>${escaparHTML(venta.nombre_operador)}</td>
                        <td><small>${escaparHTML(venta.resumen_productos || '')}</small></td>
                        <td><small>${detallePago}</small></td>
                        <td class="fw-bold">${formatoMoneda(venta.total)} MXN</td>
                        <td><span class="badge ${badgeClase}">${escaparHTML(venta.estado_pago)}</span></td>
                        <td class="text-nowrap">
                            <a
                                href="ticket.php?id=${venta.id_venta}"
                                target="_blank"
                                class="btn btn-primary btn-sm">
                                Ver Ticket PDF
                            </a>
                            <a
                                href="ticket.php?id=${venta.id_venta}&descargar=1"
                                class="btn btn-outline-info btn-sm">
                                Descargar
                            </a>
                        </td>
                    </tr>
                `;
            });

            contenedor.innerHTML = `
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha y hora</th>
                            <th>Empleado</th>
                            <th>Productos vendidos</th>
                            <th>Detalle de pago</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Comprobante 80mm</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filas}
                    </tbody>
                </table>
            `;
        })
        .catch(error => {
            console.error('Error al cargar historial de ventas:', error);
        });
};

/**
 * Carga el historial privado de compras del cliente en sesión.
 */
window.cargarHistorialCompras = function() {
    const contenedor = document.getElementById('tablaHistorialCompras');
    if (!contenedor) {
        return;
    }

    fetch('api.php?accion=historial_compras')
        .then(response => response.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                contenedor.innerHTML = `
                    <div class="p-3 text-center text-secondary">
                        Aún no has realizado compras con tu cuenta.
                    </div>
                `;
                return;
            }

            let filas = '';
            data.forEach(function(compra) {
                let infoPago = '';
                let badgeClase = 'bg-success';
                let btnExtra = '';

                if (compra.metodo_pago === 'transferencia') {
                    infoPago = `Transferencia ${escaparHTML(compra.banco_transferencia || '')} (**** ${escaparHTML(compra.cuenta_origen_ultimos4 || '')})<br><small class="text-secondary">Ref: ${escaparHTML(compra.referencia_transferencia || '')}</small>`;
                    if (compra.estado_transferencia === 'Rechazada') {
                        badgeClase = 'bg-danger';
                    } else if (compra.estado_transferencia !== 'Confirmada') {
                        badgeClase = 'bg-warning text-dark';
                        btnExtra = `<a href="transferencias.php" class="btn btn-warning btn-sm mt-1 d-block">Adjuntar / Ver estado</a>`;
                    }
                } else {
                    infoPago = `Tarjeta ${escaparHTML(compra.marca_tarjeta || '')} (**** ${escaparHTML(compra.ultimos_cuatro || '')})`;
                }

                filas += `
                    <tr>
                        <td class="fw-bold text-info">${escaparHTML(compra.folio)}</td>
                        <td>${escaparHTML(compra.fecha_operacion)}</td>
                        <td><small>${escaparHTML(compra.resumen_productos || '')}</small></td>
                        <td><small>${infoPago}</small></td>
                        <td class="fw-bold">${formatoMoneda(compra.total)} MXN</td>
                        <td><span class="badge ${badgeClase}">${escaparHTML(compra.estado_pago)}</span></td>
                        <td class="text-nowrap">
                            <a
                                href="ticket.php?id=${compra.id_venta}"
                                target="_blank"
                                class="btn btn-primary btn-sm">
                                Ver Ticket PDF
                            </a>
                            <a
                                href="ticket.php?id=${compra.id_venta}&descargar=1"
                                class="btn btn-outline-info btn-sm">
                                Descargar PDF
                            </a>
                            ${btnExtra}
                        </td>
                    </tr>
                `;
            });

            contenedor.innerHTML = `
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha de compra</th>
                            <th>Productos adquiridos</th>
                            <th>Método de pago</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Comprobante 80mm</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filas}
                    </tbody>
                </table>
            `;
        })
        .catch(error => {
            console.error('Error al cargar historial de compras:', error);
        });
};

// Eventos de búsqueda en catálogo
const inputBuscar = document.getElementById('buscarProducto');
if (inputBuscar) {
    inputBuscar.addEventListener('input', function() {
        renderizarProductosDisponibles();
    });

    // Si en punto de venta se escanea código de barras exacto y se presiona Enter, lo agrega
    inputBuscar.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            const termino = inputBuscar.value.trim();
            if (!termino) return;
            const coincidenciaExacta = catalogoProductos.find(function(p) {
                return String(p.cod_barras).toLowerCase() === termino.toLowerCase();
            });
            if (coincidenciaExacta) {
                event.preventDefault();
                agregarAlCarrito(coincidenciaExacta.id_producto);
                inputBuscar.value = '';
                renderizarProductosDisponibles();
            }
        }
    });
}

// Eventos para cambio de método de pago (Efectivo vs Tarjeta vs Transferencia bancaria)
const selectMetodoPago = document.getElementById('metodoPago');

function sincronizarMetodoPagoVista() {
    if (!selectMetodoPago) {
        return;
    }
    const bloqueEfectivo = document.getElementById('bloqueEfectivo');
    const bloqueTarjeta = document.getElementById('bloqueTarjeta');
    const bloqueTransferencia = document.getElementById('bloqueTransferencia');
    const metodo = selectMetodoPago.value;

    if (bloqueEfectivo) bloqueEfectivo.classList.add('d-none');
    if (bloqueTarjeta) bloqueTarjeta.classList.add('d-none');
    if (bloqueTransferencia) bloqueTransferencia.classList.add('d-none');

    if (metodo === 'efectivo') {
        if (bloqueEfectivo) bloqueEfectivo.classList.remove('d-none');
        actualizarResumenTotalesDOM();
        actualizarEstadoEfectivo();
    } else if (metodo === 'transferencia') {
        if (bloqueTransferencia) bloqueTransferencia.classList.remove('d-none');
        actualizarEstadoVisualTransferencia();
    } else {
        if (bloqueTarjeta) bloqueTarjeta.classList.remove('d-none');
        actualizarEstadoVisualTarjeta();
    }
}

if (selectMetodoPago) {
    selectMetodoPago.addEventListener('change', sincronizarMetodoPagoVista);
}

// Evento en tiempo real para detección y validación de banco en Transferencia Bancaria
const inputCuentaTransferencia = document.getElementById('cuentaTransferencia');
if (inputCuentaTransferencia) {
    inputCuentaTransferencia.addEventListener('input', function() {
        actualizarEstadoVisualTransferencia();
    });
}

// Evento en tiempo real para cálculo de dinero recibido y cambio
const inputMontoRecibido = document.getElementById('montoRecibido');
if (inputMontoRecibido) {
    inputMontoRecibido.addEventListener('input', function() {
        actualizarEstadoEfectivo();
    });
}

// Eventos en tiempo real para detección y validación de tarjeta bancaria (formato 0000-0000-0000-0000)
const inputNumeroTarjeta = document.getElementById('numeroTarjeta');
if (inputNumeroTarjeta) {
    inputNumeroTarjeta.addEventListener('input', function() {
        inputNumeroTarjeta.value = formatearNumeroTarjetaGuiones(inputNumeroTarjeta.value);
        actualizarEstadoVisualTarjeta();
    });
}

const inputVencimientoTarjeta = document.getElementById('vencimientoTarjeta');
if (inputVencimientoTarjeta) {
    inputVencimientoTarjeta.addEventListener('input', function() {
        let limpio = inputVencimientoTarjeta.value.replace(/[^\d\/]/g, '');
        if (limpio.length === 2 && !limpio.includes('/')) {
            limpio = limpio + '/';
        }
        inputVencimientoTarjeta.value = limpio;

        const feedbackExtra = document.getElementById('feedbackExtraTarjeta');
        if (feedbackExtra && limpio.length >= 5) {
            const valFecha = validarFechaVencimientoJS(limpio);
            feedbackExtra.innerHTML = `<span class="text-${valFecha.valido ? 'info' : 'danger'}">${valFecha.mensaje}</span>`;
        }
    });
}

const inputCvvTarjeta = document.getElementById('cvvTarjeta');
if (inputCvvTarjeta) {
    inputCvvTarjeta.addEventListener('input', function() {
        inputCvvTarjeta.value = inputCvvTarjeta.value.replace(/\D/g, '');
    });
}

// Envío del formulario de venta (empleado) o compra (cliente)
const formularioOperacion = document.getElementById('formPagoVenta') || document.getElementById('formPagoCompra');
if (formularioOperacion) {
    formularioOperacion.addEventListener('submit', function(event) {
        event.preventDefault();

        // Bloquear doble clic si ya hay una petición en curso
        if (procesandoOperacion) {
            return;
        }

        if (carrito.length === 0) {
            mostrarAlerta('Debes agregar al menos un producto al carrito antes de continuar.', 'warning');
            return;
        }

        const totalCalculado = obtenerTotalCarrito();
        if (totalCalculado <= 0) {
            mostrarAlerta('El importe total debe ser mayor a $0.00 MXN.', 'danger');
            return;
        }

        const selectMPForm = document.getElementById('metodoPago');
        const metodoSeleccionado = selectMPForm
            ? selectMPForm.value
            : (esModoVentaEmpleado ? 'efectivo' : 'tarjeta');

        let payload = {
            metodo_pago: metodoSeleccionado,
            total_esperado: totalCalculado,
            token_operacion: tokenOperacionActual,
            productos: carrito.map(function(item) {
                return {
                    id_producto: item.id_producto,
                    cantidad: item.cantidad,
                    precio: item.precio
                };
            })
        };

        let archivoComprobanteTrf = null;

        if (metodoSeleccionado === 'efectivo') {
            const estadoEfectivo = actualizarEstadoEfectivo();
            if (!estadoEfectivo.valido) {
                mostrarAlerta(estadoEfectivo.mensaje, 'danger');
                return;
            }
            payload.monto_recibido = estadoEfectivo.recibido;
        } else if (metodoSeleccionado === 'transferencia') {
            const estadoTrf = actualizarEstadoVisualTransferencia();
            if (!estadoTrf.valido) {
                mostrarAlerta(estadoTrf.mensaje, 'danger');
                return;
            }

            const titularTrf = (document.getElementById('titularTransferencia')?.value || '').trim();
            const refTrf = (document.getElementById('referenciaTransferencia')?.value || '').trim();
            const inputFileTrf = document.getElementById('comprobanteTransferencia');

            if (titularTrf.length < 3) {
                mostrarAlerta('Ingresa el nombre del titular ordenante de la transferencia (mínimo 3 caracteres).', 'danger');
                return;
            }

            if (refTrf !== '' && !/^[A-Za-z0-9\-\_\/\s]{4,60}$/.test(refTrf)) {
                mostrarAlerta('La referencia de transferencia solo debe contener letras, números y guiones (4 a 60 caracteres).', 'danger');
                return;
            }

            if (inputFileTrf && inputFileTrf.files && inputFileTrf.files[0]) {
                archivoComprobanteTrf = inputFileTrf.files[0];
            }

            payload.transferencia = {
                cuenta_o_clabe: document.getElementById('cuentaTransferencia').value.trim(),
                titular: titularTrf,
                referencia_cliente: refTrf
            };
        } else {
            const estadoTarjeta = actualizarEstadoVisualTarjeta();
            if (!estadoTarjeta.valido) {
                mostrarAlerta(estadoTarjeta.mensaje, 'danger');
                return;
            }

            const titular = (document.getElementById('titularTarjeta')?.value || '').trim();
            const vencimiento = (document.getElementById('vencimientoTarjeta')?.value || '').trim();
            const cvv = (document.getElementById('cvvTarjeta')?.value || '').trim();

            if (titular.length < 3) {
                mostrarAlerta('Ingresa el nombre del titular de la tarjeta (mínimo 3 caracteres).', 'danger');
                return;
            }

            const estadoFecha = validarFechaVencimientoJS(vencimiento);
            if (!estadoFecha.valido) {
                mostrarAlerta(estadoFecha.mensaje, 'danger');
                return;
            }

            if (!/^\d+$/.test(cvv) || !estadoTarjeta.infoMarca.cvvLongitud.includes(cvv.length)) {
                mostrarAlerta(`Ingresa un código CVV válido para ${estadoTarjeta.marca}.`, 'danger');
                return;
            }

            payload.tarjeta = {
                numero: document.getElementById('numeroTarjeta').value.trim(),
                titular: titular,
                vencimiento: vencimiento,
                cvv: cvv
            };
        }

        const msgConfirmPago = metodoSeleccionado === 'transferencia'
            ? `¿Confirmas registrar esta operación por ${formatoMoneda(totalCalculado)} MXN mediante Transferencia Bancaria? Los productos quedarán reservados hasta que se verifique tu pago.`
            : `¿Confirmas registrar el pago por ${formatoMoneda(totalCalculado)} MXN mediante ${metodoSeleccionado}?`;

        if (!confirm(msgConfirmPago)) {
            return;
        }

        procesandoOperacion = true;
        const botonConfirmar = document.getElementById('btnConfirmarOperacion');
        const textoOriginalBoton = botonConfirmar ? botonConfirmar.textContent : '';
        if (botonConfirmar) {
            botonConfirmar.disabled = true;
            botonConfirmar.textContent = 'Procesando operación...';
        }

        const endpointAccion = esModoVentaEmpleado ? 'registrar_venta' : 'registrar_compra';
        let fetchOptions;

        if (archivoComprobanteTrf) {
            const formData = new FormData();
            formData.append('payload', JSON.stringify(payload));
            formData.append('comprobante', archivoComprobanteTrf);
            fetchOptions = {
                method: 'POST',
                body: formData
            };
        } else {
            fetchOptions = {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            };
        }

        fetch('api.php?accion=' + endpointAccion, fetchOptions)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                mostrarAlerta(data.message || 'No se pudo completar la operación.', 'danger');
                return;
            }

            // Operación exitosa: generar nuevo token de idempotencia y limpiar carrito
            tokenOperacionActual = generarTokenUnico();
            carrito = [];

            if (document.getElementById('montoRecibido')) document.getElementById('montoRecibido').value = '';
            if (document.getElementById('numeroTarjeta')) document.getElementById('numeroTarjeta').value = '';
            if (document.getElementById('vencimientoTarjeta')) document.getElementById('vencimientoTarjeta').value = '';
            if (document.getElementById('cvvTarjeta')) document.getElementById('cvvTarjeta').value = '';
            if (document.getElementById('cuentaTransferencia')) document.getElementById('cuentaTransferencia').value = '';
            if (document.getElementById('referenciaTransferencia')) document.getElementById('referenciaTransferencia').value = '';
            if (document.getElementById('comprobanteTransferencia')) document.getElementById('comprobanteTransferencia').value = '';
            actualizarEstadoVisualTarjeta();
            actualizarEstadoVisualTransferencia();

            const op = data.operacion;
            let resumenPagoConfirmado = '';
            if (op.metodo_pago === 'efectivo') {
                resumenPagoConfirmado = `
                    <div><strong>Método:</strong> Efectivo</div>
                    <div><strong>Recibido:</strong> ${formatoMoneda(op.monto_recibido)} MXN · <strong>Cambio:</strong> ${formatoMoneda(op.cambio)} MXN</div>
                `;
            } else if (op.metodo_pago === 'transferencia') {
                resumenPagoConfirmado = `
                    <div><strong>Método:</strong> Transferencia bancaria (${escaparHTML(op.banco_transferencia || '')} **** ${escaparHTML(op.cuenta_origen_ultimos4 || '')})</div>
                    <div><strong>Estado:</strong> <span class="badge bg-warning text-dark">${escaparHTML(op.estado_transferencia || op.estado_pago)}</span> · <strong>Ref. pago:</strong> <code>${escaparHTML(op.referencia_transferencia || '')}</code></div>
                    <div class="mt-1"><a href="transferencias.php" class="btn btn-outline-dark btn-sm py-0">Ir a módulo de transferencias</a></div>
                `;
            } else {
                const detalleExtra = Number(op.cargo_extra) > 0
                    ? ` · <strong>Cargo extra (${Number(op.porcentaje_extra).toFixed(2)}%):</strong> +${formatoMoneda(op.cargo_extra)} MXN`
                    : '';
                resumenPagoConfirmado = `
                    <div><strong>Método:</strong> Tarjeta (${escaparHTML(op.marca_tarjeta)} **** ${escaparHTML(op.ultimos_cuatro)})${detalleExtra}</div>
                    <div><strong>Estado:</strong> ${escaparHTML(op.estado_pago)} · <strong>Ref:</strong> ${escaparHTML(op.referencia_simulada || '')}</div>
                `;
            }

            document.getElementById('mensaje').innerHTML = '';
            const contenedorConfirmacion = document.getElementById('confirmacionOperacion');
            if (contenedorConfirmacion) {
                contenedorConfirmacion.innerHTML = `
                    <div class="alert alert-success border-info shadow-sm mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h5 class="alert-heading fw-bold mb-1">✓ ${escaparHTML(data.message)}</h5>
                                <div class="small">
                                    <div><strong>Folio:</strong> ${escaparHTML(op.folio)} · <strong>Total pagado:</strong> ${formatoMoneda(op.total)} MXN</div>
                                    ${resumenPagoConfirmado}
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    href="${escaparHTML(op.ticket_url)}"
                                    target="_blank"
                                    class="btn btn-primary">
                                    Abrir / Imprimir Ticket PDF (80 mm)
                                </a>
                                <a
                                    href="${escaparHTML(op.ticket_url)}&descargar=1"
                                    class="btn btn-outline-dark">
                                    Descargar Ticket PDF
                                </a>
                            </div>
                        </div>
                    </div>
                `;
            }

            cargarInventarioDisponible();
            if (esModoVentaEmpleado) {
                cargarHistorialVentas();
            } else {
                cargarHistorialCompras();
            }

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        })
        .catch(error => {
            console.error('Error al procesar la operación:', error);
            mostrarAlerta('Error de comunicación con el servidor.', 'danger');
        })
        .finally(() => {
            procesandoOperacion = false;
            if (botonConfirmar) {
                botonConfirmar.disabled = false;
                botonConfirmar.textContent = textoOriginalBoton;
            }
        });
    });
}

// Inicialización automática e inmediata de la pantalla
renderizarProductosDisponibles();
renderizarCarrito();
cargarInventarioDisponible();

sincronizarMetodoPagoVista();
if (esModoVentaEmpleado) {
    cargarHistorialVentas();
} else {
    cargarHistorialCompras();
}

}
