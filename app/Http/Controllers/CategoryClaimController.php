<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;

class CategoryClaimController extends Controller
{
    /**
     * Show one category and the claims reached through its items.
     *
     * The claims come from the has-many-through relationship, so the page runs
     * the same number of queries whether the category holds 10 items or 100.
     */
    public function show(Category $category): View
    {
        $claims = $category->claims()
            ->with('item:id,title,category_id')
            ->latest('claims.created_at')
            ->paginate(15);

        $category->loadCount('items');

        return view('categories.claims', [
            'category' => $category,
            'claims' => $claims,
        ]);
    }
}
