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
    /**
     * Listar todas las marcas
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(MarcaRepository $marcaRepo): JsonResponse
    {
        $marcas = $marcaRepo->findAll();
        $data = [];

        foreach ($marcas as $marca) {
            $data[] = [
                'id' => $marca->getId(),
                'nombre' => $marca->getMarca(), // Ajusta 'getMarca' al nombre de tu propiedad
            ];
        }

        return new JsonResponse($data);
    }

    /**
     * Crear una nueva marca
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        // Decodificamos el JSON que llega en el cuerpo de la petición
        $parameters = json_decode($request->getContent(), true);

        // Validación básica: que el nombre no esté vacío
        if (!isset($parameters['nombre']) || empty(trim($parameters['nombre']))) {
            return new JsonResponse(['error' => 'El nombre de la marca es obligatorio'], 400);
        }

        $marca = new Marca();
        // Ajusta 'setMarca' al nombre exacto del método setter en tu entidad Marca
        $marca->setMarca($parameters['nombre']);

        $em->persist($marca);
        $em->flush();

        return new JsonResponse([
            'status' => 'Marca creada con éxito',
            'id' => $marca->getId()
        ], 201);
    }

    /**
     * Obtener una marca por su ID 
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Marca $marca): JsonResponse
    {
        // Si el ID existe, Symfony nos entrega el objeto $marca directamente
        return new JsonResponse([
            'id' => $marca->getId(),
            'nombre' => $marca->getMarca(),
        ]);
    }

    /**
     * Actualizar una marca existente
     */
    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(
        int $id, 
        Request $request, 
        MarcaRepository $marcaRepo, 
        EntityManagerInterface $em
    ): JsonResponse {
        $marca = $marcaRepo->find($id);

        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        $parameters = json_decode($request->getContent(), true);

        if (isset($parameters['nombre']) && !empty(trim($parameters['nombre']))) {
            $marca->setMarca($parameters['nombre']);
            $em->flush(); // Guardamos los cambios

            return new JsonResponse(['status' => 'Marca actualizada con éxito']);
        }

        return new JsonResponse(['error' => 'El nombre es obligatorio para actualizar'], 400);
    }

    /**
     * Eliminar una marca por su ID
     */
    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Marca $marca, EntityManagerInterface $em): JsonResponse
    {
        try {
            $em->remove($marca);
            $em->flush();

            return new JsonResponse(['status' => 'Marca eliminada correctamente']);
        } catch (\Exception $e) {
            // Este error saltará si la marca tiene coches asociados
            return new JsonResponse([
                'error' => 'No se puede eliminar la marca porque tiene coches asociados. Borra primero sus coches.'
            ], 400);
        }
    }

    /**
     * Obtener todos los coches de una marca específica 
     */
    #[Route('/{id}/coches', name: 'marca_coches', methods: ['GET'])]
    public function getCochesPorMarca(Marca $marca): JsonResponse
    {
        // Doctrine recupera automáticamente la colección de coches asociada a esta marca
        $coches = $marca->getCoches();
        $data = [];

        foreach ($coches as $coche) {
            $data[] = [
                'id' => $coche->getId(),
                'modelo' => $coche->getModelo(),
                'matricula' => $coche->getMatricula(),
                'kilometros' => $coche->getKilometros(),
                'precio' => $coche->getPrecio()
            ];
        }

        // Si la marca no tiene coches, devolverá un array vacío []
        return new JsonResponse($data);
    }
}