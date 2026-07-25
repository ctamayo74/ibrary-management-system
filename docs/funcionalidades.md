# Documentación de Funcionalidades

Este documento detalla cada funcionalidad implementada sobre la plantilla base, el archivo donde vive y las reglas de negocio aplicadas.

## 1. Conexión a la base de datos — `classes/Database.php`

- `getConnection()` crea una conexión **PDO** al motor MySQL usando DSN (`mysql:host=...;dbname=biblioteca;charset=utf8mb4`).
- Se configuran dos atributos PDO:
  - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: cualquier error de SQL lanza una excepción en vez de fallar silenciosamente.
  - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: todas las consultas devuelven arreglos asociativos por defecto.
- Si la conexión falla, se detiene la ejecución con un mensaje descriptivo (`die(...)`).

## 2. Modelos — `Libro.php`, `Usuario.php`, `Prestamo.php`

Cada clase modelo:

- Inicializa sus atributos privados en el constructor.
- Expone getters/setters para cada propiedad.
- `Prestamo` fija automáticamente `fecha_prestamo` a la fecha actual (`date('Y-m-d')`) y `estado` a `'activo'` al crear una instancia, reflejando el estado inicial de un préstamo recién solicitado.

Estas clases son objetos de transferencia; no acceden directamente a la base de datos — esa responsabilidad recae en `Biblioteca.php`.

## 3. Lógica de negocio — `classes/Biblioteca.php`

### CRUD de Libros

| Método | Descripción |
|---|---|
| `agregarLibro(Libro $libro)` | Inserta un nuevo libro (`titulo`, `autor`, `isbn`, `cantidad`) usando sentencias preparadas. |
| `editarLibro($id, $nuevosDatos)` | Actualiza solo los campos presentes en el arreglo `$nuevosDatos` (whitelist: `titulo`, `autor`, `isbn`, `cantidad`), evitando updates parciales inválidos. |
| `eliminarLibro($id)` | Elimina el libro por `id`. |
| `obtenerLibros()` | Devuelve todos los libros ordenados alfabéticamente por título. |
| `buscarLibro($id)` | Devuelve un único libro o `null` si no existe. |

### CRUD de Usuarios

| Método | Descripción |
|---|---|
| `agregarUsuario(Usuario $usuario)` | Inserta un nuevo usuario (`nombre`, `email`, `telefono`). |
| `editarUsuario($id, $nuevosDatos)` | Igual que `editarLibro`, con whitelist de campos (`nombre`, `email`, `telefono`). |
| `eliminarUsuario($id)` | Elimina el usuario por `id`. |
| `obtenerUsuarios()` | Devuelve todos los usuarios ordenados alfabéticamente. |
| `buscarUsuario($id)` | Devuelve un único usuario o `null`. |

### Gestión de Préstamos

**`prestarLibro($libro_id, $usuario_id)`**

1. Verifica que el libro exista y tenga `cantidad > 0`. Si no, retorna `['ok' => false, 'error' => '...']` sin tocar la base de datos.
2. Abre una **transacción** (`beginTransaction`):
   - Inserta el registro en `prestamos` con `estado = 'activo'` y `fecha_prestamo` = hoy.
   - Decrementa `cantidad` en `libros` con la condición `cantidad > 0` (protección adicional contra condiciones de carrera).
   - Si la actualización afecta 0 filas (stock agotado justo antes), revierte (`rollBack`) y retorna error.
   - Si todo es correcto, confirma (`commit`) y retorna `['ok' => true, 'prestamo_id' => ...]`.
3. Cualquier excepción de PDO revierte la transacción y retorna el error.

**`devolverLibro($prestamo_id)`**

1. Busca el préstamo. Si no existe, retorna error.
2. Si ya tiene `estado = 'devuelto'`, retorna error (evita devoluciones duplicadas).
3. En una transacción:
   - Actualiza `fecha_devolucion` (hoy) y `estado = 'devuelto'` en `prestamos`.
   - Incrementa `cantidad` en `libros` para el libro devuelto.
   - `commit` si todo sale bien, `rollBack` si hay una excepción.

**`obtenerPrestamosActivos()` / `obtenerTodosPrestamos()`**

- Ambos hacen `JOIN` con `libros` y `usuarios` para devolver título del libro y nombre del usuario junto con los datos del préstamo, evitando que la vista tenga que hacer consultas adicionales.
- `obtenerPrestamosActivos()` filtra solo `estado = 'activo'`; `obtenerTodosPrestamos()` devuelve el historial completo (usado en la vista para mostrar también los ya devueltos).

## 4. Interfaz — `index.php`

- Enrutamiento simple por `$_GET['action']`: `libros` (default), `editar_libro`, `eliminar_libro`, `usuarios`, `editar_usuario`, `eliminar_usuario`, `prestamos`, `devolver_libro`.
- Las operaciones de **escritura** (crear/editar) se procesan por `POST`; las de **navegación/borrado/devolución** por enlaces `GET` con confirmación JavaScript (`confirm(...)`) antes de ejecutarse.
- Tras cada operación se hace un `header('Location: ...')` (patrón **Post-Redirect-Get**) para evitar reenvíos de formulario al recargar la página, y se pasa un mensaje de éxito/error por query string.
- Todos los valores mostrados pasan por una función `h()` que aplica `htmlspecialchars`, previniendo XSS al imprimir datos de la base de datos.
- La sección de **Préstamos** deshabilita en el `<select>` los libros con `cantidad <= 0`, evitando que el usuario intente prestar un libro sin stock desde la propia interfaz (la validación real y autoritativa sigue estando en `Biblioteca::prestarLibro()`).

## 5. Seguridad y buenas prácticas aplicadas

- **Sentencias preparadas** en todas las consultas con parámetros de usuario (previene inyección SQL).
- **Transacciones** en las dos operaciones que modifican más de una tabla (préstamo y devolución), garantizando atomicidad.
- **Escapado de salida** (`htmlspecialchars`) en toda la interfaz.
- **Separación de responsabilidades**: `index.php` no contiene SQL ni lógica de negocio; solo llama a métodos de `Biblioteca` y renderiza el resultado.