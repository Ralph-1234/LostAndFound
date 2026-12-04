<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemStatusHistory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // 6. Admin Dashboard
    public function dashboard(): View
    {
        $stats = [
            'total_items' => Item::withTrashed()->count(),
            'open_lost' => Item::where('type', 'lost')->where('status', 'open')->count(),
            'open_found' => Item::where('type', 'found')->where('status', 'open')->count(),
            'pending_claims' => Claim::where('status', 'pending')->count(),
            'resolved_items' => Item::withTrashed()->where('status', 'resolved')->count(),
            'archived_items' => Item::onlyTrashed()->count(),
            'users' => User::count(),
        ];

        $items = Item::withTrashed()->with(['user', 'categoryModel'])->latest()->paginate(10);

        return view('admin.dashboard', compact('stats', 'items'));
    }

    // 7. Claim Request Management
    public function claims(): View
    {
        $claims = Claim::with(['item', 'user'])->latest()->paginate(15);

        return view('admin.claims', compact('claims'));
    }

    public function itemHistory(Item $item): View
    {
        $history = ItemStatusHistory::query()
            ->with(['actor', 'claim.user'])
            ->where('item_id', $item->id)
            ->latest()
            ->paginate(20);

        return view('admin.item-history', compact('item', 'history'));
    }

    public function updateClaim(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'decision_reason' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($claim, $validated): void {
            $item = Item::withTrashed()->lockForUpdate()->findOrFail($claim->item_id);
            $lockedClaim = Claim::query()->lockForUpdate()->findOrFail($claim->id);

            abort_unless($lockedClaim->status === 'pending' && $lockedClaim->active_key !== null, 409);

            if ($validated['status'] === 'rejected') {
                $decisionReason = $validated['decision_reason'] ?? null;

                $lockedClaim->update([
                    'status' => 'rejected',
                    'active_key' => null,
                    'decision_reason' => $decisionReason,
                ]);

                ItemStatusHistory::query()->create([
                    'item_id' => $item->id,
                    'claim_id' => $lockedClaim->id,
                    'actor_id' => Auth::id(),
                    'event' => 'claim_rejected',
                    'from_status' => 'pending',
                    'to_status' => 'rejected',
                    'reason' => $decisionReason,
                ]);

                return;
            }

            abort_if($item->trashed(), 409);
            abort_unless($item->type === 'found' && $item->status === 'open', 409);

            $hasApprovedClaim = Claim::query()
                ->where('item_id', $item->id)
                ->where('status', 'approved')
                ->whereNull('cancelled_at')
                ->exists();

            abort_if($hasApprovedClaim, 409);

            $decisionReason = $validated['decision_reason'] ?? null;

            $lockedClaim->update([
                'status' => 'approved',
                'decision_reason' => $decisionReason,
            ]);

            $pendingSiblings = Claim::query()
                ->where('item_id', $item->id)
                ->where('id', '!=', $lockedClaim->id)
                ->where('status', 'pending')
                ->whereNotNull('active_key')
                ->lockForUpdate()
                ->get();

            foreach ($pendingSiblings as $sibling) {
                $sibling->update([
                    'status' => 'rejected',
                    'active_key' => null,
                    'decision_reason' => 'Another claim was approved.',
                ]);

                ItemStatusHistory::query()->create([
                    'item_id' => $item->id,
                    'claim_id' => $sibling->id,
                    'actor_id' => Auth::id(),
                    'event' => 'claim_auto_rejected',
                    'from_status' => 'pending',
                    'to_status' => 'rejected',
                    'reason' => 'Another claim was approved.',
                ]);
            }

            $item->update(['status' => 'claimed']);

            ItemStatusHistory::query()->create([
                'item_id' => $item->id,
                'claim_id' => $lockedClaim->id,
                'actor_id' => Auth::id(),
                'event' => 'claim_approved',
                'from_status' => 'pending',
                'to_status' => 'approved',
                'reason' => $decisionReason,
            ]);
        });

        return back()->with('success', "Claim marked as {$validated['status']}.");
    }

    public function cancelApprovedClaim(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        DB::transaction(function () use ($claim, $validated): void {
            $item = Item::withTrashed()->lockForUpdate()->findOrFail($claim->item_id);
            $lockedClaim = Claim::query()->lockForUpdate()->findOrFail($claim->id);

            abort_unless(
                $lockedClaim->status === 'approved'
                    && $lockedClaim->cancelled_at === null
                    && in_array($item->status, ['claimed', 'resolved'], true),
                409,
            );

            $lockedClaim->update([
                'active_key' => null,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancellation_reason' => $validated['reason'],
            ]);

            ItemStatusHistory::query()->create([
                'item_id' => $item->id,
                'claim_id' => $lockedClaim->id,
                'actor_id' => Auth::id(),
                'event' => 'claim_cancelled',
                'from_status' => 'approved',
                'to_status' => 'cancelled',
                'reason' => $validated['reason'],
            ]);
        });

        return back()->with('success', 'Claim approval cancelled. Reopen the item separately if appropriate.');
    }

    public function reopenItem(Request $request, Item $item)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        DB::transaction(function () use ($item, $validated): void {
            $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);
            $allowedPriorState = $lockedItem->type === 'lost'
                ? $lockedItem->status === 'resolved'
                : in_array($lockedItem->status, ['claimed', 'resolved'], true);

            abort_unless($allowedPriorState, 409);

            $hasActiveApprovedClaim = Claim::query()
                ->where('item_id', $lockedItem->id)
                ->where('status', 'approved')
                ->whereNull('cancelled_at')
                ->exists();

            abort_if($hasActiveApprovedClaim, 409);

            $previousStatus = $lockedItem->status;
            $lockedItem->update(['status' => 'open']);

            ItemStatusHistory::query()->create([
                'item_id' => $lockedItem->id,
                'actor_id' => Auth::id(),
                'event' => 'item_reopened',
                'from_status' => $previousStatus,
                'to_status' => 'open',
                'reason' => $validated['reason'],
            ]);
        });

        return back()->with('success', 'Item reopened. Previous claim decisions remain unchanged.');
    }

    public function destroyItem(Item $item)
    {
        DB::transaction(function () use ($item): void {
            $lockedItem = Item::withTrashed()->lockForUpdate()->findOrFail($item->id);

            abort_if($lockedItem->trashed(), 409);

            $lockedItem->delete();

            ItemStatusHistory::query()->create([
                'item_id' => $lockedItem->id,
                'actor_id' => Auth::id(),
                'event' => 'item_archived',
                'from_status' => $lockedItem->status,
                'to_status' => $lockedItem->status,
            ]);
        });

        return back()->with('success', 'Item archived. Its claim history remains available to administrators.');
    }

    public function restoreItem(Item $item)
    {
        DB::transaction(function () use ($item): void {
            $lockedItem = Item::withTrashed()->lockForUpdate()->findOrFail($item->id);

            abort_unless($lockedItem->trashed(), 409);

            $lockedItem->restore();

            ItemStatusHistory::query()->create([
                'item_id' => $lockedItem->id,
                'actor_id' => Auth::id(),
                'event' => 'item_restored',
                'from_status' => 'archived',
                'to_status' => $lockedItem->status,
            ]);
        });

        return back()->with('success', 'Item restored to public listings.');
    }
}
