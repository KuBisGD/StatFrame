<?php

namespace App\Support\Documentation;

/**
 * Class for documenting an endpoint.
 */
readonly class Endpoint
{
    /**
     * Create a new class instance.
     */
    private function __construct(
        public string $path, 
        public string $description, 
        public string $method, 
        public array $body, 
        public array $codes, 
        public array $response
    ) {}

    /**
     * Makes an endpoint.
     *
     * @param string $path Url to the endpoint.
     * @param string $description A description.
     * @param string $method The request method.
     * @param array $body Format of the request body.
     * @param array $codes Status codes that may be returned.
     * @param array $response The format of a correct response.
     * @return static
     */
    public static function make(string $path, string $description, string $method, array $body, array $codes, array $response): static
    {
        return new static($path, $description, $method, $body, $codes, $response);
    }

    /**
     * Gets the endpoint as an array.
     *
     * @param array $omit Parameters to omit from the array.
     * @return array
     */
    public function toArray(array $omit = []): array
    {
        $array = get_object_vars($this);
        foreach ($omit as $key) {
            unset($array[$key]);
        }
        return $array;
    }
}
