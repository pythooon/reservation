<?php

declare(strict_types=1);

namespace App\Reservation\Service;

use App\Reservation\Entity\Resource;
use App\Reservation\Mapper\ResourceMapper;
use App\Reservation\Repository\ResourceRepositoryInterface;

final readonly class ResourceService implements ResourceServiceInterface
{
    public function __construct(
        private ResourceRepositoryInterface $resourceRepository,
        private ResourceMapper $resourceMapper,
    ) {
    }

    public function listResourcesOrdered(): array
    {
        $rows = [];
        foreach ($this->resourceRepository->allOrderedByName() as $resource) {
            if (! $resource instanceof Resource) {
                throw new \LogicException('Expected Resource entity.');
            }
            $rows[] = $this->resourceMapper->toListItem($resource);
        }

        return $rows;
    }
}
