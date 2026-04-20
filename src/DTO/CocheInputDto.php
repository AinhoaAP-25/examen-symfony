<?php

namespace App\Dto;

use App\Validator\Constraints as AssertCustom;
use Symfony\Component\Validator\Constraints as Assert;

class CocheInputDto
{
    public function __construct(
        public readonly ?string $modelo,

        #[AssertCustom\MatriculaValida]
        public readonly ?string $matricula,

        #[Assert\PositiveOrZero]
        public readonly ?int $kilometros,

        #[Assert\Positive]
        public readonly ?float $precio,

        public readonly ?int $marcaId
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            $data['modelo'] ?? null,
            $data['matricula'] ?? null,
            isset($data['kilometros']) ? (int)$data['kilometros'] : null,
            isset($data['precio']) ? (float)$data['precio'] : null,
            isset($data['marca_id']) ? (int)$data['marca_id'] : null
        );
    }
}