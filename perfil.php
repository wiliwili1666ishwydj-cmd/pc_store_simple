<?php
require_once "seguridad.php";
require_once "conexion.php";

$rolActual = $_SESSION['rol'] ?? 'usuario';
$idSesion = (int)($_SESSION['id'] ?? 0);
$stmt = $conn->prepare("SELECT id, usuario, alias, telefono, correo, sexo, rol FROM cuentas WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $idSesion);
$stmt->execute();
$perfil = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

$versionCss = @filemtime(__DIR__ . "/css/estilos.css") ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS PC | Mi Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo $versionCss; ?>">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="panel.php">NEXUS PC</a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="panel.php">Volver al panel</a>
                <a class="btn btn-outline-danger btn-sm" href="cerrar_sesion.php">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <main class="container py-4" style="max-width: 720px;">
        <h1 class="page-title mb-3">Mi perfil personal</h1>
        <div id="mensaje"></div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form id="formPerfil" class="row g-3">
                    <div class="col-md-6">
                        <label for="perfUsuario" class="form-label">Nombre completo</label>
                        <input type="text" id="perfUsuario" class="form-control" value="<?php echo htmlspecialchars((string)($perfil['usuario'] ?? '')); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Alias / Usuario de acceso</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars((string)($perfil['alias'] ?? '')); ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label for="perfCorreo" class="form-label">Correo electrónico</label>
                        <input type="email" id="perfCorreo" class="form-control" value="<?php echo htmlspecialchars((string)($perfil['correo'] ?? '')); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="perfTelefono" class="form-label">Teléfono</label>
                        <input type="tel" id="perfTelefono" class="form-control" value="<?php echo htmlspecialchars((string)($perfil['telefono'] ?? '')); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="perfSexo" class="form-label">Sexo</label>
                        <select id="perfSexo" class="form-select">
                            <option value="Masculino" <?php echo (($perfil['sexo'] ?? '') === 'Masculino') ? 'selected' : ''; ?>>Masculino</option>
                            <option value="Femenino" <?php echo (($perfil['sexo'] ?? '') === 'Femenino') ? 'selected' : ''; ?>>Femenino</option>
                            <option value="Otro" <?php echo (($perfil['sexo'] ?? '') === 'Otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="perfClave" class="form-label">Nueva contraseña (opcional)</label>
                        <input type="password" id="perfClave" class="form-control" placeholder="Dejar vacía para mantener actual">
                        <small class="text-secondary">Mín. 8 caracteres, mayúscula, minúscula, número y símbolo.</small>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('formPerfil').addEventListener('submit', function(e) {
            e.preventDefault();
            fetch('api.php?accion=perfil_actualizar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    usuario: document.getElementById('perfUsuario').value.trim(),
                    correo: document.getElementById('perfCorreo').value.trim(),
                    telefono: document.getElementById('perfTelefono').value.trim(),
                    sexo: document.getElementById('perfSexo').value,
                    clave: document.getElementById('perfClave').value
                })
            })
            .then(r => r.json())
            .then(data => {
                document.getElementById('mensaje').innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
                if (data.success) {
                    document.getElementById('perfClave').value = '';
                }
            });
        });
    </script>
</body>
</html>
