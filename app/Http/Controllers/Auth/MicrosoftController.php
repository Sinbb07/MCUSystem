<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Exception;

class MicrosoftController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('microsoft')->redirect();
    }

    public function callback()
{
    try {
        $microsoftUser = Socialite::driver('microsoft')->user();
    dd($microsoftUser); // If this shows data, the login worked!
        
        // Find the user by email
        $user = User::where('email', $microsoftUser->email)->first();

        if (!$user) {
            // Option A: Create them as a student by default
            $user = User::create([
                'name' => $microsoftUser->name,
                'email' => $microsoftUser->email,
                'user_Access' => 'Principal Investigator', // Default role
                'password' => bcrypt(\Illuminate\Support\Str::random(16)),
            ]);
        }

        Auth::login($user);

        // Match the redirect logic from your web.php
        return match ($user->user_Access) {
            'Superadmin' => redirect()->route('superadmin.dashboard'),
            'ERB Admin' => redirect()->route('erb.dashboard'),
            'IACUC Admin' => redirect()->route('iacuc.dashboard'),
            'ERB Reviewer' => redirect()->route('erb-reviewer.dashboard'),
            'IACUC Reviewer' => redirect()->route('iacuc-reviewer.dashboard'),
            'Principal Investigator' => redirect()->route('student.dashboard'),
            default => redirect('/login')->with('error', 'Unauthorized access.'),
        };
        
    } catch (Exception $e) {
        return redirect('/login')->with('error', 'Authentication failed: ' . $e->getMessage());
    }
}
}