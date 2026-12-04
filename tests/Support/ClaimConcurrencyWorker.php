<?php

namespace Tests\Support;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ClaimController;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ClaimConcurrencyWorker
{
    public static function decide(int $claimId, int $adminId, string $status): string
    {
        Auth::setUser(User::query()->findOrFail($adminId));

        try {
            $claim = Claim::query()->findOrFail($claimId);
            $request = Request::create('/admin/claims/'.$claimId, 'PATCH', ['status' => $status]);

            app(AdminController::class)->updateClaim($request, $claim);

            return 'success';
        } catch (HttpExceptionInterface $exception) {
            return 'http:'.$exception->getStatusCode();
        } catch (ValidationException) {
            return 'validation';
        }
    }

    public static function submit(int $itemId, int $claimantId): string
    {
        Auth::setUser(User::query()->findOrFail($claimantId));

        try {
            $item = Item::query()->findOrFail($itemId);
            $request = Request::create('/items/'.$itemId.'/claim', 'POST', [
                'proof_description' => 'Distinctive concurrency proof description',
                'contact_info' => 'synthetic concurrency contact',
            ]);

            app(ClaimController::class)->store($request, $item);

            return 'success';
        } catch (HttpExceptionInterface $exception) {
            return 'http:'.$exception->getStatusCode();
        } catch (ValidationException) {
            return 'validation';
        }
    }

    public static function archive(int $itemId, int $adminId): string
    {
        Auth::setUser(User::query()->findOrFail($adminId));

        try {
            $item = Item::withTrashed()->findOrFail($itemId);
            app(AdminController::class)->destroyItem($item);

            return 'success';
        } catch (HttpExceptionInterface $exception) {
            return 'http:'.$exception->getStatusCode();
        }
    }
}
