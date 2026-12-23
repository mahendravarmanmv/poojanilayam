<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerProfileComplete
{
    /** Session key: the booking page to return to once the profile is complete. */
    public const RETURN_SESSION_KEY = 'booking_after_profile';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('auth.login');
        }

        $user->loadMissing('customerProfile');
        $customerProfile = $user->customerProfile;

        $complete = $customerProfile
            && $customerProfile->is_booking_eligible
            && $customerProfile->profile_status === 'complete';

        if (! $complete) {
            if ($request->isMethod('GET') && $request->routeIs('pooja.book')) {
                $request->session()->put(self::RETURN_SESSION_KEY, $request->getRequestUri());
            }

            return redirect()
                ->route('dashboard.profile-completion')
                ->with('warning', 'Please complete your profile before making a booking.');
        }

        if ($request->routeIs('pooja.book')) {
            $request->session()->forget(self::RETURN_SESSION_KEY);
        }

        return $next($request);
    }
}
