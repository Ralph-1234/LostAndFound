<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ClaimController extends Controller
{
    public function store(Request $request, Item $item): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'proof_description' => 'required|string|min:10',
            'contact_info' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to(route('items.found').'#claim-form-'.$item->id)
                ->withErrors($validator)
                ->withInput(['_claim_item_id' => $item->id]);
        }

        $validated = $validator->validated();

        $claimant = Auth::user();

        abort_unless(
            ! $claimant->is_admin && $item->user_id !== $claimant->id,
            403,
        );

        try {
            DB::transaction(function () use ($item, $claimant, $validated): void {
                $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);

                abort_unless($lockedItem->type === 'found' && $lockedItem->status === 'open', 403);

                $hasActiveClaim = Claim::query()
                    ->where('item_id', $lockedItem->id)
                    ->where('user_id', $claimant->id)
                    ->whereNotNull('active_key')
                    ->exists();

                if ($hasActiveClaim) {
                    throw ValidationException::withMessages([
                        'claim' => 'You already have an active claim for this item.',
                    ]);
                }

                Claim::query()->create([
                    'item_id' => $lockedItem->id,
                    'user_id' => $claimant->id,
                    'proof_description' => $validated['proof_description'],
                    'contact_info' => $validated['contact_info'],
                    'status' => 'pending',
                    'active_key' => $lockedItem->id.':'.$claimant->id,
                ]);
            });
        } catch (QueryException $exception) {
            $hasActiveClaim = Claim::query()
                ->where('item_id', $item->id)
                ->where('user_id', $claimant->id)
                ->whereNotNull('active_key')
                ->exists();

            if (! $hasActiveClaim) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'claim' => 'You already have an active claim for this item.',
            ]);
        }

        return back()->with('success', 'Your claim request has been submitted for admin verification.');
    }

    public function myClaims()
    {
        $claims = Claim::with('item')->where('user_id', Auth::id())->latest()->get();

        return view('claims.index', compact('claims'));
    }
}
