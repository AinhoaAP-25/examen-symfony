<?php

namespace App\Entity;

use App\Repository\CocheRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CocheRepository::class)]
class Coche
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $modelo = null;

    #[ORM\Column]
    private ?int $kilometros = null;

    #[ORM\Column(length: 20)]
    private ?string $matricula = null;


    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 0)]
    private ?int $precio = null;

    #[ORM\ManyToOne(inversedBy: 'coches')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Marca $marca = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $fechaMatricula = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModelo(): ?string
    {
        return $this->modelo;
    }

    public function setModelo(string $modelo): self
    {
        $this->modelo = $modelo;
        return $this;
    }

    public function getKilometros(): ?int
    {
        return $this->kilometros;
    }

    public function setKilometros(int $kilometros): self
    {
        $this->kilometros = $kilometros;
        return $this;
    }

    public function getMatricula(): ?string
    {
        return $this->matricula;
    }

    public function setMatricula(string $matricula): self
    {
        $this->matricula = $matricula;
        return $this;
    }



    public function getPrecio(): ?string
    {
        return $this->precio;
    }

    public function setPrecio(string $precio): self
    {
        $this->precio = $precio;
        return $this;
    }


    public function getMarca(): ?Marca
    {
        return $this->marca;
    }

    public function setMarca(?Marca $marca): self
    {
        $this->marca = $marca;
        return $this;
    }

    public function getFechaMatricula(): ?\DateTime
    {
        return $this->fechaMatricula;
    }

    public function setFechaMatricula(\DateTime $fecha): static
    {
        $this->fechaMatricula = $fecha;

        return $this;
    }
}
