<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Support\MachineSpotter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/** "What is this machine?" A photo in, the matching exercise or a suggested new one out. */
class MachinePhotoController extends Controller
{
    public function __invoke(Request $request, MachineSpotter $spotter): JsonResponse
    {
        abort_unless(MachineSpotter::enabled(), 404);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240']]);

        $photo = $request->file('photo');
        $exercises = Exercise::visibleTo($request->user())->get();

        try {
            $answer = $spotter->identify($photo->get(), $photo->getMimeType(), $exercises, app()->getLocale());
        } catch (RequestException|ConnectionException $e) {
            // Every model was busy, over the free limit or too slow: worth trying again in a moment.
            if ($e instanceof ConnectionException || in_array($e->response->status(), [429, 500, 502, 503, 504], true)) {
                logger()->warning('Machine photo: Gemini busy', ['status' => $e instanceof RequestException ? $e->response->status() : 'timeout']);

                return response()->json(['status' => 'busy'], 429);
            }
            report($e);

            return response()->json(['status' => 'error'], 503);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['status' => 'error'], 503);
        }

        if (! $answer['visible']) {
            return response()->json(['status' => 'none']);
        }

        // Only an id from the person's own list counts: anything else is treated as a new exercise.
        $match = $exercises->firstWhere('id', $answer['exerciseId']);

        return response()->json($match
            ? ['status' => 'match', 'seen' => $answer['seen'], 'exercise' => $match->forPage()]
            : ['status' => 'new', 'seen' => $answer['seen'], 'name' => $answer['name'] ?: $answer['seen'], 'kind' => $answer['equipment']]);
    }
}
