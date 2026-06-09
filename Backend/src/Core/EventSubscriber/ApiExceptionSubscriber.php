<?php

declare(strict_types=1);

namespace App\Core\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ensures API routes consistently return JSON error payloads instead of HTML.
 *
 * This subscriber activates for requests under the "/api" path.
 */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ?LoggerInterface $logger = null)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        // Only handle API routes
        $path = $request->getPathInfo();
        if (!is_string($path) || !str_starts_with($path, '/api')) {
            return;
        }

        $e = $event->getThrowable();

        if ($this->logger !== null) {
            $this->logger->error('API exception', [
                'message' => $e->getMessage(),
                'class' => $e::class,
            ]);
        }

        $status = Response::HTTP_INTERNAL_SERVER_ERROR;
        $headers = [];
        $message = 'Internal Server Error';

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $headers = $e->getHeaders();
            // Prefer exception message for 4xx classes; hide for 5xx to avoid leaking details
            if ($status >= 400 && $status < 500) {
                $message = $e->getMessage() !== '' ? $e->getMessage() : Response::$statusTexts[$status] ?? 'Client Error';
            }
        }

        $response = new JsonResponse([
            'message' => $message,
        ], $status, $headers);

        $event->setResponse($response);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 0],
        ];
    }
}
