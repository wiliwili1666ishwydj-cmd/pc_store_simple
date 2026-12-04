<?php

require_once "seguridad.php";
soloAdmin();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>NEXUS PC | Empleados</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="css/estilos.css">

</head>

<body>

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
            Agregar empleados
        </h2>

        <div id="mensaje"></div>

        <div class="card shadow-sm my-3">

            <div class="card-body">

                <form
                    id="formCuenta"
                    class="row g-3">

                    <input
                        type="hidden"
                        id="id">

                    <div class="col-md-6">

                        <label for="usuario" class="form-label">
                            Usuario
                        </label>

                        <input
                            type="text"
                            id="usuario"
                            class="form-control"
                            required>

                    </div>

                    <div class="col-md-6">

                        <label for="alias" class="form-label">
                            Alias
                        </label>

                        <input
                            type="text"
                            id="alias"
                            class="form-control"
                            required>

                    </div>

                    <div class="col-md-6">

                        <label for="clave" class="form-label">
                            Clave
                        </label>

                        <input
                            type="password"
                            id="clave"
                            class="form-control">

                        <small class="text-secondary">
                            Mínimo 8 caracteres, mayúscula, minúscula, número y carácter especial.
                        </small>

                    </div>

                    <div class="col-md-6">

                        <label for="telefono" class="form-label">
                            Teléfono
                        </label>

                        <input
                            type="tel"
                            id="telefono"
                            class="form-control"
                            required>

                    </div>

                    <div class="col-md-6">

                        <label for="correo" class="form-label">
                            Correo
                        </label>

                        <input
                            type="email"
                            id="correo"
                            class="form-control"
                            required>

                    </div>

                    <div class="col-md-3">

                        <label for="sexo" class="form-label">
                            Sexo
                        </label>

                        <select id="sexo" class="form-select" required>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>

                    </div>

                    <div class="col-md-3">

                        <label for="rol" class="form-label">
                            Tipo
                        </label>

                        <select id="rol" class="form-select" required>
                            <option value="empleado">Empleado</option>
                            <option value="administrador">Administrador</option>
                        </select>

                    </div>

                    <div class="col-12">

                        <button
                            type="submit"
                            class="btn btn-primary">
                            Guardar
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