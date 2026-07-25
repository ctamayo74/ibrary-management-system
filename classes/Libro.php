<?php

class Libro {
    private int $id;
    private string $titulo;
    private string $autor;
    private string $isbn;
    private int $cantidad;

    public function __construct(string $titulo = null, string $autor = null, string $isbn = null, int $cantidad = 1) {
        // TODO: Inicializar atributos
        $this->titulo = $titulo;
        $this->autor = $autor;
        $this->isbn = $isbn;
        $this->cantidad = $cantidad;
    }

    // Getters y Setters
    public function getId() {
        // TODO
        return $this->id;
    }

    public function getTitulo() {
        // TODO
        return $this->titulo;
    }

    public function setTitulo(string $titulo) {
        // TODO
        $this->titulo = $titulo;
    }

    public function getAutor() {
        // TODO
        return $this->autor;   
    }

    public function setAutor(string $autor) {
        // TODO
        $this->autor = $autor;
    }

    public function getIsbn() {
        // TODO
        return $this->isbn;
    }

    public function setIsbn(string $isbn) {
        // TODO
        $this->isbn = $isbn;
    }

    public function getCantidad() {
        // TODO
        return $this->cantidad;
    }

    public function setCantidad(int $cantidad) {
        // TODO
        $this->cantidad = $cantidad;
    }
}
