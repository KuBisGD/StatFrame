<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DropApi extends Controller
{
    public function index(): array
    {
        return [
            'message' => 'Specify a drop by adding /{name of drop} to this url'
        ];
    }

    /**
     * Gets the data for a drop query.
     *
     * @param string $name The name of the drop.
     */
    public function getDrops(Request $req, string $name): array
    {
        
        return [
            'Test' => 123,
            'value' => $name,
            'body_value' => $req->value ?? 'none'
        ];
    }
}


// Används inte, se DropApiController.php istället.