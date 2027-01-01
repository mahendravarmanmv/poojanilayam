<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Signs an account out on its other devices, for example after the password was changed. */
class OtherSessions
{
    /** @param  ?string  $keep  the session id that stays signed in */
    public static function end(User $user, ?string $keep = null): void
    {
        // "Remember me" cookies stop working.
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        $user->sessions()->delete(); // app/API tokens

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($keep, fn ($query) => $query->where('id', '<>', $keep))
                ->delete();
        }
    }
}
