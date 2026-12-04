<?php

require_once "seguridad.php";

$rol = $_SESSION['rol'];
$esAdmin = ($rol === 'administrador');
$esStaff = in_array($rol, ['administrador', 'empleado'], true);
$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>NEXUS PC | Panel principal</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="css/estilos.css?v=<?php echo $versionCss; ?>">

</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container-fluid px-4">

            <a
                class="navbar-brand"
                href="panel.php">
                NEXUS PC
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#menuPrincipal">

                <span class="navbar-toggler-icon"></span>

            </button>

            <div
                class="collapse navbar-collapse"
                id="menuPrincipal">

                <ul class="navbar-nav me-auto">

                    <?php if ($esAdmin) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="empleados.php">Empleados</a>
                        </li>
                    <?php } ?>

                    <?php if ($esStaff) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="usuarios.php">Clientes</a>
                        </li>
                    <?php } ?>

                    <li class="nav-item">
                        <a class="nav-link" href="productos.php">Productos</a>
                    </li>

                    <?php if ($esStaff) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="ventas.php">Ventas</a>
                        </li>
                    <?php } ?>

                    <li class="nav-item">
                        <a class="nav-link" href="compras.php">
                            <?php echo ($rol === 'usuario') ? 'Comprar productos' : 'Compras'; ?>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="transferencias.php">
                            <?php echo ($rol === 'usuario') ? 'Mis transferencias' : 'Transferencias'; ?>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="devoluciones.php">Devoluciones</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="garantias.php">Garantías</a>
                    </li>

                    <?php if ($esStaff) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="reportes.php">Reportes</a>
                        </li>
                    <?php } ?>

                    <?php if ($esAdmin) { ?>
                        <li class="nav-item">
                            <a class="nav-link" href="configuracion.php">Configuración</a>
                        </li>
                    <?php } ?>

                    <li class="nav-item">
                        <a class="nav-link" href="perfil.php">Mi perfil</a>
                    </li>

                </ul>

                <span class="navbar-text me-3">
                    <?php echo htmlspecialchars($_SESSION['alias']); ?>
                    ·
                    <strong><?php echo htmlspecialchars($rol); ?></strong>
                </span>

                <a
                    class="btn btn-outline-danger btn-sm"
                    href="cerrar_sesion.php">
                    Cerrar sesión
                </a>

            </div>

        </div>

    </nav>

    <main class="container py-5">

        <div class="bienvenida mb-4">

            <h1 class="page-title">
                Panel principal — NEXUS PC
            </h1>

            <p class="mb-0">
                Bienvenido al sistema integral de venta, pagos, inventario, postventa y soporte de equipos y componentes de PC.
                Selecciona un módulo según los permisos de tu cuenta.
            </p>

        </div>

        <div class="row g-3">

            <?php if ($esStaff) { ?>
                <div class="col-md-4">
                    <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="text-info fw-bold">Punto de Venta</h5>
                            <p class="text-secondary small">Registra ventas en mostrador en efectivo, tarjeta o transferencia bancaria y emite tickets PDF de 80 mm.</p>
                        </div>
                        <a href="ventas.php" class="btn btn-primary btn-sm">Ir a Ventas</a>
                    </div>
                </div>
            <?php } ?>

            <div class="col-md-4">
                <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="text-info fw-bold"><?php echo ($rol === 'usuario') ? 'Comprar productos' : 'Tienda / Compras'; ?></h5>
                        <p class="text-secondary small">Explora el catálogo disponible, paga con tarjeta o transferencia bancaria y consulta tus tickets.</p>
                    </div>
                    <a href="compras.php" class="btn btn-primary btn-sm">Ir a Tienda</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="text-info fw-bold"><?php echo $esStaff ? 'Transferencias Bancarias' : 'Mis Transferencias'; ?></h5>
                        <p class="text-secondary small">
                            <?php echo $esStaff
                                ? 'Verifica comprobantes, confirma ingresos bancarios o rechaza pagos liberando inventario reservado.'
                                : 'Consulta los datos bancarios de NEXUS PC, adjunta tus comprobantes y revisa el estado de tus pagos.'; ?>
                        </p>
                    </div>
                    <a href="transferencias.php" class="btn btn-primary btn-sm">Abrir Transferencias</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="text-info fw-bold">Módulo de Devoluciones</h5>
                        <p class="text-secondary small">Administra devoluciones de dinero y reemplazos con control de condición física y comprobantes oficiales PDF.</p>
                    </div>
                    <a href="devoluciones.php" class="btn btn-primary btn-sm">Gestionar Devoluciones</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="text-info fw-bold">Módulo de Garantías</h5>
                        <p class="text-secondary small">Verifica vigencia por folio, registra fallas, reparaciones, reemplazos o reembolsos con comprobante PDF.</p>
                    </div>
                    <a href="garantias.php" class="btn btn-primary btn-sm">Gestionar Garantías</a>
                </div>
            </div>

            <?php if ($esStaff) { ?>
                <div class="col-md-4">
                    <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="text-info fw-bold">Módulo de Reportes</h5>
                            <p class="text-secondary small">Reportes diarios, semanales, quincenales, mensuales y personalizados con transferencias, inventario y exportación PDF/Excel.</p>
                        </div>
                        <a href="reportes.php" class="btn btn-primary btn-sm">Abrir Reportes</a>
                    </div>
                </div>
            <?php } ?>

            <div class="col-md-4">
                <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="text-info fw-bold">Catálogo e Inventario</h5>
                        <p class="text-secondary small">Consulta existencias disponibles, reservadas, defectuosas, categorías, precios y meses de garantía.</p>
                    </div>
                    <a href="productos.php" class="btn btn-outline-info btn-sm">Ver Productos</a>
                </div>
            </div>

            <?php if ($esStaff) { ?>
                <div class="col-md-4">
                    <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="text-info fw-bold">Clientes</h5>
                            <p class="text-secondary small">Registra y consulta cuentas de clientes registrados en NEXUS PC.</p>
                        </div>
                        <a href="usuarios.php" class="btn btn-outline-info btn-sm">Gestionar Clientes</a>
                    </div>
                </div>
            <?php } ?>

            <?php if ($esAdmin) { ?>
                <div class="col-md-4">
                    <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="text-info fw-bold">Configuración y Personal</h5>
                            <p class="text-secondary small">Administra empleados, administradores, datos bancarios de recepción y políticas del sistema.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="empleados.php" class="btn btn-outline-info btn-sm">Personal</a>
                            <a href="configuracion.php" class="btn btn-outline-light btn-sm">Configuración</a>
                        </div>
                    </div>
                </div>
            <?php } else { ?>
                <div class="col-md-4">
                    <div class="producto-card h-100 p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="text-info fw-bold">Mi Perfil</h5>
                            <p class="text-secondary small">Actualiza tu nombre, teléfono, correo electrónico y contraseña de acceso.</p>
                        </div>
                        <a href="perfil.php" class="btn btn-outline-info btn-sm">Gestionar Perfil</a>
                    </div>
                </div>
            <?php } ?>

        </div>

    </main>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>
