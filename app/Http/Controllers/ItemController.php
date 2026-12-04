<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Category;
use App\Models\Tag;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;

class ItemController extends Controller
{

    public function home()
    {
        $recentLost = Item::with(['user', 'categoryModel', 'tags'])->withCount('claims')->where('type', 'lost')->where('status', 'open')->latest()->take(4)->get();
        $recentFound = Item::with(['user', 'categoryModel', 'tags'])->withCount('claims')->where('type', 'found')->where('status', 'open')->latest()->take(4)->get();
        $stats = [
            'lost' => Item::where('type', 'lost')->where('status', 'open')->count(),
            'found' => Item::where('type', 'found')->where('status', 'open')->count(),
            'resolved' => Item::where('status', 'resolved')->count(),
        ];
        return view('home', compact('recentLost', 'recentFound', 'stats'));
    }


    public function lost(Request $request)
    {
        $query = Item::with(['user', 'categoryModel', 'tags'])->withCount('claims')->where('type', 'lost')->latest();
        $query->where('status', $request->filled('status') ? $request->status : 'open');

        if ($request->filled('search')) {
            $query->where(fn($q) => $q->where('title', 'like', "%{$request->search}%")->orWhere('location', 'like', "%{$request->search}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->paginate(9);
        $categories = Category::all();
        return view('items.lost', compact('items', 'categories'));
    }


    public function found(Request $request)
    {

        $query = Item::with(['user', 'categoryModel', 'tags', 'claims'])->withCount('claims')->where('type', 'found')->latest();
        $query->where('status', $request->filled('status') ? $request->status : 'open');

        if ($request->filled('search')) {
            $query->where(fn($q) => $q->where('title', 'like', "%{$request->search}%")->orWhere('location', 'like', "%{$request->search}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->paginate(9);
        $categories = Category::all();
        return view('items.found', compact('items', 'categories'));
    }


    public function create()
    {
        $categories = Category::all();
        $tags = Tag::all();
        return view('items.create', compact('categories', 'tags'));
    }

    // Store Item Report
    public function store(StoreItemRequest $request)
    {

        $validated = $request->validated();
        $cat = Category::find($validated['category_id']);

        $imagePath = $request->hasFile('image') ? $request->file('image')->store('items', 'public') : null;

        $item = Item::create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'category' => $cat?->name,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'location' => $validated['location'],
            'date_reported' => $validated['date_reported'],
            'description' => $validated['description'],
            'image_path' => $imagePath,
        ]);

        if (!empty($validated['tags'])) {
            foreach ($validated['tags'] as $index => $tagId) {
                $item->tags()->attach($tagId, [
                    'tag_note' => $validated['tag_note'] ?? null,
                ]);
            }
        }

        return redirect()->route('items.show', $item)->with('success', 'Item report submitted!');
    }

    public function show(Item $item) {
        $item->load(['user', 'categoryModel', 'tags', 'claims.user']);
        $allTags = Tag::all();
        return view('items.show', compact('item', 'allTags'));
    }

    public function edit(Request $request, Item $item) {
        abort_unless($item->user_id === $request->user()->id || $request->user()->is_admin, 403);
        $categories = Category::all();
        $tags = Tag::all();
        return view('items.edit', compact('item', 'categories', 'tags'));
    }

    public function update(UpdateItemRequest $request, Item $item) {
        $validated = $request->validated();
        $cat = Category::find($validated['category_id']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('items', 'public');
        }
        $validated['category'] = $cat?->name;

        $item->update($validated);

        $syncData = [];
        foreach ($validated['tags'] ?? [] as $index => $tagId) {
            $syncData[$tagId] = [
                'tag_note' => $validated['tag_note'] ?? null,
            ];
        }
        $item->tags()->sync($syncData);

        return redirect()->route('items.my')->with('success', 'Item updated successfully!');
    }

    public function updateTag(Request $request, Item $item)
    {
        abort_unless($item->user_id === $request->user()->id || $request->user()->is_admin, 403);

        $validated = $request->validate([
            'tags' => ['required', 'array'],
            'tags.*.tag_note' => ['required', 'string', 'max:100'],
        ]);

        foreach ($validated['tags'] as $tagId => $data) {
            $item->tags()->updateExistingPivot($tagId, [
                'tag_note' => $data['tag_note'] ?? null,
            ]);
        }

        return redirect()->route('items.my')->with('success', 'Tag notes updated!');
    }


    public function destroy(Request $request, Item $item) {
        abort_unless($item->user_id === $request->user()->id || $request->user()->is_admin, 403);
        $item->delete();
        return redirect()->route('home')->with('success', 'Item deleted!');
    }

    public function updateStatus(Request $request, Item $item) {
        $isAdmin = $request->user()?->is_admin;
        $isOwnerOfLostItem = ($item->type === 'lost' && $item->user_id === $request->user()->id);
        abort_unless($isAdmin || $isOwnerOfLostItem, 403);

        $validated = $request->validate(['status' => 'required|in:open,claimed,resolved']);
        $item->update(['status' => $validated['status']]);

        if (in_array($validated['status'], ['resolved', 'claimed'])) {
            $item->claims()->where('status', 'pending')->update(['status' => 'approved']);
        } elseif ($validated['status'] === 'open') {
            $item->claims()->where('status', 'approved')->update(['status' => 'pending']);
        }

        return back()->with('success', 'Item status updated!');
    }
    public function myItems(Request $request)
    {
        $items = Item::with(['categoryModel', 'tags'])
            ->withCount('claims')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(9);

        return view('items.my-items', compact('items'));
    }
}

