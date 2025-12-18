<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

class EmailVerificationController extends Controller
{
    public function verify(Request $request, $id, $hash)
    {
        $frontend = rtrim(env('FRONTEND_URL', 'http://127.0.0.1:3000'), '/');
        $user = User::find($id);

        if (
            $user instanceof User &&
            $user instanceof MustVerifyEmail &&
            hash_equals($hash, sha1($user->getEmailForVerification()))
        ) {
            if (is_null($user->email_verified_at)) {
                $user->email_verified_at = now();
                $user->save();
                event(new Verified($user));
            }
            return redirect($frontend . '/login?verified=1');
        }

        $admin = Admin::find($id);

        if (
            $admin instanceof Admin &&
            $admin instanceof MustVerifyEmail &&
            hash_equals($hash, sha1($admin->getEmailForVerification()))
        ) {
            if (is_null($admin->email_verified_at)) {
                $admin->email_verified_at = now();
                $admin->save();
                event(new Verified($admin));
            }
            return redirect($frontend . '/admin/login?verified=1');
        }

        return redirect($frontend . '/login?verified=0');
    }
}