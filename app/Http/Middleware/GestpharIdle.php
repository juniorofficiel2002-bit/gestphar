<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GestpharIdle
{
    public static function remaining(Request $request, string $name, bool $activity = false): int
    {
        $guard = Auth::guard($name);
        $key = 'gp_idle_'.$name;
        if (!$guard->check()) {
            $request->session()->forget($key);
            return 0;
        }
        $now = time();
        $state = $request->session()->get($key);
        if ((!is_array($state) || ($state['id'] ?? null) !== $guard->id()) && (!$guard->viaRemember() || ($name === 'web' && $state === null))) {
            $state = ['id' => $guard->id(), 'at' => $now];
            $request->session()->put($key, $state);
        }
        if (!is_array($state) || ($state['id'] ?? null) !== $guard->id() || $now - (int) ($state['at'] ?? 0) >= 600) {
            $guard->logout();
            $request->session()->forget($key);
            return 0;
        }
        if ($activity) {
            $state['at'] = $now;
            $request->session()->put($key, $state);
        }
        return max(0, 600 - ($now - $state['at']));
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->is('gp-idle/*')) return $next($request);
        $livewire = $request->is('livewire-*/*', 'livewire/*');
        $names = $livewire ? ['web', 'admin'] : [$request->is('admin', 'admin/*') ? 'admin' : 'web'];
        foreach ($names as $name) {
            $was = Auth::guard($name)->check();
            if (self::remaining($request, $name) === 0 && $was) {
                if ($livewire || $request->expectsJson()) return response()->json(['message' => 'Session expired'], 419);
                return redirect()->route($name === 'admin' ? 'filament.admin.auth.login' : 'home');
            }
        }
        return $next($request);
    }
}
