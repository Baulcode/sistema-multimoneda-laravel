<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function index(): View
    {
        return view('catalogo.index', [
            'productos' => Product::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Product $producto): View
    {
        abort_unless($producto->active, 404);

        return view('catalogo.show', compact('producto'));
    }
}
