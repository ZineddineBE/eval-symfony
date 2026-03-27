<?php

namespace App\Controller;

use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\HttpFoundation\Request;
use OpenApi\Attributes as OA;

#[Route('/api/tasks', name: 'api_tasks_')]
final class ApiTaskController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get]
    #[OA\Response(
        response: 200,
        description: 'Returns the tasks',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Task::class, groups: ['task:read']))
        )
    )]
    public function index(EntityManagerInterface $entityManager, SerializerInterface $serializer): JsonResponse
    {
        $tasks = $entityManager->getRepository(Task::class)->findAll();
        $data = $serializer->serialize($tasks, 'json', ['groups' => ['task:read']]);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/status/{status}', name: 'list_filtered', methods: ['GET'])]
    #[OA\Get(summary: 'Récupère les tâches filtrées par statut')]
    #[OA\Parameter(
        name: 'status',
        in: 'path',
        description: 'Le statut des tâches à récupérer',
        required: true,
        schema: new OA\Schema(type: 'string', enum: ['todo', 'in_progress', 'done'])
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the filtered tasks',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Task::class, groups: ['task:read']))
        )
    )]
    public function getTaskByStatus(EntityManagerInterface $entityManager, SerializerInterface $serializer, string $status): JsonResponse
    {
        $validStatuses = ['todo', 'in_progress', 'done'];

        if (!in_array($status, $validStatuses)) {
            return new JsonResponse(
                ['error' => 'Statut invalide. Les valeurs autorisées sont : ' . implode(', ', $validStatuses)],
                Response::HTTP_BAD_REQUEST
            );
        }

        $tasks = $entityManager->getRepository(Task::class)->findBy(['status' => $status]);

        $data = $serializer->serialize($tasks, 'json', ['groups' => ['task:read']]);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('', name: 'add_task', methods: ['POST'])]
    #[OA\Post]
    #[OA\RequestBody(
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(
                    property: 'status',
                    type: 'string',
                    enum: ['todo', 'in_progress', 'done']
                ),
            ]
        )
    )]
    public function addTask(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer): JsonResponse
    {
        $task = $serializer->deserialize($request->getContent(), Task::class, 'json');

        $user = $this->getUser();
        $task->setUser($user);

        $entityManager->persist($task);
        $entityManager->flush();

        $data = $serializer->serialize($task, 'json', ['groups' => ['task:read']]);

        return new JsonResponse($data, Response::HTTP_CREATED, [], true);
    }

    #[Route('/{id}', name: 'edit_task', methods: ['PUT'])]
    #[OA\Put]
    #[OA\RequestBody(
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(
                    property: 'status',
                    type: 'string',
                    enum: ['todo', 'in_progress', 'done']
                ),
            ]
        )
    )]
    public function editTask(Request $request, EntityManagerInterface $entityManager, SerializerInterface $serializer, Task $task): JsonResponse
    {
        $updatedTask = $serializer->deserialize($request->getContent(), Task::class, 'json', ['object_to_populate' => $task]);

        $entityManager->persist($updatedTask);
        $entityManager->flush();

        $data = $serializer->serialize($updatedTask, 'json', ['groups' => ['task:read']]);

        return new JsonResponse($data, Response::HTTP_OK, [], true);

    }

    #[Route('/{id}', name: 'deleteTask', methods: ['DELETE'])]
    public function deleteTask(Request $request, EntityManagerInterface $entityManager, Task $task): JsonResponse
    {
        $entityManager->remove($task);
        $entityManager->flush();

        return new JsonResponse(['message' => 'Task deleted'], Response::HTTP_OK);

    }
}
