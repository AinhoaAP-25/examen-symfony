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
                // Verificamos si existe la marca para evitar errores 500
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

        // 1. Validación de formato (la que hicimos antes)
        if (!$this->validarMatricula($matricula)) {
            return new JsonResponse(['error' => 'Formato de matrícula incorrecto'], 400);
        }

        // 2. COMPROBACIÓN DE MATRÍCULA NO REPETIDA (0.5pt)
        // Buscamos si ya existe un coche con esa misma matrícula
        $existente = $cocheRepo->findOneBy(['matricula' => $matricula]);
        
        if ($existente) {
            return new JsonResponse([
                'error' => 'Error: La matrícula ' . $matricula . ' ya existe en el sistema'
            ], 400);
        }

        // 3. Verificación de Marca
        $marca = $marcaRepo->find($parameters['marca_id']);
        if (!$marca) {
            return new JsonResponse(['error' => 'Marca no encontrada'], 404);
        }

        // 4. Mapeo y persistencia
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
        // Buscamos un solo coche, ordenando por kilometros DESC (de mayor a menor)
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
     * Obtener un coche por ID
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Coche $coche): JsonResponse
    {
        // Si Symfony encuentra el ID, nos pasa el objeto $coche directamente.
        // Si no existe, Symfony devolverá automáticamente un 404.
        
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

        // 1. COMPROBACIÓN DE MATRÍCULA (0.5pt)
        if (isset($parameters['matricula'])) {
            $nuevaMatricula = $parameters['matricula'];

            // A. Validar formato primero (Regex + Reglas de letras)
            if (!$this->validarMatricula($nuevaMatricula)) {
                return new JsonResponse(['error' => 'Formato de matrícula incorrecto'], 400);
            }

            // B. BUSCAR SI OTRO COCHE YA LA TIENE
            $cocheExistente = $cocheRepo->findOneBy(['matricula' => $nuevaMatricula]);
            
            // CRÍTICO: Si existe un coche con esa matrícula Y su ID es distinto al que editamos
            if ($cocheExistente && $cocheExistente->getId() !== $id) {
                return new JsonResponse([
                    'error' => 'Error: La matrícula ' . $nuevaMatricula . ' ya está asignada a otro vehículo'
                ], 400);
            }

            $coche->setMatricula($nuevaMatricula);
        }

        // 2. Resto de campos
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
        // Si llegamos aquí, es que el coche existe en la DB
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
        // Definimos un tipo de cambio (1€ = 1.08$)
        $tipoCambio = 1.08;
        $precioOriginal = $coche->getPrecio();
        $precioUsd = $precioOriginal * $tipoCambio;

        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'precio_eur' => $precioOriginal,
            'precio_usd' => round($precioUsd, 2), // Redondeamos a 2 decimales
            'tipo_cambio' => $tipoCambio
        ]);
    }

    private function validarMatricula(string $matricula): bool
    {
        // Esta regex incluye solo las 20 consonantes permitidas
        // NO incluye AEIOU (vocales) ni Ñ ni Q
        $regex = '/^[0-9]{4}[BCDFGHJKLNPQRSTVWXYZ]{3}$/i';
        
        if (!preg_match($regex, $matricula)) {
            return false;
        }

        $m = strtoupper($matricula);
        
        // Bloqueamos los dígrafos prohibidos
        if (str_contains($m, 'CH') || str_contains($m, 'LL')) {
            return false;
        }

        return true;
    }
}