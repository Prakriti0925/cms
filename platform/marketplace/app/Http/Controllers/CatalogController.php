<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class CatalogController extends Controller
{
    public function index(): View
    {
        $products = Schema::hasTable('products')
            ? Product::query()
                ->with(['category', 'versions'])
                ->where('status', 'published')
                ->latest()
                ->get()
            : collect();

        return view('catalog.index', ['products' => $products]);
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->with(['category', 'versions.assets'])
            ->where('status', 'published')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('catalog.show', ['product' => $product]);
    }
}
