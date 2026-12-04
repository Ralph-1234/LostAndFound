<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function store(StoreClaimRequest $request, Item $item)
    {
        $validated = $request->validated();

        Claim::create([
            'item_id' => $item->id,
            'user_id' => $request->user()->id,
            'proof_description' => $validated['proof_description'],
            'contact_info' => $validated['contact_info'],
        ]);

        return back()->with('success', 'Claim submitted for admin verification!');
    }

    public function myClaims(Request $request)
    {
        $claims = Claim::with('item')->where('user_id', $request->user()->id)->latest()->paginate(10);
        return view('claims.index', compact('claims'));
    }
}
