<?php
require_once 'Database.php';
require_once 'Libro.php';
require_once 'Usuario.php';
require_once 'Prestamo.php';

class Biblioteca {
    private $db;
    private $conn;

    public function __construct() {
        // TODO: Inicializar conexión a base de datos
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    // Gestión de Libros
    public function agregarLibro(Libro $libro) {
        // TODO: Insertar libro en base de datos
        $sql = "INSERT INTO libros (titulo, autor, isbn, cantidad) VALUES (:titulo, :autor, :isbn, :cantidad)";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':titulo'   => $libro->getTitulo(),
            ':autor'    => $libro->getAutor(),
            ':isbn'     => $libro->getIsbn(),
            ':cantidad' => $libro->getCantidad(),
        ]);
    }

    public function editarLibro(int $id, $nuevosDatos) {
        // TODO: Actualizar libro en base de datos
        $camposPermitidos = ['titulo', 'autor', 'isbn', 'cantidad'];
        $sets = [];
        $params = [':id' => $id];

        foreach ($nuevosDatos as $campo => $valor) {
            if (in_array($campo, $camposPermitidos, true)) {
                $sets[] = "$campo = :$campo";
                $params[":$campo"] = $valor;
            }
        }

        if (empty($sets)) {
            return false; // Nada válido que actualizar
        }

        $sql = "UPDATE libros SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    public function eliminarLibro(int $id) {
        // TODO: Eliminar libro de base de datos
        $sql = "DELETE FROM libros WHERE id = :id";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    public function obtenerLibros() {
        // TODO: Retornar lista de libros disponibles
        $sql = "SELECT * FROM libros ORDER BY titulo ASC";
        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll();
    }

    public function buscarLibro($id) {
        // TODO: Retornar un libro específico
        $sql = "SELECT * FROM libros WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);

        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    // Gestión de Usuarios
    public function agregarUsuario(Usuario $usuario) {
        // TODO: Insertar usuario en base de datos
        $sql = "INSERT INTO usuarios (nombre, email, telefono) VALUES (:nombre, :email, :telefono)";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':nombre'   => $usuario->getNombre(),
            ':email'    => $usuario->getEmail(),
            ':telefono' => $usuario->getTelefono(),
        ]);
    }

    public function editarUsuario($id, $nuevosDatos) {
        // TODO: Actualizar usuario en base de datos
        $camposPermitidos = ['nombre', 'email', 'telefono'];
        $sets = [];
        $params = [':id' => $id];

        foreach ($nuevosDatos as $campo => $valor) {
            if (in_array($campo, $camposPermitidos, true)) {
                $sets[] = "$campo = :$campo";
                $params[":$campo"] = $valor;
            }
        }

        if (empty($sets)) {
            return false;
        }

        $sql = "UPDATE usuarios SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    public function eliminarUsuario($id) {
        // TODO: Eliminar usuario de base de datos
        $sql = "DELETE FROM usuarios WHERE id = :id";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    public function obtenerUsuarios() {
        // TODO: Retornar lista de usuarios
         $sql = "SELECT * FROM usuarios ORDER BY nombre ASC";
        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll();
    }

    // Gestión de Préstamos
    public function prestarLibro($libro_id, $usuario_id) {
        // TODO: Crear registro de préstamo y actualizar stock de libros
         $libro = $this->buscarLibro($libro_id);

        if (!$libro) {
            return ['ok' => false, 'error' => 'El libro no existe.'];
        }

        if ((int) $libro['cantidad'] <= 0) {
            return ['ok' => false, 'error' => 'No hay ejemplares disponibles de este libro.'];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Crear el registro de préstamo
            $sqlInsert = "INSERT INTO prestamos (libro_id, usuario_id, fecha_prestamo, estado)
                          VALUES (:libro_id, :usuario_id, :fecha_prestamo, 'activo')";
            $stmtInsert = $this->conn->prepare($sqlInsert);
            $stmtInsert->execute([
                ':libro_id'       => $libro_id,
                ':usuario_id'     => $usuario_id,
                ':fecha_prestamo' => date('Y-m-d'),
            ]);

            // 2. Disminuir la cantidad disponible del libro
            $sqlUpdate = "UPDATE libros SET cantidad = cantidad - 1 WHERE id = :id AND cantidad > 0";
            $stmtUpdate = $this->conn->prepare($sqlUpdate);
            $stmtUpdate->execute([':id' => $libro_id]);

            if ($stmtUpdate->rowCount() === 0) {
                // Otro proceso pudo haber agotado el stock justo antes; revertimos todo
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'No hay ejemplares disponibles de este libro.'];
            }

            $this->conn->commit();
            return ['ok' => true, 'prestamo_id' => $this->conn->lastInsertId()];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return ['ok' => false, 'error' => 'Error al registrar el préstamo: ' . $e->getMessage()];
        }
    }

    public function devolverLibro($prestamo_id) {
        // TODO: Actualizar fecha de devolución y estado del préstamo, actualizar stock
        $sqlBuscar = "SELECT * FROM prestamos WHERE id = :id";
        $stmtBuscar = $this->conn->prepare($sqlBuscar);
        $stmtBuscar->execute([':id' => $prestamo_id]);
        $prestamo = $stmtBuscar->fetch();

        if (!$prestamo) {
            return ['ok' => false, 'error' => 'El préstamo no existe.'];
        }

        if ($prestamo['estado'] === 'devuelto') {
            return ['ok' => false, 'error' => 'Este préstamo ya fue devuelto anteriormente.'];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Actualizar el préstamo: fecha de devolución y estado
            $sqlUpdatePrestamo = "UPDATE prestamos
                                  SET fecha_devolucion = :fecha_devolucion, estado = 'devuelto'
                                  WHERE id = :id";
            $stmtUpdatePrestamo = $this->conn->prepare($sqlUpdatePrestamo);
            $stmtUpdatePrestamo->execute([
                ':fecha_devolucion' => date('Y-m-d'),
                ':id'               => $prestamo_id,
            ]);

            // 2. Aumentar la cantidad disponible del libro devuelto
            $sqlUpdateLibro = "UPDATE libros SET cantidad = cantidad + 1 WHERE id = :id";
            $stmtUpdateLibro = $this->conn->prepare($sqlUpdateLibro);
            $stmtUpdateLibro->execute([':id' => $prestamo['libro_id']]);

            $this->conn->commit();
            return ['ok' => true];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return ['ok' => false, 'error' => 'Error al registrar la devolución: ' . $e->getMessage()];
        }
    }

    public function obtenerPrestamosActivos() {
        // TODO: Retornar lista de préstamos activos
        $sql = "SELECT p.id, p.fecha_prestamo, p.fecha_devolucion, p.estado,
                       l.id AS libro_id, l.titulo AS libro_titulo,
                       u.id AS usuario_id, u.nombre AS usuario_nombre
                FROM prestamos p
                INNER JOIN libros l ON p.libro_id = l.id
                INNER JOIN usuarios u ON p.usuario_id = u.id
                WHERE p.estado = 'activo'
                ORDER BY p.fecha_prestamo DESC";
        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll();
    }

    public function obtenerTodosPrestamos() {
        $sql = "SELECT p.id, p.fecha_prestamo, p.fecha_devolucion, p.estado,
                       l.id AS libro_id, l.titulo AS libro_titulo,
                       u.id AS usuario_id, u.nombre AS usuario_nombre
                FROM prestamos p
                INNER JOIN libros l ON p.libro_id = l.id
                INNER JOIN usuarios u ON p.usuario_id = u.id
                ORDER BY p.fecha_prestamo DESC";
        $stmt = $this->conn->query($sql);

        return $stmt->fetchAll();
    }
}
