<?php
declare(strict_types=1);

namespace hiapi\jsonApi;

use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;
use WoohooLabs\Yin\JsonApi\Schema\Resource\AbstractResource;

final class EmptyResource extends AbstractResource
{
    public function getType($object): string
    {
        return 'empty';
    }

    public function getId($object): string
    {
        return '';
    }

    public function getMeta($object): array
    {
        return [];
    }

    public function getLinks($object): ?ResourceLinks
    {
        return null;
    }

    public function getAttributes($object): array
    {
        return [];
    }

    public function getDefaultIncludedRelationships($object): array
    {
        return [];
    }

    public function getRelationships($object): array
    {
        return [];
    }
}
