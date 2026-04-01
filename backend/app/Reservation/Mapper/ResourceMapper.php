<?php

declare(strict_types=1);

namespace App\Reservation\Mapper;

use App\Reservation\Dto\ResourceListItemData;
use App\Reservation\Entity\Resource;
use App\Reservation\Http\Response\ResourceListResponse;
use Illuminate\Http\JsonResponse;

final readonly class ResourceMapper
{
    public function toListItem(Resource $resource): ResourceListItemData
    {
        $id = $resource->getId();
        if ($id === null) {
            throw new \LogicException('Persisted resource expected for API list mapping.');
        }

        return new ResourceListItemData(
            id: $id,
            name: $resource->getName(),
        );
    }

    public function resourceList(array $items): JsonResponse
    {
        $out = [];
        foreach ($items as $row) {
            if (! $row instanceof ResourceListItemData) {
                throw new \InvalidArgumentException('Expected ResourceListItemData in list.');
            }
            $out[] = $this->listItemToArray($row);
        }

        return ResourceListResponse::json($out);
    }

    private function listItemToArray(ResourceListItemData $row): array
    {
        return [
            'id' => $row->getId()->toRfc4122(),
            'name' => $row->getName(),
        ];
    }
}
