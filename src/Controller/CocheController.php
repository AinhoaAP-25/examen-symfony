<?php

namespace App\Controller;

use App\Entity\Coche; 
use App\Repository\CocheRepository;
use App\Repository\MarcaRepository; 
use Doctrine\ORM\EntityManagerInterface; 
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/coches', name: 'api_coches_')]
class CocheController extends AbstractController
{
    /**
     * Listar todos los coches
     */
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
                'marca' => $coche->getMarca() ? $coche->getMarca()->getMarca() : 'Sin Marca',
            ];
        }

        return new JsonResponse($data);
    }

    /**
     * Crear un coche (con validación)
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(
        Request $request, 
        EntityManagerInterface $em, 
        CocheRepository $cocheRepo, 
        MarcaRepository $marcaRepo
    ): JsonResponse {
        $parameters = json_decode($request->getContent(), true);
        $matricula = $parameters['matricula'] ?? '';

        // Validación de formato
        if (!$this->validarMatricula($matricula)) {
            return new JsonResponse(['error' => 'Formato de matrícula incorrecto'], 400);
        }

        // COMPROBACIÓN DE MATRÍCULA NO REPETIDA 
        // Buscamos si ya existe un coche con esa misma matrícula
        $existente = $cocheRepo->findOneBy(['matricula' => $matricula]);
        
        if ($existente) {
            return new JsonResponse([
                'error' => 'Error: La matrícula ' . $matricula . ' ya existe en el sistema'
            ], 400);
        }

        // Verificación de marca
        $marca = $marcaRepo->find($parameters['marca_id']);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        $coche = new Coche();
        $coche->setModelo($parameters['modelo']);
        $coche->setMatricula($matricula);
        $coche->setKilometros($parameters['kilometros']);
        $coche->setPrecio($parameters['precio']);
        $coche->setMarca($marca);

        $em->persist($coche);
        $em->flush();

        return new JsonResponse(['status' => 'Coche creado con éxito'], 201);
    }

    /**
     * Obtener el coche con mayor kilometraje
     */
    #[Route('/stats/most-kilometers', name: 'most_kilometers', methods: ['GET'])]
    public function mostKilometers(CocheRepository $cocheRepo): JsonResponse
    {
        // Buscamos un solo coche ordenando por km de mayor a menor
        $coche = $cocheRepo->findOneBy([], ['kilometros' => 'DESC']);

        if (!$coche) {
            return new JsonResponse(['error' => 'No hay coches registrados'], 404);
        }

        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'matricula' => $coche->getMatricula(),
            'kilometros' => $coche->getKilometros(),
            'marca' => $coche->getMarca() ? $coche->getMarca()->getMarca() : null,
        ]);
    }


    /**
     * Obtener un coche por id
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Coche $coche): JsonResponse
    {       
        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'matricula' => $coche->getMatricula(),
            'kilometros' => $coche->getKilometros(),
            'precio' => $coche->getPrecio(),
            'fechaMatricula' => $coche->getFechaMatricula() ? $coche->getFechaMatricula()->format('Y-m-d') : 'Sin fecha',
            'marca' => $coche->getMarca() ? $coche->getMarca()->getMarca() : null,
        ]);
    }

    /**
     * Actualizar un coche (con validación de matrícula)
     */
    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(
        int $id, 
        Request $request, 
        CocheRepository $cocheRepo, 
        EntityManagerInterface $em
    ): JsonResponse {
        $coche = $cocheRepo->find($id);

        if (!$coche) {
            return new JsonResponse(['error' => 'Coche no encontrado'], 404);
        }

        $parameters = json_decode($request->getContent(), true);

        // COMPROBACIÓN DE MATRÍCULA 
        if (isset($parameters['matricula'])) {
            $nuevaMatricula = $parameters['matricula'];

            // Validar formato
            if (!$this->validarMatricula($nuevaMatricula)) {
                return new JsonResponse(['error' => 'Formato de matrícula incorrecto'], 400);
            }

            // Buscar si otro coche tiene la matrícula
            $cocheExistente = $cocheRepo->findOneBy(['matricula' => $nuevaMatricula]);
            
            // Si existe un coche con esa matrícula y su id es distinto al que editamos
            if ($cocheExistente && $cocheExistente->getId() !== $id) {
                return new JsonResponse([
                    'error' => 'Error: La matrícula ' . $nuevaMatricula . ' ya está asignada a otro vehículo'
                ], 400);
            }

            $coche->setMatricula($nuevaMatricula);
        }

        if (isset($parameters['modelo'])) $coche->setModelo($parameters['modelo']);
        if (isset($parameters['kilometros'])) $coche->setKilometros($parameters['kilometros']);
        if (isset($parameters['precio'])) $coche->setPrecio($parameters['precio']);

        $em->flush();

        return new JsonResponse(['status' => 'Coche actualizado correctamente']);
    }

    /**
     * Eliminar un coche 
     */
    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Coche $coche, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($coche);
        $em->flush();

        return new JsonResponse(['status' => 'Coche eliminado correctamente']);
    }

    /**
     * Calcula el precio del coche en USD
     */
    #[Route('/{id}/precio-usd', name: 'precio_usd', methods: ['GET'])]
    public function precioUsd(Coche $coche): JsonResponse
    {
        // 1€ = 1.08$
        $tipoCambio = 1.08;
        $precioOriginal = $coche->getPrecio();
        $precioUsd = $precioOriginal * $tipoCambio;

        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'precio_eur' => $precioOriginal,
            'precio_usd' => round($precioUsd, 2), 
            'tipo_cambio' => $tipoCambio
        ]);
    }

    private function validarMatricula(string $matricula): bool
    {
        $regex = '/^[0-9]{4}[BCDFGHJKLNPQRSTVWXYZ]{3}$/i';
        
        if (!preg_match($regex, $matricula)) {
            return false;
        }

        $m = strtoupper($matricula);
        
        if (str_contains($m, 'CH') || str_contains($m, 'LL')) {
            return false;
        }

        return true;
    }
}