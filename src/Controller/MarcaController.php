<?php

namespace App\Controller;

use App\Entity\Marca;
use App\Repository\MarcaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/marcas', name: 'api_marcas_')]
class MarcaController extends AbstractController
{
    // Listar marcas (0.3pt)
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(MarcaRepository $marcaRepo): JsonResponse
    {
        $marcas = $marcaRepo->findAll();
        $data = [];
        foreach ($marcas as $marca) {
            $data[] = [
                'id' => $marca->getId(),
                'nombre' => $marca->getMarca(),
            ];
        }
        return new JsonResponse($data);
    }

    // Crear marca (0.6pt)[cite: 1]
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $parameters = json_decode($request->getContent(), true);
        $marca = new Marca();
        $marca->setMarca($parameters['nombre']);

        $em->persist($marca);
        $em->flush();

        return new JsonResponse(['status' => 'Marca creada'], 201);
    }

    #[Route('/{id}/coches', name: 'marca_coches', methods: ['GET'])]
    public function getCochesPorMarca(Marca $marca): JsonResponse
    {
        $coches = $marca->getCoches();
        $data = [];

        foreach ($coches as $coche) {
            $data[] = [
                'id' => $coche->getId(),
                'modelo' => $coche->getModelo(),
                'matricula' => $coche->getMatricula()
            ];
        }

        return new JsonResponse($data);
    }
}