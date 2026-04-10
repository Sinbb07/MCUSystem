<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Manager\Config as SocialiteConfig;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Exception;

class MicrosoftController extends Controller
{
    protected function socialiteConfig()
    {
        $config = config('services.microsoft');

        return new SocialiteConfig(
            $config['client_id'], 
            $config['client_secret'], 
            $config['redirect'], 
            $config
        );
    }

    public function redirect()
    {
        $driver = Socialite::driver('microsoft')->setConfig($this->socialiteConfig());

        \Log::info('Redirecting to Microsoft login', [
            'tenant' => config('services.microsoft.tenant', 'not-set'),
            'redirect_uri' => config('services.microsoft.redirect')
        ]);

        return $driver->redirect();
    }

    public function callback()
    {
        \Log::info('Microsoft callback started');
        try {
            \Log::info('Microsoft callback request', [
                'full_url' => request()->fullUrl(),
                'query' => request()->query()
            ]);

            if (request()->missing('code')) {
                \Log::error('Microsoft callback missing code', [
                    'query' => request()->query()
                ]);
                return redirect('/login')->with('error', 'Microsoft login failed: authorization code was not returned.');
            }

            $driver = Socialite::driver('microsoft')->setConfig($this->socialiteConfig());
            \Log::info('Calling Socialite::driver(microsoft) with setConfig');
            $microsoftUser = $driver->user();
            \Log::info('Socialite user retrieved', [
                'email' => $microsoftUser->getEmail(),
                'name' => $microsoftUser->getName(),
                'id' => $microsoftUser->getId()
            ]);

            if (! $microsoftUser->getEmail()) {
                \Log::error('No email returned from Microsoft');
                return redirect('/login')->with('error', 'Microsoft login failed: no email returned.');
            }

            $microsoftEmail = $microsoftUser->getEmail();
            \Log::info('Checking if user exists', ['email' => $microsoftEmail]);

            // Check if user exists
            $user = User::where('user_Email', $microsoftEmail)->first();
            \Log::info('User lookup result', ['user_found' => $user ? 'yes' : 'no']);

            if ($user) {
                // Existing user - log them in and redirect to student dashboard
                \Log::info('Existing user found, logging in');
                Auth::login($user);
                return redirect()->route('student.dashboard');
            } else {
                // First-time user - store Microsoft data in session and redirect to registration
                \Log::info('New user, storing session data');
                session()->put([
                    'microsoft_email' => $microsoftEmail,
                    'microsoft_name' => $microsoftUser->getName(),
                    'microsoft_id' => $microsoftUser->getId(),
                ]);
                
                \Log::info('Session data stored, checking auth status', [
                    'is_authenticated' => Auth::check(),
                    'session_email' => session('microsoft_email'),
                    'register_route' => route('register')
                ]);
                
                // Make sure user is not authenticated for register route
                if (Auth::check()) {
                    Auth::logout();
                    \Log::info('Logged out user to allow access to register route');
                }
                
                return redirect()->route('register');
            }

        } catch (Exception $e) {
            \Log::error('Microsoft auth error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect('/login')->with('error', 'Authentication failed: ' . $e->getMessage());
        }
    }
}
