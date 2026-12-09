<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Video;
use App\Services\Youtube\YoutubeFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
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

        $this->actingAs($admin, 'admin')->get('/admin/video')->assertOk()->assertSee('Satu')->assertSee('1 perlu dicek');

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

    public function test_a_new_video_gets_a_topic_guessed_from_its_title(): void
    {
        $this->fakeFeed($this->feed(
            ['a1', 'Apasih Crash dan Bouce Wave? #lol', '2026-12-05T03:00:00+00:00'],
            ['a2', 'Dimana Sih Deep Ward di Taroh?', '2026-12-04T03:00:00+00:00'],
            ['a3', 'Dragon Dulu Ato Gank Bot Lane dulu?', '2026-12-03T03:00:00+00:00'],
            ['a4', 'Rotasi ADC ke MID Lane', '2026-12-02T03:00:00+00:00'],
            ['a5', 'Apa SIh Freeze Lane Itu?', '2026-12-01T03:00:00+00:00'],
            ['a6', 'Apa Sih Split Push itu?', '2026-11-30T03:00:00+00:00'],
            ['a7', 'Skin Nambah Skill??', '2026-11-29T03:00:00+00:00'],
            ['a8', 'Catat Flash Musuh', '2026-11-28T03:00:00+00:00'],
        ));

        $this->artisan('videos:sync')->assertSuccessful();

        $topics = Video::pluck('topic', 'video_id')->all();
        $this->assertSame(['a1' => 'wave', 'a2' => 'vision', 'a3' => 'jungle', 'a4' => 'macro', 'a5' => 'laning', 'a6' => 'macro', 'a7' => 'item', 'a8' => null], $topics);
        // Only a topic that was guessed is marked as such.
        $this->assertSame(7, Video::where('topic_guessed', true)->count());
        $this->assertFalse(Video::where('video_id', 'a8')->value('topic_guessed'));
    }

    public function test_the_admin_confirms_a_guess_by_sending_the_topic_again(): void
    {
        $admin = Admin::create(['username' => 'boss', 'password' => 'a-long-test-password-1']);
        $video = $this->video('aaa111', 'Satu', 'wave');
        $video->update(['topic_guessed' => true]);

        $this->actingAs($admin, 'admin')->get('/admin/video')->assertOk()->assertSee('Tebakan, benar?')->assertSee('1 perlu dicek');

        $this->actingAs($admin, 'admin')->patch("/admin/video/{$video->id}", ['topic' => 'wave']);

        $this->assertFalse($video->fresh()->topic_guessed);
        $this->actingAs($admin, 'admin')->get('/admin/video')->assertDontSee('Tebakan, benar?')->assertSee('0 perlu dicek');
    }

    private function webhook(): void
    {
        config(['services.discord.webhook_url' => 'https://discord.com/api/webhooks/123456/abc-def', 'app.url' => 'https://achylstic.online']);
        URL::forceRootUrl('https://achylstic.online');
    }

    public function test_a_fresh_video_is_announced_once_with_its_thumbnail_and_the_site_link(): void
    {
        $this->webhook();
        $this->fakeFeed($this->feed(['fresh11', 'Kapan Sih Kita Harus Recall? #lol', now()->subHours(2)->toIso8601String()]));
        Http::fake(['discord.com/*' => Http::response('', 204)]);

        $this->artisan('videos:sync')->expectsOutputToContain('Diumumkan ke Discord: 1')->assertSuccessful();
        // The second sync has nothing new to say.
        $this->artisan('videos:sync')->doesntExpectOutputToContain('Diumumkan')->assertSuccessful();

        Http::assertSentCount(3);
        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'discord.com')) {
                return false;
            }

            $embed = $request['embeds'][0];

            return $embed['title'] === '🎬 Video guide baru!'
                && str_contains($embed['description'], 'Kapan Sih Kita Harus Recall?')
                && str_contains($embed['description'], 'achylstic.online/belajar/video')
                && str_contains($embed['description'], 'youtube.com/shorts/fresh11')
                && $embed['image']['url'] === 'https://i.ytimg.com/vi/fresh11/hqdefault.jpg'
                && ! str_contains($embed['description'], '#lol');
        });
        $this->assertNotNull(Video::sole()->announced_at);
    }

    public function test_old_videos_are_marked_but_not_announced(): void
    {
        $this->webhook();
        $this->fakeFeed($this->feed(['old1111', 'Video lama', now()->subDays(20)->toIso8601String()]));
        Http::fake(['discord.com/*' => Http::response('', 204)]);

        $this->artisan('videos:sync')->doesntExpectOutputToContain('Diumumkan')->assertSuccessful();

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'discord.com'));
        $this->assertNotNull(Video::sole()->announced_at);
    }

    public function test_a_failed_announcement_is_tried_again_and_a_missing_webhook_announces_nothing(): void
    {
        $this->fakeFeed($this->feed(['fresh22', 'Baru', now()->subHour()->toIso8601String()]));

        // No webhook: nothing is sent and the video stays pending.
        $this->artisan('videos:sync')->assertSuccessful();
        $this->assertNull(Video::sole()->announced_at);

        $this->webhook();
        // Discord refuses the first time and accepts the second.
        Http::fake(['discord.com/*' => Http::sequence()->push('', 400)->push('', 204)]);
        $this->artisan('videos:sync')->assertSuccessful();
        $this->assertNull(Video::sole()->announced_at);

        $this->artisan('videos:sync')->expectsOutputToContain('Diumumkan ke Discord: 1')->assertSuccessful();
        $this->assertNotNull(Video::sole()->announced_at);
    }

    public function test_the_panduan_page_links_a_term_to_the_videos_that_explain_it(): void
    {
        $this->video('wave111', 'Apasih Crash dan Bouce Wave?');
        $this->video('frz2222', 'Apa SIh Freeze Lane Itu?');
        $this->video('hid3333', 'Freeze versi tersembunyi', hidden: true);

        $page = $this->get('/belajar/panduan')->assertOk()
            // The Wave card gets the video with "wave" in its title, the Freeze card the one with "freeze".
            ->assertSee('Apasih Crash dan Bouce Wave?')
            ->assertSee('Apa SIh Freeze Lane Itu?')
            ->assertDontSee('Freeze versi tersembunyi')
            ->assertSee('video=wave111', false)
            ->assertSee('video=frz2222', false);

        // A term nobody made a video about shows no link.
        $page->assertDontSee('video=hid3333', false);
    }

    public function test_the_panduan_page_works_without_any_video(): void
    {
        $this->get('/belajar/panduan')->assertOk()->assertDontSee('video=', false);
    }

    public function test_a_video_link_opens_that_video_in_the_player_and_an_unknown_one_is_ignored(): void
    {
        $this->video('open111', 'Video yang dibuka');
        $this->video('hid4444', 'Tersembunyi', hidden: true);

        $this->get('/belajar/video?video=open111')->assertOk()->assertSee('x-data="{ playing: JSON.parse(', false)->assertSee('open111', false);
        $this->get('/belajar/video?video=hid4444')->assertOk()->assertSee('x-data="{ playing: null }"', false);
        $this->get('/belajar/video?video=ngawur')->assertOk()->assertSee('x-data="{ playing: null }"', false);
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
