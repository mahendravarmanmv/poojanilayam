<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PriestWishlistItem;
use App\Models\PujariProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Priest wishlist: the heart on each card of the Priests page.
 * Only public priests (active, approved, complete profile) can be saved.
 */
class PriestWishlistController extends Controller
{
    /** Heart tapped by a signed-in customer: save or unsave, answered as JSON. */
    public function toggle(Request $request, int $priest): JsonResponse
    {
        $profile = $this->publicPriest($priest);
        $userId = $request->user()->id;

        $existing = PriestWishlistItem::query()
            ->where('user_id', $userId)
            ->where('pujari_profile_id', $profile->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            PriestWishlistItem::query()->firstOrCreate(['user_id' => $userId, 'pujari_profile_id' => $profile->id]);
            $saved = true;
        }

        return response()->json([
            'saved' => $saved,
            'message' => $saved ? 'Priest saved to your wishlist.' : 'Priest removed from your wishlist.',
            'count' => PriestWishlistItem::query()->where('user_id', $userId)->count(),
        ]);
    }

    /**
     * Heart tapped while logged out: the login page brings the customer back here,
     * the priest is saved and they return to the card they chose.
     */
    public function saveAfterLogin(Request $request, int $priest): RedirectResponse
    {
        $profile = $this->publicPriest($priest);

        PriestWishlistItem::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'pujari_profile_id' => $profile->id,
        ]);

        // From the profile page: back to that profile; otherwise back to the card on the listing.
        $target = $request->query('from') === 'profile'
            ? route('priest.show', ['slug' => $profile->public_slug])
            : route('priest.index') . '#priest-' . $profile->id;

        return redirect()->to($target)
            ->with('success', $profile->display_name . ' is saved to your wishlist.');
    }

    private function publicPriest(int $id): PujariProfile
    {
        return PujariProfile::query()
            ->where('is_active', true)
            ->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved')
            ->findOrFail($id);
    }
}
