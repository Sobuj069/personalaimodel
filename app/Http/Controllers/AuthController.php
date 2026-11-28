<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    private function ensureDefaultOwnerExists(): bool
    {
        $defaultEmail = env('OWNER_EMAIL', 'owner@myai.local');
        $defaultPassword = env('OWNER_PASSWORD', 'assistant123');

        // If no users exist, OR only Laravel's default dummy test@example.com exists, create the owner account
        $userCount = User::count();
        $onlyDummyUser = $userCount === 1 && User::where('email', 'test@example.com')->exists();

        if ($userCount === 0 || $onlyDummyUser) {
            User::updateOrCreate(
                ['email' => $defaultEmail],
                [
                    'name' => 'Owner',
                    'password' => $defaultPassword,
                ]
            );

            return true;
        }

        // If OWNER_EMAIL & OWNER_PASSWORD are explicitly configured in .env, ensure that user exists
        if (env('OWNER_EMAIL') && env('OWNER_PASSWORD') && ! User::where('email', $defaultEmail)->exists()) {
            User::create([
                'name' => 'Owner',
                'email' => $defaultEmail,
                'password' => $defaultPassword,
            ]);

            return true;
        }

        return false;
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $defaultCreated = $this->ensureDefaultOwnerExists();

        return view('auth.login', [
            'defaultCreated' => $defaultCreated,
            'defaultEmail' => env('OWNER_EMAIL', 'owner@myai.local'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $this->ensureDefaultOwnerExists();

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $password = trim($credentials['password']);

        if (Auth::attempt(['email' => $email, 'password' => $password], $request->boolean('remember', true))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Invalid email or password. Make sure there are no extra spaces.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function updateCredentials(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->name = trim($data['name']);
        $user->email = strtolower(trim($data['email']));
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return response()->json(['ok' => true, 'message' => 'Owner account updated successfully.']);
    }
}
