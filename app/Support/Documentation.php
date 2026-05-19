<?php

namespace App\Support;

class Documentation
{
    public static function warframeEndpoints(): array
    {
        return [
            'version' => 'v1',

            'endpoints' => [

                '/warframe/drops' => [

                    'body' => [
                        'type' => [
                            'type' => 'enum',
                            'value' => ['item', 'source'],
                        ],
                        'name' => [
                            'type' => 'string',
                            'value' => 'search query'
                        ]
                    ],

                    'codes' => [
                        200 => 'success',
                        422 => 'invalid body'
                    ]

                ],

                '/warframe/drops/{itemName}' => [

                    'body' => [],

                    'codes' => [
                        200 => 'success',
                    ]

                ]

            ]
        ];
    }
}
