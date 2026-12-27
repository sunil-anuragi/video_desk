<?php

namespace Tests\Feature;

use App\Channel\ChannelError;
use App\Channel\DumpingChannel;
use App\Models\AdHandoff;
use App\Models\Creator;
use App\Models\Payout;
use App\Models\User;
use App\Models\Video;
use App\Models\Week;
use App\Services\Clock;
use App\Services\DemoWorld;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WholeJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_video_goes_from_send_page_to_paid(): void
    {
        Storage::fake();
        app(DemoWorld::class)->reset(creators: 20, pastWeeks: 2);
        $creator = $this->creator();

        // 1 to 3: sent, saved and posted.
        $clip = new UploadedFile(public_path('samples/coffee.mp4'), 'clip.mp4', null, null, true);
        $this->post("/send/{$creator->send_token}", ['title' => 'My best one', 'file' => $clip])->assertSessionHasNoErrors()->assertRedirect();
        $video = Video::where('title', 'My best one')->sole();
        $this->assertSame([$creator->id, 'posted'], [$video->creator_id, $video->post_status]);
        Storage::assertExists($video->file_path);
        $this->get("/videos/{$video->id}/file")->assertRedirect('/login');

        // 4 and 5: measured, ranked, shown.
        $this->actingAs(User::where('role', 'admin')->sole());
        $this->get("/videos/{$video->id}/file")->assertOk();
        $this->put("/videos/{$video->id}/numbers", ['views' => 9000000, 'hold_rate' => 80, 'engagements' => 900000])->assertSessionHas('status');
        $this->post('/demo/skip-week')->assertRedirect('/review');
        $this->get('/review')->assertOk()->assertSee('Number 1 of')->assertSee('My best one');

        // 6 and 7: yes, ads, pay.
        $this->post("/videos/{$video->id}/decision", ['answer' => 'yes']);
        $this->post('/meta/'.AdHandoff::where('video_id', $video->id)->value('id').'/start', ['campaign' => 'Launch']);
        $this->post('/pay', ['payouts' => [(string) Payout::where('video_id', $video->id)->value('id')], 'reference' => 'BANK-1']);
        $this->assertSame('paid', $video->refresh()->stage());
        $this->get("/videos/{$video->id}")->assertOk()->assertSee('BANK-1')->assertSee('Launch');
        $this->get("/send/{$creator->send_token}")->assertOk()->assertSee('Paid $150');
    }

    public function test_every_page_opens_on_demo_data(): void
    {
        app(DemoWorld::class)->reset(creators: 30, pastWeeks: 3);
        $this->assertSame(3, Week::count());
        $this->actingAs(User::where('role', 'admin')->sole());
        $current = Video::max('week_start');

        foreach (['/review', "/review?week=$current", '/review?show=yes', '/review?show=all', '/videos', '/videos?q=coffee&week='.$current, '/creators', '/creators/1', '/meta', '/meta?show=running', '/meta?show=done', '/pay', '/pay?show=paid'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (array_keys(Video::STAGES) as $stage) {
            $this->get("/videos?stage=$stage")->assertOk();
            if ($id = Video::query()->inStage($stage)->value('id')) {
                $this->get("/videos/$id")->assertOk();
                $this->assertSame($stage, Video::find($id)->stage());
            }
        }
    }

    public function test_a_failed_post_is_kept_and_can_be_retried_into_a_later_week(): void
    {
        $this->goTo('2026-06-05 10:00');
        $this->app->bind(DumpingChannel::class, fn () => new class implements DumpingChannel
        {
            public function post(Video $video): string
            {
                return $video->post_attempts === 0 ? throw new ChannelError('Down.') : 'ok-1';
            }

            public function numbers(Video $video, $asOf): ?array
            {
                return null;
            }
        });
        $creator = $this->creator();
        $this->post("/send/{$creator->send_token}", ['title' => 'Late', 'link' => 'https://example.com/v'])->assertSessionHas('status');
        $video = Video::sole();
        $this->assertSame(['failed', null], [$video->post_status, $video->week_start]);

        $this->goTo('2026-06-09 10:00');
        $this->actingAs($this->user())->post("/videos/{$video->id}/retry")->assertSessionHas('status');
        $this->assertSame(['posted', '2026-06-08'], [$video->refresh()->post_status, $video->week_start]);
        $this->assertSame('2026-06-09', app(Clock::class)->now()->toDateString());
    }

    public function test_a_creator_can_watch_only_their_own_upload(): void
    {
        Storage::fake();
        [$creator, $other] = [$this->creator(), $this->creator()];
        $page = "/send/{$creator->send_token}";

        $clip = new UploadedFile(public_path('samples/coffee.mp4'), 'clip.mp4', null, null, true);
        $this->post($page, ['title' => 'Mine', 'file' => $clip])->assertSessionHasNoErrors();
        $id = Video::sole()->id;
        $this->get($page)->assertOk()->assertSee("$page/videos/$id");
        $this->get("$page/videos/$id")->assertOk();
        $this->get("/send/{$other->send_token}/videos/$id")->assertNotFound();
    }

    public function test_a_new_creator_signs_up_sends_a_video_and_reaches_the_top_20_percent(): void
    {
        app(DemoWorld::class)->reset(creators: 20, pastWeeks: 2);
        $this->get('/login')->assertOk()->assertSee('I am a creator');
        $this->get('/join')->assertOk();
        $form = ['name' => 'New Person', 'email' => 'New@test.example', 'password' => 'long-enough'];
        $this->post('/join', $form)->assertSessionHasNoErrors();
        $creator = Creator::where('email', 'new@test.example')->sole();
        $page = "/send/{$creator->send_token}";

        $this->post('/join', $form)->assertSessionHasErrors('email');
        $this->post('/join', ['email' => 'desk@example.com'] + $form)->assertSessionHasErrors('email');
        $this->post('/join/login', ['login_email' => 'new@test.example', 'login_password' => 'wrong'])->assertSessionHasErrors('login_email');
        $this->post('/join/login', ['login_email' => Creator::first()->email, 'login_password' => 'x'])->assertSessionHasErrors('login_email');
        $this->post('/join/login', ['login_email' => 'new@test.example', 'login_password' => 'long-enough'])->assertRedirect($page);

        $this->post($page, ['title' => 'My ad', 'link' => 'https://example.com/v'])->assertSessionHasNoErrors();
        $video = $creator->videos()->sole();
        $this->actingAs(User::where('role', 'admin')->sole());
        $this->put("/videos/{$video->id}/numbers", ['views' => 9000000, 'hold_rate' => 80, 'engagements' => 900000]);
        $this->post('/demo/skip-week');

        $this->assertSame(1, $creator->videos()->count(), 'No made-up videos for a real creator.');
        $this->assertTrue($video->refresh()->is_top);
        $this->get($page)->assertSee('In the top 20%');
        $this->get('/review')->assertSee('My ad');
    }

    public function test_bad_sends_are_refused(): void
    {
        $url = '/send/'.$this->creator()->send_token;

        $this->post($url, ['title' => 'Nothing attached'])->assertSessionHasErrors('file');
        $this->post($url, ['title' => 'Script', 'link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
        $this->post($url, ['title' => 'Not a video', 'file' => UploadedFile::fake()->createWithContent('a.mp4', '<?php echo 1;')])->assertSessionHasErrors('file');
        $this->get('/send/wrong')->assertNotFound();
        $this->assertSame(0, Video::count());
    }
}
