<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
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
        $request->validate([
            'status' => 'nullable|in:open,resolved',
            'category_id' => 'nullable|exists:categories,id',
            'search' => 'nullable|string|max:255',
        ]);

        $query = Item::with(['user', 'categoryModel', 'tags'])->withCount('claims')->where('type', 'lost')->latest();
        $query->where('status', $request->filled('status') ? $request->status : 'open');

        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$request->search}%")
                ->orWhere('location', 'like', "%{$request->search}%")
                ->orWhere('description', 'like', "%{$request->search}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->paginate(9);
        $categories = Category::orderBy('name')->get();
        return view('items.lost', compact('items', 'categories'));
    }


    public function found(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:open,claimed,resolved',
            'category_id' => 'nullable|exists:categories,id',
            'search' => 'nullable|string|max:255',
        ]);


        $query = Item::with(['user', 'categoryModel', 'tags', 'claims'])->withCount('claims')->where('type', 'found')->latest();
        $query->where('status', $request->filled('status') ? $request->status : 'open');

        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$request->search}%")
                ->orWhere('location', 'like', "%{$request->search}%")
                ->orWhere('description', 'like', "%{$request->search}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->paginate(9);
        $categories = Category::orderBy('name')->get();
        return view('items.found', compact('items', 'categories'));
    }


    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $tags = Tag::all();
        return view('items.create', compact('categories', 'tags'));
    }

    // Store Item Report
    public function store(StoreItemRequest $request)
    {

        $validated = $request->validated();
        $cat = Category::find($validated['category_id']);

        $imagePath = $request->hasFile('image')
            ? $this->storeSanitizedImage($request->file('image'))
            : null;

        try {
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

            foreach ($validated['tags'] ?? [] as $tagId) {
                $item->tags()->attach($tagId, [
                    'tag_note' => $validated['tag_note'] ?? null,
                ]);
            }
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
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
        $categories = Category::orderBy('name')->get();
        $tags = Tag::all();
        return view('items.edit', compact('item', 'categories', 'tags'));
    }

    public function update(UpdateItemRequest $request, Item $item) {
        $validated = $request->validated();
        $cat = Category::find($validated['category_id']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $this->storeSanitizedImage($request->file('image'));
        }
        $validated['category'] = $cat?->name;

        $tagIds = $validated['tags'] ?? [];
        $tagNote = $validated['tag_note'] ?? null;
        unset($validated['tags'], $validated['tag_note'], $validated['clear_tags']);
        $item->update($validated);

        if ($request->boolean('clear_tags')) {
            $item->tags()->detach();
        } elseif ($tagIds !== []) {
            $currentNotes = $item->tags()->pluck('tag_note', 'tags.id');
            $syncData = [];

            foreach ($tagIds as $tagId) {
                $syncData[$tagId] = ['tag_note' => $currentNotes[$tagId] ?? $tagNote];
            }

            $item->tags()->sync($syncData);
        }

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

    /**
     * Mark an item resolved.
     *
     * A found item may only be resolved by an administrator once a claim on it
     * has been approved, so a handover is always recorded against a decision.
     * The row is locked for the check so two requests cannot both pass it.
     */
    public function updateStatus(Request $request, Item $item)
    {
        $validated = $request->validate([
            'status' => 'required|in:resolved',
        ]);

        DB::transaction(function () use ($item, $validated): void {
            $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);
            $user = Auth::user();
            $isAdmin = $user?->is_admin === true;

            if ($lockedItem->type === 'lost') {
                abort_unless(
                    $lockedItem->status === 'open'
                        && ($isAdmin || $lockedItem->user_id === $user?->id),
                    403,
                );
            } else {
                abort_unless($isAdmin && $lockedItem->status === 'claimed', 403);

                $hasApprovedClaim = Claim::query()
                    ->where('item_id', $lockedItem->id)
                    ->where('status', 'approved')
                    ->whereNull('cancelled_at')
                    ->exists();

                abort_unless($hasApprovedClaim, 409);
            }

            $previousStatus = $lockedItem->status;
            $lockedItem->update(['status' => $validated['status']]);

            ItemStatusHistory::query()->create([
                'item_id' => $lockedItem->id,
                'actor_id' => Auth::id(),
                'event' => 'item_resolved',
                'from_status' => $previousStatus,
                'to_status' => 'resolved',
            ]);
        });

        return back()->with('success', 'Item marked as resolved.');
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

    private function storeSanitizedImage(UploadedFile $image): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages([
                'image' => 'Photo uploads are unavailable because image processing is not configured.',
            ]);
        }

        $mimeType = $image->getMimeType();
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        $contents = file_get_contents($image->getRealPath());

        if ($extension === null || $contents === false) {
            throw ValidationException::withMessages([
                'image' => 'The photo could not be processed. Please upload a JPG, PNG, or WEBP image.',
            ]);
        }

        $resource = @imagecreatefromstring($contents);

        if ($resource === false) {
            throw ValidationException::withMessages([
                'image' => 'The photo could not be processed. Please upload a valid image.',
            ]);
        }

        ob_start();
        $saved = match ($mimeType) {
            'image/jpeg' => imagejpeg($resource, null, 85),
            'image/png' => imagepng($resource, null, 6),
            'image/webp' => function_exists('imagewebp') && imagewebp($resource, null, 85),
        };
        $sanitizedContents = ob_get_clean();
        imagedestroy($resource);

        if (! $saved || ! is_string($sanitizedContents) || strlen($sanitizedContents) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'image' => 'The processed photo is too large or could not be saved. Use an image under 2 MB.',
            ]);
        }

        $path = 'items/'.Str::uuid().'.'.$extension;

        if (! Storage::disk('public')->put($path, $sanitizedContents)) {
            throw ValidationException::withMessages([
                'image' => 'The photo could not be saved. Please try again.',
            ]);
        }

        return $path;
    }
}
