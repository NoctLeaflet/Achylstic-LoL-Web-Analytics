<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\Youtube\VideoAnnouncer;
use App\Services\Youtube\YoutubeFeed;
use App\Services\Youtube\YoutubeFeedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin page "Video": give each guide video a topic, or hide it. */
class VideoController extends Controller
{
    public function index(): View
    {
        return view('admin.videos', [
            // The ones that still need a topic come first.
            'videos' => Video::orderByRaw('topic IS NULL DESC')->orderByDesc('topic_guessed')->orderByDesc('published_at')->get(),
            'topics' => (array) config('videos.topics'),
        ]);
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['nullable', 'string', Rule::in(array_keys((array) config('videos.topics')))],
            'hidden' => ['nullable', 'boolean'],
        ]);

        // Each form sends only its own field: the topic select, or the hide / show button.
        if ($request->has('topic')) {
            $video->topic = ($data['topic'] ?? '') === '' ? null : $data['topic'];
            // Whatever the admin sends, including the same topic again, settles a guess.
            $video->topic_guessed = false;
        }

        if ($request->has('hidden')) {
            $video->hidden = (bool) $data['hidden'];
        }
        $video->save();

        return redirect()->route('admin.videos')->with('status', 'Video disimpan.');
    }

    public function sync(YoutubeFeed $feed, VideoAnnouncer $announcer): RedirectResponse
    {
        try {
            $new = $feed->sync()->count();
        } catch (YoutubeFeedException $e) {
            return redirect()->route('admin.videos')->withErrors(['sync' => $e->getMessage()]);
        }

        $announcer->announce();

        return redirect()->route('admin.videos')->with('status', $new > 0 ? "{$new} video baru diambil." : 'Tidak ada video baru.');
    }
}
