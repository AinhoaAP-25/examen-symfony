<?php

namespace App\Dto;

class MarcaInputDto
{
    public function __construct(
        public readonly ?string $nombre
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['nombre'] ?? null);
    }
}