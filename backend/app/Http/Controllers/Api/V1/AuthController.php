<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public static function portalsForRole(string $role): array
    {
        return match ($role) {
            'Super Admin' => ['admin', 'recruiter', 'client-cv', 'candidate', 'employer'],
            'Recruiter' => ['recruiter', 'client-cv'],
            'Employer' => ['employer'],
            default => ['client-cv', 'candidate'],
        };
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();

        AuditLogger::log($user->name, $user->role, 'USER_LOGIN', 'User', 'USR-'.$user->id, null, 'Authenticated', 'Role-based session started');

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'title' => $user->title,
                'allowed_portals' => self::portalsForRole($user->role),
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'title' => $user->title,
            'allowed_portals' => self::portalsForRole($user->role),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        if ($user) {
            $user->forceFill(['api_token' => null])->save();
            AuditLogger::log($user->name, $user->role, 'USER_LOGOUT', 'User', 'USR-'.$user->id, 'Authenticated', 'Logged Out', 'Session ended');
        }

        return response()->json(['message' => 'Logged out.']);
    }
}
