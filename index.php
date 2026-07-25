<?php
require_once 'classes/Biblioteca.php';

// TODO: Instanciar la clase Biblioteca
$biblioteca = new Biblioteca();

$seccion = $_GET['action'] ?? 'libros'; // libros | usuarios | prestamos
$mensaje = null;
$error = null;

// TODO: Manejar lógica de enrutamiento o acciones (GET/POST)

// --- LIBROS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_libro'])) {
    $libro = new Libro($_POST['titulo'], $_POST['autor'], $_POST['isbn'], (int) $_POST['cantidad']);
    $biblioteca->agregarLibro($libro);
    header('Location: index.php?action=libros&msg=' . urlencode('Libro agregado correctamente.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_libro'])) {
    $id = (int) $_POST['id'];
    $biblioteca->editarLibro($id, [
        'titulo'   => $_POST['titulo'],
        'autor'    => $_POST['autor'],
        'isbn'     => $_POST['isbn'],
        'cantidad' => (int) $_POST['cantidad'],
    ]);
    header('Location: index.php?action=libros&msg=' . urlencode('Libro actualizado correctamente.'));
    exit;
}

if ($seccion === 'eliminar_libro' && isset($_GET['id'])) {
    $biblioteca->eliminarLibro((int) $_GET['id']);
    header('Location: index.php?action=libros&msg=' . urlencode('Libro eliminado.'));
    exit;
}

// --- USUARIOS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_usuario'])) {
    $usuario = new Usuario($_POST['nombre'], $_POST['email'], $_POST['telefono']);
    $biblioteca->agregarUsuario($usuario);
    header('Location: index.php?action=usuarios&msg=' . urlencode('Usuario agregado correctamente.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_usuario'])) {
    $id = (int) $_POST['id'];
    $biblioteca->editarUsuario($id, [
        'nombre'   => $_POST['nombre'],
        'email'    => $_POST['email'],
        'telefono' => $_POST['telefono'],
    ]);
    header('Location: index.php?action=usuarios&msg=' . urlencode('Usuario actualizado correctamente.'));
    exit;
}

if ($seccion === 'eliminar_usuario' && isset($_GET['id'])) {
    $biblioteca->eliminarUsuario((int) $_GET['id']);
    header('Location: index.php?action=usuarios&msg=' . urlencode('Usuario eliminado.'));
    exit;
}

// --- PRÉSTAMOS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prestar_libro'])) {
    $resultado = $biblioteca->prestarLibro((int) $_POST['libro_id'], (int) $_POST['usuario_id']);
    if ($resultado['ok']) {
        header('Location: index.php?action=prestamos&msg=' . urlencode('Préstamo registrado correctamente.'));
    } else {
        header('Location: index.php?action=prestamos&err=' . urlencode($resultado['error']));
    }
    exit;
}

if ($seccion === 'devolver_libro' && isset($_GET['id'])) {
    $resultado = $biblioteca->devolverLibro((int) $_GET['id']);
    if ($resultado['ok']) {
        header('Location: index.php?action=prestamos&msg=' . urlencode('Devolución registrada correctamente.'));
    } else {
        header('Location: index.php?action=prestamos&err=' . urlencode($resultado['error']));
    }
    exit;
}

// Mensajes vía query string (patrón post-redirect-get)
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
}
if (isset($_GET['err'])) {
    $error = $_GET['err'];
}

// Libro/usuario a editar (si aplica)
$libroEditar = null;
if ($seccion === 'editar_libro' && isset($_GET['id'])) {
    $libroEditar = $biblioteca->buscarLibro((int) $_GET['id']);
}
$usuarioEditar = null;
if ($seccion === 'editar_usuario' && isset($_GET['id'])) {
    $usuarioEditar = $biblioteca->buscarUsuario((int) $_GET['id']);
}

function h($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Biblioteca</title>
    <style>
        /* TODO: Agregar estilos CSS */
       * { box-sizing: border-box; }
        body {
            font-family: -apple-system, Segoe UI, Arial, sans-serif;
            margin: 0;
            background: #f4f6f8;
            color: #222;
        }
        .container { max-width: 960px; margin: 0 auto; padding: 20px; }
        h1 { margin-bottom: 4px; }
        h2 { border-bottom: 2px solid #2c3e50; padding-bottom: 6px; }
        nav {
            margin-bottom: 20px;
            background: #2c3e50;
            padding: 12px 16px;
            border-radius: 6px;
        }
        nav a {
            margin-right: 18px;
            text-decoration: none;
            color: #fff;
            font-weight: bold;
        }
        nav a.active, nav a:hover { color: #f1c40f; }
        .card {
            background: #fff;
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e0e0e0; }
        th { background: #f0f2f4; }
        tr:hover { background: #fafafa; }
        form.inline { display: inline; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; align-items: end; }
        label { display: block; font-size: 0.85em; margin-bottom: 4px; color: #555; }
        input, select { width: 100%; padding: 7px; border: 1px solid #ccc; border-radius: 4px; }
        button, .btn {
            background: #2c3e50; color: #fff; border: none; padding: 7px 14px;
            border-radius: 4px; cursor: pointer; font-size: 0.9em; text-decoration: none; display: inline-block;
        }
        button:hover, .btn:hover { background: #1a252f; }
        .btn-danger { background: #c0392b; }
        .btn-danger:hover { background: #922b21; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #1e8449; }
        .alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .alert-ok { background: #d4efdf; color: #1e8449; }
        .alert-err { background: #fadbd8; color: #922b21; }
        .badge { padding: 2px 8px; border-radius: 10px; font-size: 0.8em; }
        .badge-activo { background: #fdebd0; color: #9c640c; }
        .badge-devuelto { background: #d5f5e3; color: #1e8449; }
        .actions a, .actions button { margin-right: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Biblioteca Mini-App</h1>
        <p>Gestión de libros, usuarios y préstamos.</p>
        
        <nav>
            <a href="index.php?action=libros" class="<?= $seccion === 'libros' || $seccion === 'editar_libro' ? 'active' : '' ?>">Inicio / Libros</a>
            <a href="index.php?action=usuarios" class="<?= $seccion === 'usuarios' || $seccion === 'editar_usuario' ? 'active' : '' ?>">Usuarios</a>
            <a href="index.php?action=prestamos" class="<?= $seccion === 'prestamos' ? 'active' : '' ?>">Préstamos</a>
        </nav>

         <?php if ($mensaje): ?>
            <div class="alert alert-ok"><?= h($mensaje) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-err"><?= h($error) ?></div>
        <?php endif; ?>

        <div id="content">
        <?php if ($seccion === 'libros' || $seccion === 'editar_libro'): ?>

            <div class="card">
                <h2><?= $libroEditar ? 'Editar Libro' : 'Agregar Nuevo Libro' ?></h2>
                <form method="post" action="index.php" class="form-grid">
                    <?php if ($libroEditar): ?>
                        <input type="hidden" name="id" value="<?= h($libroEditar['id']) ?>">
                    <?php endif; ?>
                    <div>
                        <label>Título</label>
                        <input type="text" name="titulo" required value="<?= h($libroEditar['titulo'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Autor</label>
                        <input type="text" name="autor" required value="<?= h($libroEditar['autor'] ?? '') ?>">
                    </div>
                    <div>
                        <label>ISBN</label>
                        <input type="text" name="isbn" value="<?= h($libroEditar['isbn'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Cantidad</label>
                        <input type="number" name="cantidad" min="0" required value="<?= h($libroEditar['cantidad'] ?? 1) ?>">
                    </div>
                    <div>
                        <?php if ($libroEditar): ?>
                            <button type="submit" name="editar_libro" value="1">Guardar cambios</button>
                            <a href="index.php?action=libros" class="btn">Cancelar</a>
                        <?php else: ?>
                            <button type="submit" name="crear_libro" value="1">Agregar libro</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Listado de Libros</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Título</th><th>Autor</th><th>ISBN</th><th>Disponibles</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($biblioteca->obtenerLibros() as $libro): ?>
                        <tr>
                            <td><?= h($libro['id']) ?></td>
                            <td><?= h($libro['titulo']) ?></td>
                            <td><?= h($libro['autor']) ?></td>
                            <td><?= h($libro['isbn']) ?></td>
                            <td><?= h($libro['cantidad']) ?></td>
                            <td class="actions">
                                <a class="btn" href="index.php?action=editar_libro&id=<?= h($libro['id']) ?>">Editar</a>
                                <a class="btn btn-danger" href="index.php?action=eliminar_libro&id=<?= h($libro['id']) ?>"
                                   onclick="return confirm('¿Eliminar este libro?');">Eliminar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($seccion === 'usuarios' || $seccion === 'editar_usuario'): ?>

            <div class="card">
                <h2><?= $usuarioEditar ? 'Editar Usuario' : 'Agregar Nuevo Usuario' ?></h2>
                <form method="post" action="index.php" class="form-grid">
                    <?php if ($usuarioEditar): ?>
                        <input type="hidden" name="id" value="<?= h($usuarioEditar['id']) ?>">
                    <?php endif; ?>
                    <div>
                        <label>Nombre</label>
                        <input type="text" name="nombre" required value="<?= h($usuarioEditar['nombre'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Email</label>
                        <input type="email" name="email" required value="<?= h($usuarioEditar['email'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Teléfono</label>
                        <input type="text" name="telefono" value="<?= h($usuarioEditar['telefono'] ?? '') ?>">
                    </div>
                    <div>
                        <?php if ($usuarioEditar): ?>
                            <button type="submit" name="editar_usuario" value="1">Guardar cambios</button>
                            <a href="index.php?action=usuarios" class="btn">Cancelar</a>
                        <?php else: ?>
                            <button type="submit" name="crear_usuario" value="1">Agregar usuario</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Listado de Usuarios</h2>
                <table>
                    <thead>
                        <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Teléfono</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($biblioteca->obtenerUsuarios() as $usuario): ?>
                        <tr>
                            <td><?= h($usuario['id']) ?></td>
                            <td><?= h($usuario['nombre']) ?></td>
                            <td><?= h($usuario['email']) ?></td>
                            <td><?= h($usuario['telefono']) ?></td>
                            <td class="actions">
                                <a class="btn" href="index.php?action=editar_usuario&id=<?= h($usuario['id']) ?>">Editar</a>
                                <a class="btn btn-danger" href="index.php?action=eliminar_usuario&id=<?= h($usuario['id']) ?>"
                                   onclick="return confirm('¿Eliminar este usuario?');">Eliminar</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($seccion === 'prestamos'): ?>

            <div class="card">
                <h2>Registrar Nuevo Préstamo</h2>
                <form method="post" action="index.php" class="form-grid">
                    <div>
                        <label>Libro</label>
                        <select name="libro_id" required>
                            <option value="">-- Selecciona --</option>
                            <?php foreach ($biblioteca->obtenerLibros() as $libro): ?>
                                <option value="<?= h($libro['id']) ?>" <?= $libro['cantidad'] <= 0 ? 'disabled' : '' ?>>
                                    <?= h($libro['titulo']) ?> (<?= h($libro['cantidad']) ?> disponibles)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Usuario</label>
                        <select name="usuario_id" required>
                            <option value="">-- Selecciona --</option>
                            <?php foreach ($biblioteca->obtenerUsuarios() as $usuario): ?>
                                <option value="<?= h($usuario['id']) ?>"><?= h($usuario['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" name="prestar_libro" value="1">Prestar libro</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Préstamos</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Libro</th><th>Usuario</th><th>Fecha Préstamo</th>
                            <th>Fecha Devolución</th><th>Estado</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($biblioteca->obtenerTodosPrestamos() as $p): ?>
                        <tr>
                            <td><?= h($p['id']) ?></td>
                            <td><?= h($p['libro_titulo']) ?></td>
                            <td><?= h($p['usuario_nombre']) ?></td>
                            <td><?= h($p['fecha_prestamo']) ?></td>
                            <td><?= h($p['fecha_devolucion'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= h($p['estado']) ?>"><?= h($p['estado']) ?></span></td>
                            <td class="actions">
                                <?php if ($p['estado'] === 'activo'): ?>
                                    <a class="btn btn-success" href="index.php?action=devolver_libro&id=<?= h($p['id']) ?>"
                                       onclick="return confirm('¿Registrar la devolución de este libro?');">Devolver</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
        </div>
    </div>
</body>
</html>
