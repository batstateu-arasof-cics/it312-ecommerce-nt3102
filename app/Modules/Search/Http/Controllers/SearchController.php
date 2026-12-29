<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchServiceInterface $search)
    {
        $query = trim((string) $request->query('q', ''));

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $filters = [
            'category_id' => $validated['category_id'] ?? null,
        ];

        $products = $search->search($query, $filters);
        $categories = Category::orderBy('name')->get();

        return view('search::index', compact('products', 'query', 'categories'));
    }
}