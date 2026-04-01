<?php

declare(strict_types=1);

namespace App\Reservation\Http\Controller\Api;

use App\Reservation\Mapper\ResourceMapper;
use App\Reservation\Service\ResourceServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class ResourceController extends Controller
{
    public function __construct(
        private readonly ResourceServiceInterface $resourceService,
        private readonly ResourceMapper $resourceMapper,
    ) {
    }

    public function index(): JsonResponse
    {
        return $this->resourceMapper->resourceList($this->resourceService->listResourcesOrdered());
    }
}
