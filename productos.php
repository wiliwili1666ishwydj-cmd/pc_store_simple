<?php

require_once "seguridad.php";

$rol = $_SESSION['rol'];
$puedeEditar = in_array($rol, ['administrador', 'empleado'], true);
$puedeEliminar = $rol === 'administrador';

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>NEXUS PC | Productos</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="css/estilos.css">

</head>

<body
    data-editar="<?php echo $puedeEditar ? 1 : 0; ?>"
    data-eliminar="<?php echo $puedeEliminar ? 1 : 0; ?>">

    <nav class="navbar navbar-dark">

        <div class="container">

            <a class="navbar-brand" href="panel.php">
                NEXUS PC
            </a>

            <a class="btn btn-outline-light btn-sm" href="panel.php">
                Volver
            </a>

        </div>

    </nav>

    <main class="container py-4">

        <h2 class="page-title">
            Productos
        </h2>

        <div id="mensaje"></div>

        <?php if ($puedeEditar) { ?>

            <div class="card shadow-sm my-3">

                <div class="card-body">

                    <form
                        id="formProducto"
                        class="row g-3">

                        <input
                            type="hidden"
                            id="id_producto">

                        <div class="col-md-4">

                            <label for="cod_barras" class="form-label">
                                Código de barras
                            </label>

                            <input
                                type="text"
                                id="cod_barras"
                                class="form-control"
                                required>

                        </div>

                        <div class="col-md-8">

                            <label for="nombre" class="form-label">
                                Nombre del producto
                            </label>

                            <input
                                type="text"
                                id="nombre"
                                class="form-control"
                                required>

                        </div>

                        <div class="col-md-3">

                            <label for="cantidad" class="form-label">
                                Cantidad
                            </label>

                            <input
                                type="number"
                                id="cantidad"
                                min="0"
                                class="form-control"
                                required>

                        </div>

                        <div class="col-md-4">

                            <label for="proveedor" class="form-label">
                                Proveedor
                            </label>

                            <input
                                type="text"
                                id="proveedor"
                                class="form-control">

                        </div>

                        <div class="col-md-3">

                            <label for="categoria" class="form-label">
                                Categoría
                            </label>

                            <input
                                type="text"
                                id="categoria"
                                class="form-control"
                                value="Componentes"
                                placeholder="Ej. Monitores, Periféricos">

                        </div>

                        <div class="col-md-2">

                            <label for="meses_garantia" class="form-label">
                                Garantía (meses)
                            </label>

                            <input
                                type="number"
                                id="meses_garantia"
                                min="1"
                                max="60"
                                value="12"
                                class="form-control">

                        </div>

                        <div class="col-md-4">

                            <label for="fecha_caducidad" class="form-label">
                                Fecha de caducidad
                            </label>

                            <input
                                type="date"
                                id="fecha_caducidad"
                                class="form-control">

                        </div>

                        <div class="col-12">

                            <label for="especificaciones" class="form-label">
                                Especificaciones
                            </label>

                            <textarea
                                id="especificaciones"
                                class="form-control"
                                rows="3"></textarea>

                        </div>

                        <div class="col-md-6">

                            <label for="costo_compra" class="form-label">
                                Costo de compra
                            </label>

                            <input
                                type="number"
                                id="costo_compra"
                                min="0"
                                step="0.01"
                                class="form-control"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label for="costo_venta" class="form-label">
                                Costo de venta
                            </label>

                            <input
                                type="number"
                                id="costo_venta"
                                min="0"
                                step="0.01"
                                class="form-control"
                                required>

                        </div>

                        <div class="col-12">

                            <button
                                type="submit"
                                class="btn btn-primary">
                                Guardar producto
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary"
                                onclick="limpiar()">
                                Limpiar
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        <?php } ?>

        <div class="card shadow-sm">

            <div class="card-body">

                <h5>Información guardada</h5>

                <div
                    class="table-responsive"
                    id="tabla">
                </div>

            </div>

        </div>

    </main>

    <script src="js/funciones.js?v=<?php echo @filemtime(__DIR__ . '/js/funciones.js') ?: time(); ?>"></script>

</body>

</html>