<?php

namespace App\Dto;

use App\Entity\Coche;

class CocheOutputDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $modelo,
        public readonly string $matricula,
        public readonly int $kilometros,
        public readonly float $precio,
        public readonly string $nombreMarca
    ) {}

    public static function fromEntity(Coche $coche): self
    {
        return new self(
            $coche->getId(),
            $coche->getModelo(),
            $coche->getMatricula(),
            $coche->getKilometros(),
            (float)$coche->getPrecio(),
            $coche->getMarca() ? $coche->getMarca()->getMarca() : 'Sin Marca'
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'modelo' => $this->modelo,
            'matricula' => $this->matricula,
            'kilometros' => $this->kilometros,
            'precio' => $this->precio,
            'marca' => $this->nombreMarca,
        ];
    }
}