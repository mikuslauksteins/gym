<?php

namespace App\Http\Middleware;

use App\Support\MachineSpotter;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // The folder the app lives in, such as /gym, or empty at the root of a domain
            'base' => $request->getBaseUrl(),
            'locale' => app()->getLocale(),
            // Whether a photo of a machine can find its exercise.
            'canSnap' => MachineSpotter::enabled(),
            'user' => fn () => $request->user()?->only('name', 'timezone'),
            'reset' => fn () => (bool) $request->session()->get('reset'),
        ];
    }
}
