<?php
require_once "seguridad.php";
soloAdmin();
require_once "conexion.php";
require_once __DIR__ . "/esquema_v4.php";

$cfg = obtenerConfiguracionSistema($conn);
$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS PC | Configuración del Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo $versionCss; ?>">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="panel.php">NEXUS PC</a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-info btn-sm" href="reportes.php">Reportes</a>
                <a class="btn btn-outline-info btn-sm" href="transferencias.php">Transferencias</a>
                <a class="btn btn-outline-light btn-sm" href="panel.php">Volver al panel</a>
            </div>
        </div>
    </nav>

    <main class="container py-4" style="max-width: 820px;">
        <h1 class="page-title mb-3">Configuración del Sistema (Administradores)</h1>
        <div id="mensaje"></div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="mb-3">Parámetros bancarios de recepción y políticas comerciales</h5>
                <form id="formConfig" class="row g-3">
                    <div class="col-md-6">
                        <label for="cfgTienda" class="form-label">Nombre comercial</label>
                        <input type="text" id="cfgTienda" class="form-control" value="<?php echo htmlspecialchars($cfg['tienda_nombre']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cfgGarantia" class="form-label">Garantía predeterminada (meses)</label>
                        <input type="number" id="cfgGarantia" min="1" max="60" class="form-control" value="<?php echo htmlspecialchars($cfg['garantia_meses_default']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cfgBeneficiario" class="form-label">Beneficiario para transferencias</label>
                        <input type="text" id="cfgBeneficiario" class="form-control" value="<?php echo htmlspecialchars($cfg['banco_beneficiario']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cfgBanco" class="form-label">Banco receptor</label>
                        <input type="text" id="cfgBanco" class="form-control" value="<?php echo htmlspecialchars($cfg['banco_receptor']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cfgClabe" class="form-label">CLABE interbancaria (18 dígitos)</label>
                        <input type="text" id="cfgClabe" maxlength="18" class="form-control" value="<?php echo htmlspecialchars($cfg['banco_clabe']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="cfgCuenta" class="form-label">Número de cuenta</label>
                        <input type="text" id="cfgCuenta" class="form-control" value="<?php echo htmlspecialchars($cfg['banco_cuenta']); ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Guardar configuración</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('formConfig').addEventListener('submit', function(e) {
            e.preventDefault();
            if (!confirm('¿Confirmas guardar los cambios en la configuración del sistema?')) return;

            fetch('api.php?accion=configuracion_guardar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    tienda_nombre: document.getElementById('cfgTienda').value.trim(),
                    garantia_meses_default: document.getElementById('cfgGarantia').value,
                    banco_beneficiario: document.getElementById('cfgBeneficiario').value.trim(),
                    banco_receptor: document.getElementById('cfgBanco').value.trim(),
                    banco_clabe: document.getElementById('cfgClabe').value.trim(),
                    banco_cuenta: document.getElementById('cfgCuenta').value.trim()
                })
            })
            .then(r => r.json())
            .then(data => {
                document.getElementById('mensaje').innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
            });
        });
    </script>
</body>
</html>
