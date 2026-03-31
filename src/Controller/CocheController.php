<?php

namespace App\Controller;

use App\Repository\CocheRepository;
use App\Repository\MarcaRepository;
use App\Entity\Coche;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse; // <--- AÑADE ESTA LÍNEA
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/coches', name: 'api_coches_')]
class CocheController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(CocheRepository $cocheRepository): JsonResponse
    {
        $coches = $cocheRepository->findAll();
        $data = [];

        foreach ($coches as $coche) {
            $data[] = [
                'id' => $coche->getId(),
                'modelo' => $coche->getModelo(),
                'matricula' => $coche->getMatricula(),
                'kilometros' => $coche->getKilometros(),
                'precio' => $coche->getPrecio(),
                'marca' => $coche->getMarca()->getMarca(), // Obtenemos el nombre de la marca
            ];
        }

        return new JsonResponse($data);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Coche $coche): JsonResponse
    {
        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'matricula' => $coche->getMatricula(),
            'kilometros' => $coche->getKilometros(),
            'precio' => $coche->getPrecio(),
            'marca' => $coche->getMarca()->getMarca()
        ]);
    }

    #[Route('/stats/most-kilometers', name: 'most_kilometers', methods: ['GET'])]
    public function mostKilometers(CocheRepository $cocheRepository): JsonResponse
    {
        // Buscamos el coche con más kilómetros ordenando de forma descendente[cite: 3]
        $coche = $cocheRepository->findOneBy([], ['kilometros' => 'DESC']);

        if (!$coche) {
            return new JsonResponse(['error' => 'No hay coches'], 404);
        }

        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'kilometros' => $coche->getKilometros()
        ]);
    }


    #[Route('/{id}/precio-usd', name: 'precio_usd', methods: ['GET'])]
    public function precioUsd(Coche $coche): JsonResponse
    {
        $tipoCambio = 1.08;
        $precioUsd = $coche->getPrecio() * $tipoCambio;

        return new JsonResponse([
            'id' => $coche->getId(),
            'precio_eur' => $coche->getPrecio(),
            'precio_usd' => round($precioUsd, 2)
        ]);
    }

    private function validarMatricula(string $matricula): bool
    {
        // 1. Regla de la Regex (4 números y 3 consonantes permitidas)
        $regex = '/^[0-9]{4}[BCDFGHJKLNPQRSTVWXYZ]{3}$/i';
        
        if (!preg_match($regex, $matricula)) {
            return false;
        }

        // 2. Regla de dígrafos (No CH ni LL)
        if (strpos(strtoupper($matricula), 'CH') !== false || strpos(strtoupper($matricula), 'LL') !== false) {
            return false;
        }

        return true;
    }
}