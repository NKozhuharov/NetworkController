<?php

namespace Nevestul4o\NetworkController\Tests\Fixtures;

use Illuminate\Http\Request;
use Nevestul4o\NetworkController\NetworkController;

class ProductController extends NetworkController
{
    protected string $modelClass = Product::class;

    protected function validateInput(Request $request, ?int $id = null): void
    {
        $request->validate(['name' => 'required|string']);
    }
}
