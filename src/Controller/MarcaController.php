<?php

namespace App\Controller;

use App\Entity\Marca;
use App\Repository\MarcaRepository;
use App\Dto\MarcaInputDto;
use App\Dto\MarcaOutputDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/marcas', name: 'api_marcas_')]
class MarcaController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(MarcaRepository $marcaRepo): JsonResponse
    {
        $marcas = $marcaRepo->findAll();
        $data = array_map(fn($m) => MarcaOutputDto::fromEntity($m)->toArray(), $marcas);
        return new JsonResponse($data);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $dto = MarcaInputDto::fromArray(json_decode($request->getContent(), true));
        
        if (!$dto->nombre || empty(trim($dto->nombre))) {
            return new JsonResponse(['error' => 'El nombre es obligatorio'], 400);
        }

        $marca = new Marca();
        $marca->setMarca($dto->nombre);
        
        $em->persist($marca);
        $em->flush();
        
        return new JsonResponse(['status' => 'Marca creada con éxito'], 201);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id, MarcaRepository $marcaRepo): JsonResponse
    {
        $marca = $marcaRepo->find($id);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }
        return new JsonResponse(MarcaOutputDto::fromEntity($marca)->toArray());
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(int $id, Request $request, MarcaRepository $marcaRepo, EntityManagerInterface $em): JsonResponse
    {
        $marca = $marcaRepo->find($id);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        $dto = MarcaInputDto::fromArray(json_decode($request->getContent(), true));
        if ($dto->nombre) {
            $marca->setMarca($dto->nombre);
            $em->flush();
            return new JsonResponse(['status' => 'Marca actualizada con éxito']);
        }
        
        return new JsonResponse(['error' => 'El nombre es obligatorio'], 400);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id, MarcaRepository $marcaRepo, EntityManagerInterface $em): JsonResponse
    {
        $marca = $marcaRepo->find($id);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        try {
            $em->remove($marca);
            $em->flush();
            return new JsonResponse(['status' => 'Marca eliminada correctamente']);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'No se puede eliminar: tiene coches asociados'], 400);
        }
    }

    #[Route('/{id}/coches', name: 'marca_coches', methods: ['GET'])]
    public function getCochesPorMarca(int $id, MarcaRepository $marcaRepo): JsonResponse
    {
        $marca = $marcaRepo->find($id);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        $data = [];
        foreach ($marca->getCoches() as $coche) {
            $data[] = [
                'id' => $coche->getId(),
                'modelo' => $coche->getModelo(),
                'matricula' => $coche->getMatricula()
            ];
        }
        return new JsonResponse($data);
    }
}