<?php

namespace App\Dto;

use App\Entity\Marca;

class MarcaOutputDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre
    ) {}

    public static function fromEntity(Marca $marca): self
    {
        return new self(
            $marca->getId(),
            $marca->getMarca()
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre
        ];
    }
}