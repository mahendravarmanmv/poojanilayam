<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pooja;
use App\Models\PoojaWishlistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pooja wishlist: the heart on each card of the Poojas page.
 * Only poojas shown on the site (active) can be saved.
 */
class PoojaWishlistController extends Controller
{
    /** Heart tapped by a signed-in customer: save or unsave, answered as JSON. */
    public function toggle(Request $request, int $pooja): JsonResponse
    {
        $model = $this->publicPooja($pooja);
        $userId = $request->user()->id;

        $existing = PoojaWishlistItem::query()
            ->where('user_id', $userId)
            ->where('pooja_id', $model->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            PoojaWishlistItem::query()->firstOrCreate(['user_id' => $userId, 'pooja_id' => $model->id]);
            $saved = true;
        }

        return response()->json([
            'saved' => $saved,
            'message' => $saved ? 'Pooja saved to your wishlist.' : 'Pooja removed from your wishlist.',
            'count' => PoojaWishlistItem::query()->where('user_id', $userId)->count(),
        ]);
    }

    /**
     * Heart tapped while logged out: the login page brings the customer back here,
     * the pooja is saved and they return to the card they chose.
     */
    public function saveAfterLogin(Request $request, int $pooja): RedirectResponse
    {
        $model = $this->publicPooja($pooja);

        PoojaWishlistItem::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'pooja_id' => $model->id,
        ]);

        // Heart on the pooja's own details page: go back there instead of the list.
        $target = $request->query('from') === 'details'
            ? route('pooja.show', ['slug' => $model->slug])
            : route('pooja.index') . '#pooja-' . $model->id;

        return redirect()->to($target)
            ->with('success', $model->name . ' is saved to your wishlist.');
    }

    private function publicPooja(int $id): Pooja
    {
        return Pooja::query()
            ->where('is_active', true)
            ->where('status', 'active')
            ->findOrFail($id);
    }
}
