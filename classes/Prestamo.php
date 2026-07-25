<?php

class Prestamo {
    private int $id;
    private int $libro_id;
    private int $usuario_id;
    private string $fecha_prestamo;
    private string $fecha_devolucion;
    private string $estado;

    public function __construct(int $libro_id, int $usuario_id) {
        // TODO: Inicializar atributos, establecer fecha_prestamo a hoy
        $fecha_actual = new DateTime();

        $this->libro_id = $libro_id;
        $this->usuario_id = $usuario_id;
        $this->fecha_prestamo = $fecha_actual->format('Y-m-d');
        $this->fecha_devolucion = $fecha_actual->modify('+14 days')->format('Y-m-d'); // Fecha de devolución a 14 días
        $this->estado = 'activo'; // Estado inicial del préstamo
    }

    // Getters y Setters
    public function getId() {
        // TODO
        return $this->id;
    }

    public function getLibroId() {
        // TODO
        return $this->libro_id;
    }

    public function getUsuarioId() {
        // TODO
        return $this->usuario_id;
    }

    public function getFechaPrestamo() {
        // TODO
        return $this->fecha_prestamo;   
    }

    public function getFechaDevolucion() {
        // TODO
        return $this->fecha_devolucion;
    }

    public function setFechaDevolucion(string $fecha) {
        // TODO
        $this->fecha_devolucion = $fecha;
    }

    public function getEstado() {
        // TODO
        return $this->estado;
    }

    public function setEstado(string $estado) {
        // TODO
        $this->estado = $estado;
    }
}
