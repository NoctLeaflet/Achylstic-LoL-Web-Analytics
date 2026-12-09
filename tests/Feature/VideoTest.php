<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Video;
use App\Services\Youtube\YoutubeFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    private const FEED = 'www.youtube.com/feeds/videos.xml*';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::put('ddragon.version', '16.1.1');
        config(['videos.channel_id' => 'UCtest']);
    }

    /** A feed like the one of YouTube: [id, title, published]. */
    private function feed(array ...$entries): string
    {
        $items = collect($entries)->map(fn (array $e) => <<<XML
            <entry><id>yt:video:{$e[0]}</id><yt:videoId>{$e[0]}</yt:videoId><title>{$e[1]}</title><published>{$e[2]}</published></entry>
            XML)->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom"><title>Yommu</title>'.$items.'</feed>';
    }

    private function fakeFeed(string $body, int $status = 200): void
    {
        // A fresh client: a second fake() would not replace the answers of the first.
        Http::swap(new Factory);
        Http::fake([self::FEED => Http::response($body, $status), 'ddragon.leagueoflegends.com/*' => Http::response('', 404)]);
    }

    private function video(string $id, string $title, ?string $topic = null, bool $hidden = false, string $at = '2026-12-01 10:00:00'): Video
    {
        return Video::create(['video_id' => $id, 'title' => $title, 'topic' => $topic, 'hidden' => $hidden, 'published_at' => $at]);
    }

    public function test_the_sync_stores_new_videos_without_their_hashtags(): void
    {
        $this->fakeFeed($this->feed(
            ['aaa111', 'Kapan Sih Kita Harus Recall? #leagueoflegends #claude', '2026-12-09T03:00:09+00:00'],
            ['bbb222', 'Dimana Sih Deep Ward di Taroh?  #leagueoflegends', '2026-11-26T03:00:09+00:00'],
        ));

        $this->artisan('videos:sync')->expectsOutputToContain('Video baru: 2')->assertSuccessful();

        $this->assertSame('Kapan Sih Kita Harus Recall?', Video::where('video_id', 'aaa111')->value('title'));
        $this->assertSame('Dimana Sih Deep Ward di Taroh?', Video::where('video_id', 'bbb222')->value('title'));
        $this->assertSame('2026-12-09 03:00:09', Video::where('video_id', 'aaa111')->first()->published_at->utc()->format('Y-m-d H:i:s'));
        Http::assertSent(fn ($request) => $request['channel_id'] === 'UCtest');
    }

    public function test_syncing_again_keeps_the_topic_and_the_hidden_flag(): void
    {
        $this->video('aaa111', 'Judul lama', topic: 'laning', hidden: true);
        $this->fakeFeed($this->feed(['aaa111', 'Judul baru #x', '2026-12-01T10:00:00+00:00']));

        $this->artisan('videos:sync')->expectsOutputToContain('Video baru: 0')->assertSuccessful();

        $video = Video::sole();
        $this->assertSame('Judul baru', $video->title);
        $this->assertSame('laning', $video->topic);
        $this->assertTrue($video->hidden);
    }

    public function test_a_broken_feed_fails_with_a_clear_message_and_keeps_the_videos(): void
    {
        $this->video('aaa111', 'Ada');

        $this->fakeFeed('', 500);
        $this->artisan('videos:sync')->expectsOutputToContain('status 500')->assertFailed();

        $this->fakeFeed('bukan xml');
        $this->artisan('videos:sync')->expectsOutputToContain('tidak bisa dibaca')->assertFailed();

        $this->assertSame(1, Video::count());
    }

    public function test_the_title_cleaner_keeps_a_title_that_is_only_hashtags(): void
    {
        $this->assertSame('Halo dunia', YoutubeFeed::cleanTitle('Halo   dunia #a #b_c'));
        $this->assertSame('#saja', YoutubeFeed::cleanTitle('#saja'));
    }

    public function test_the_page_lists_shown_videos_newest_first_and_filters_by_topic(): void
    {
        $this->video('old111', 'Video lama', 'laning', at: '2026-11-01 10:00:00');
        $this->video('new222', 'Video baru', 'vision', at: '2026-12-01 10:00:00');
        $this->video('hid333', 'Video tersembunyi', 'laning', hidden: true);
        $this->video('raw444', 'Belum ada topik', at: '2026-11-20 10:00:00');

        $this->get('/belajar/video')->assertOk()
            ->assertSeeInOrder(['Video baru', 'Belum ada topik', 'Video lama'])
            ->assertDontSee('Video tersembunyi')
            ->assertSee('youtube-nocookie.com')
            ->assertSee('i.ytimg.com/vi/new222/hqdefault.jpg');

        $this->get('/belajar/video?topik=laning')->assertOk()->assertSee('Video lama')->assertDontSee('Video baru')->assertDontSee('Belum ada topik');
        // A topic that does not exist shows everything.
        $this->get('/belajar/video?topik=ngawur')->assertOk()->assertSee('Video baru')->assertSee('Video lama');
    }

    public function test_the_page_says_so_when_there_are_no_videos(): void
    {
        $this->get('/belajar/video')->assertOk()->assertSee('Belum ada video');
    }

    public function test_the_start_page_shows_the_newest_four(): void
    {
        foreach (range(1, 5) as $i) {
            $this->video("v{$i}xx", "Video nomor {$i}", at: "2026-12-0{$i} 10:00:00");
        }

        $this->get('/belajar')->assertOk()->assertSee('Video nomor 5')->assertSee('Video nomor 2')->assertDontSee('Video nomor 1');
    }

    public function test_only_the_admin_reaches_the_video_admin(): void
    {
        $this->get('/admin/video')->assertRedirect(route('admin.login'));
        $this->post('/admin/video/ambil')->assertRedirect(route('admin.login'));
        $video = $this->video('aaa111', 'Satu');
        $this->patch("/admin/video/{$video->id}", ['topic' => 'laning'])->assertRedirect(route('admin.login'));
        $this->assertNull($video->fresh()->topic);
    }

    public function test_the_admin_gives_a_topic_hides_and_shows_a_video(): void
    {
        $admin = Admin::create(['username' => 'boss', 'password' => 'a-long-test-password-1']);
        $video = $this->video('aaa111', 'Satu');

        $this->actingAs($admin, 'admin')->get('/admin/video')->assertOk()->assertSee('Satu')->assertSee('1 belum punya topik');

        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['topic' => 'macro'])->assertSessionHasNoErrors();
        $this->assertSame('macro', $video->fresh()->topic);
        $this->assertFalse($video->fresh()->hidden);

        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['hidden' => 1]);
        $this->assertTrue($video->fresh()->hidden);
        $this->assertSame('macro', $video->fresh()->topic);
        $this->get('/belajar/video')->assertDontSee('Satu');

        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['hidden' => 0]);
        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['topic' => '']);
        $this->assertNull($video->fresh()->topic);
        $this->assertFalse($video->fresh()->hidden);

        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['topic' => 'tidak-ada'])->assertSessionHasErrors('topic');
        $this->assertNull($video->fresh()->topic);
    }

    public function test_the_admin_can_fetch_new_videos_by_hand(): void
    {
        $admin = Admin::create(['username' => 'boss', 'password' => 'a-long-test-password-1']);
        $this->fakeFeed($this->feed(['aaa111', 'Baru #x', '2026-12-09T03:00:09+00:00']));

        $this->actingAs($admin, 'admin')->post('/admin/video/ambil')->assertRedirect(route('admin.videos'))->assertSessionHas('status', '1 video baru diambil.');

        $this->fakeFeed('', 503);
        $this->actingAs($admin, 'admin')->post('/admin/video/ambil')->assertSessionHasErrors('sync');
    }
}
