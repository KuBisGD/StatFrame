<?php

namespace App\Support;

use App\Support\Documentation\Endpoint;

/**
 * Class for documentation.
 */
class Documentation
{
    public const string API_VERSION = 'v1';

    private const array WARFRAME_DROP_FORMAT = ['source' => 'string', 'item' => 'string', 'rarity' => 'string', 'chance' => 'float'];

    /**
     * Gets an array for the documentation of the api.
     *
     * @return array
     */
    public static function warframeEndpoints(): array
    {
        $endpoints = [
            Endpoint::make(
                path: '/warframe/drops',
                description: 'Search for drops by item or source.',
                method: 'GET',
                body: [
                    'type' => [
                        'type' => 'enum',
                        'value' => ['item', 'source'],
                    ],
                    'name' => [
                        'type' => 'string',
                        'value' => 'search query'
                    ]
                ],
                codes: [200 => 'Success', 422 => 'Invalid body'],
                response: [
                    'type' => 'array',
                    'items' => self::WARFRAME_DROP_FORMAT
                ]
            ),
            Endpoint::make(
                path: '/warframe/drops/{itemName}',
                description: 'Search for drops by item.',
                method: 'GET',
                body: [],
                codes: [200 => 'Success', 404 => 'Item not found'],
                response: [
                    'type' => 'array',
                    'items' => self::WARFRAME_DROP_FORMAT
                ]
            ),
        ];

        return self::makeEndpointDoc($endpoints);
    }

    /**
     * Makes a formatted array for the api documentation
     *
     * @param array<int, Endpoint> $endpoints
     * @return array
     */
    private static function makeEndpointDoc(array $endpoints): array
    {
        $doc = [
            'version' => self::API_VERSION,
            'description' => 'Api documentation for StatFrame',
            'endpoints' => []
        ];

        foreach ($endpoints as $endpoint) {
            if ($endpoint instanceof Endpoint) {
                $doc['endpoints'][$endpoint->path] = $endpoint->toArray(omit: ['path']);
            }
        }

        return $doc;
    }
}
