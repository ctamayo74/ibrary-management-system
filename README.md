# Sistema de Gestión de Biblioteca (PHP + MySQL + PDO)

Mini-aplicación de gestión de biblioteca desarrollada en PHP orientado a objetos, con conexión a MySQL mediante PDO. Permite administrar libros, usuarios, y el ciclo completo de préstamos y devoluciones.

> Proyecto desarrollado como tarea académica a partir de la plantilla base de [Kodigo-academic/library-management-system](https://github.com/Kodigo-academic/library-management-system).

## Tabla de contenido

- [Características](#características)
- [Requisitos](#requisitos)
- [Instalación y configuración](#instalación-y-configuración)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Uso](#uso)
- [Documentación de funcionalidades](#documentación-de-funcionalidades)
- [Capturas de pantalla](#capturas-de-pantalla)

## Características

- Gestión CRUD de **libros** (título, autor, ISBN, cantidad de ejemplares).
- Gestión CRUD de **usuarios** (nombre, email, teléfono).
- Registro de **préstamos**, con control automático de disponibilidad (stock).
- Registro de **devoluciones**, con reposición automática del stock.
- Conexión a base de datos mediante **PDO** con manejo de excepciones y transacciones.
- Lógica de negocio encapsulada en clases (patrón de responsabilidad única); `index.php` solo enruta y muestra datos.

## Requisitos

- PHP 7.4 o superior (con extensión `pdo_mysql` habilitada).
- MySQL / MariaDB.
- Servidor local: XAMPP, Laragon, MAMP, o el servidor embebido de PHP (`php -S`).

## Instalación y configuración

### 1. Clonar el repositorio

```bash
git clone https://github.com/<tu-usuario>/library-management-system.git
cd library-management-system
```

### 2. Configurar el entorno local con XAMPP

1. Instala [XAMPP](https://www.apachefriends.org/) si aún no lo tienes.
2. Copia (o clona directamente) la carpeta del proyecto dentro de `htdocs`:
   - Windows: `C:\xampp\htdocs\library-management-system`
   - Linux: `/opt/lampp/htdocs/library-management-system`
   - macOS: `/Applications/XAMPP/htdocs/library-management-system`
3. Abre el **Panel de Control de XAMPP** y arranca los módulos **Apache** y **MySQL**.

### 3. Importar la base de datos

1. Abre `phpMyAdmin` en `http://localhost/phpmyadmin`.
2. Ve a la pestaña **Importar** (o crea la base de datos `biblioteca` manualmente y usa la pestaña **SQL**).
3. Selecciona el archivo `biblioteca.sql` incluido en este repositorio y ejecútalo.
4. Esto creará la base de datos `biblioteca` con las tablas `libros`, `usuarios` y `prestamos`, incluyendo sus llaves foráneas.

Alternativa por línea de comandos:

```bash
mysql -u root -p < biblioteca.sql
```

### 4. Configurar credenciales de conexión

Edita `classes/Database.php` si tu configuración local difiere de los valores por defecto de XAMPP:

```php
private $host = 'localhost';
private $db_name = 'biblioteca';
private $username = 'root';
private $password = '';
```

### 5. Ejecutar el proyecto

Abre en tu navegador:

```
http://localhost/library-management-system/index.php
```

O bien, usando el servidor embebido de PHP (sin necesidad de Apache):

```bash
php -S localhost:8000
```

y visita `http://localhost:8000/index.php`.

## Estructura del proyecto

```
library-management-system/
├── classes/
│   ├── Database.php     # Conexión PDO a MySQL
│   ├── Libro.php        # Modelo: Libro
│   ├── Usuario.php      # Modelo: Usuario
│   ├── Prestamo.php     # Modelo: Prestamo
│   └── Biblioteca.php   # Lógica de negocio / CRUD / Préstamos
├── biblioteca.sql       # Script de creación de la base de datos
├── index.php            # Interfaz web (enrutamiento + vistas)
├── docs/
│   └── FUNCIONALIDADES.md  # Documentación detallada de funcionalidades
├── screenshots/         # Capturas de pantalla del sistema funcionando
└── README.md
```

## Uso

Desde la barra de navegación puedes moverte entre tres secciones:

- **Inicio / Libros**: alta, edición, eliminación y listado de libros.
- **Usuarios**: alta, edición, eliminación y listado de usuarios.
- **Préstamos**: registrar un préstamo (selecciona libro + usuario) y marcar devoluciones sobre los préstamos activos.

## Documentación de funcionalidades

El detalle completo de cada método implementado, sus reglas de negocio y el flujo de datos está en [`docs/FUNCIONALIDADES.md`](docs/FUNCIONALIDADES.md).

## Capturas de pantalla

Ver carpeta [`screenshots/`](screenshots/) para evidencia del sistema en funcionamiento (listados, formularios, y flujo de préstamo/devolución).

### Gestión de libros
![Vista inicial de libros](screenshots/home_libros.png)
![Libro agregado](screenshots/libro_agregado.png)

### Gestión de usuarios
![Usuario agregado](screenshots/usuario_agregado.png)
![Eliminando usuario](screenshots/eliminando_usuario.png)

### Gestión de préstamos y devoluciones
![Préstamo registrado](screenshots/prestamo_registrado.png)
![Procesando devolución](screenshots/procesando_devolucion.png)
![Devolución registrada](screenshots/devolucion_registrada.png)