<?php

namespace App\Controller;

use App\Entity\Coche;
use App\Repository\CocheRepository;
use App\Repository\MarcaRepository;
use App\Dto\CocheInputDto;
use App\Dto\CocheOutputDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/api/coches', name: 'api_coches_')]
class CocheController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(CocheRepository $cocheRepository): JsonResponse
    {
        $coches = $cocheRepository->findAll();
        $data = array_map(fn($c) => CocheOutputDto::fromEntity($c)->toArray(), $coches);
        return new JsonResponse($data);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(
        Request $request, 
        EntityManagerInterface $em, 
        CocheRepository $cocheRepo, 
        MarcaRepository $marcaRepo,
        ValidatorInterface $validator
    ): JsonResponse {
        $dto = CocheInputDto::fromArray(json_decode($request->getContent(), true));

        // Validación automática mediante Constraint en el DTO
        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $errorMessages], 400);
        }

        if ($cocheRepo->findOneBy(['matricula' => $dto->matricula])) {
            return new JsonResponse(['error' => 'La matrícula ya existe'], 400);
        }

        $marca = $marcaRepo->find($dto->marcaId ?? 0);
        if (!$marca) return new JsonResponse(['error' => 'Marca no encontrada'], 404);

        $coche = new Coche();
        $coche->setModelo($dto->modelo);
        $coche->setMatricula($dto->matricula);
        $coche->setKilometros($dto->kilometros);
        $coche->setPrecio($dto->precio);
        $coche->setMarca($marca);

        $em->persist($coche);
        $em->flush();

        return new JsonResponse(['status' => 'Coche creado con éxito'], 201);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id, CocheRepository $cocheRepository): JsonResponse
    {
        $coche = $cocheRepository->find($id);
        if (!$coche) return new JsonResponse(['error' => 'Coche no encontrado'], 404);

        return new JsonResponse(CocheOutputDto::fromEntity($coche)->toArray());
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(
        int $id, 
        Request $request, 
        CocheRepository $cocheRepo, 
        EntityManagerInterface $em,
        ValidatorInterface $validator // <--- Añadimos el validador aquí también
    ): JsonResponse {
        $coche = $cocheRepo->find($id);
        if (!$coche) return new JsonResponse(['error' => 'Coche no encontrado'], 404);

        $dto = CocheInputDto::fromArray(json_decode($request->getContent(), true));

        // Validamos el DTO (si vienen datos nuevos, se validan según tus reglas)
        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $errorMessages], 400);
        }

        if ($dto->matricula !== null) {
            // Ya no hace falta el "if (!$this->validarMatricula)" porque lo hace el validator arriba
            $existente = $cocheRepo->findOneBy(['matricula' => $dto->matricula]);
            if ($existente && $existente->getId() !== $id) {
                return new JsonResponse(['error' => 'Matrícula en uso por otro coche'], 400);
            }
            $coche->setMatricula($dto->matricula);
        }

        if ($dto->modelo !== null) $coche->setModelo($dto->modelo);
        if ($dto->kilometros !== null) $coche->setKilometros($dto->kilometros);
        if ($dto->precio !== null) $coche->setPrecio($dto->precio);

        $em->flush();
        return new JsonResponse(['status' => 'Coche actualizado correctamente']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id, CocheRepository $cocheRepo, EntityManagerInterface $em): JsonResponse
    {
        $coche = $cocheRepo->find($id);
        if (!$coche) return new JsonResponse(['error' => 'Coche no encontrado'], 404);

        $em->remove($coche);
        $em->flush();
        return new JsonResponse(['status' => 'Coche eliminado correctamente']);
    }

    #[Route('/{id}/precio-usd', name: 'precio_usd', methods: ['GET'])]
    public function precioUsd(int $id, CocheRepository $cocheRepo, HttpClientInterface $httpClient): JsonResponse
    {
        $coche = $cocheRepo->find($id);
        if (!$coche) {
            return new JsonResponse(['error' => 'Coche no encontrado'], 404);
        }

        try {
            // Llamada a una API real de divisas (Frankfurter es gratuita y no necesita API Key)
            $response = $httpClient->request('GET', 'https://api.frankfurter.app/latest?from=EUR&to=USD');
            $data = $response->toArray();
            
            $tipoCambio = $data['rates']['USD']; // Obtenemos el valor real del mercado
        } catch (\Exception $e) {
            // Si la API falla, podemos usar el valor por defecto que tenías como "plan B"
            $tipoCambio = 1.08;
        }

        $precioUsd = $coche->getPrecio() * $tipoCambio;

        return new JsonResponse([
            'id' => $coche->getId(),
            'modelo' => $coche->getModelo(),
            'precio_eur' => $coche->getPrecio(),
            'precio_usd_real' => round($precioUsd, 2),
            'tipo_cambio_actualizado' => $tipoCambio,
            'fuente' => 'Frankfurter API'
        ]);
    }
}