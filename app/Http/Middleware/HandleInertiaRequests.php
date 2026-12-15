<?php

namespace App\Http\Middleware;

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
            'locale' => app()->getLocale(),
            'user' => fn () => $request->user()?->only('name', 'timezone'),
            'reset' => fn () => (bool) $request->session()->get('reset'),
        ];
    }
}
