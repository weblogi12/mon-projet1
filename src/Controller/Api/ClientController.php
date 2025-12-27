<?php

namespace App\Controller\Api;

use App\Entity\Client;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/clients')]
class ClientController extends AbstractController
{
    #[Route('/', name: 'api_client_index', methods: ['GET'])]
    public function index(ClientRepository $repository): JsonResponse
    {
        $clients = $repository->findAll();

        $data = [];
        foreach ($clients as $client) {
            $data[] = $this->serializeClient($client);
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
    }

    #[Route('/{id}', name: 'api_client_show', methods: ['GET'])]
    public function show(Client $client): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->serializeClient($client)
        ]);
    }

    #[Route('/', name: 'api_client_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ClientRepository $clientRepository,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $client = new Client();

        // Générer une référence si non fournie
        if (empty($data['reference'])) {
            $data['reference'] = $clientRepository->generateReference();
        }

        $client->setReference($data['reference'] ?? '');
        $client->setNom($data['nom'] ?? '');
        $client->setPrenom($data['prenom'] ?? null);
        $client->setEmail($data['email'] ?? null);
        $client->setTelephone($data['telephone'] ?? null);
        $client->setAdresse($data['adresse'] ?? null);
        $client->setCodePostal($data['code_postal'] ?? null);
        $client->setVille($data['ville'] ?? null);
        $client->setPays($data['pays'] ?? 'Cameroun');
        $client->setTypeClient($data['type_client'] ?? 'particulier');
        $client->setSiret($data['siret'] ?? null);
        $client->setTvaIntracom($data['tva_intracom'] ?? null);

        // Validation
        $errors = $validator->validate($client);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }

            return $this->json([
                'success' => false,
                'errors' => $errorMessages
            ], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($client);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Client créé avec succès',
            'data' => $this->serializeClient($client)
        ], Response::HTTP_CREATED);
    }

    private function serializeClient(Client $client): array
    {
        return [
            'id' => $client->getId(),
            'reference' => $client->getReference(),
            'nom' => $client->getNom(),
            'prenom' => $client->getPrenom(),
            'nom_complet' => $client->getNomComplet(),
            'email' => $client->getEmail(),
            'telephone' => $client->getTelephone(),
            'adresse' => $client->getAdresse(),
            'code_postal' => $client->getCodePostal(),
            'ville' => $client->getVille(),
            'pays' => $client->getPays(),
            'type_client' => $client->getTypeClient(),
            'siret' => $client->getSiret(),
            'tva_intracom' => $client->getTvaIntracom(),
            'created_at' => $client->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at' => $client->getUpdatedAt() ? $client->getUpdatedAt()->format('Y-m-d H:i:s') : null
        ];
    }
}
