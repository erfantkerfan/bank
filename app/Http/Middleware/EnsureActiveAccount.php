<?php

namespace App\Http\Middleware;

use App\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        // Keep account status stable until the submission has been saved.
        return DB::transaction(function () use ($request, $next) {
            $actor = User::query()->sharedLock()->findOrFail($request->user()->id);
            abort_unless($actor->active == 1, 403);

            $account = $actor;
            $accountId = basename(url()->previousPath('/home'));
            if ($accountId !== 'home' && $accountId !== (string) $actor->id) {
                abort_unless($actor->is_super_admin == 1, 403);
                abort_unless(ctype_digit($accountId), 404);
                $account = User::query()->sharedLock()->findOrFail($accountId);
                abort_unless($account->active == 1, 403);
            }

            $request->attributes->set('financial_account_id', $account->id);
            return $next($request);
        });
    }
}
