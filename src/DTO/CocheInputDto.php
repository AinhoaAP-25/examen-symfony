<?php

namespace App\Dto;

use App\Validator\Constraints as AssertCustom;
use Symfony\Component\Validator\Constraints as Assert;

class CocheInputDto
{
    public function __construct(
        #[Assert\NotBlank]
        public readonly ?string $modelo,

        #[Assert\NotBlank]
        #[AssertCustom\MatriculaValida] // <--- ¡Aquí está tu nueva validación!
        public readonly ?string $matricula,

        #[Assert\NotNull]
        #[Assert\PositiveOrZero]
        public readonly ?int $kilometros,

        #[Assert\NotNull]
        #[Assert\Positive]
        public readonly ?float $precio,

        #[Assert\NotNull]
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