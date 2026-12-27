<?php

namespace Tests\Feature;

use App\Models\AdHandoff;
use App\Models\Payment;
use App\Models\Payout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecisionAndPayTest extends TestCase
{
    use RefreshDatabase;

    private function decide($video, string $answer)
    {
        return $this->actingAs($this->user())->post("/videos/{$video->id}/decision", ['answer' => $answer]);
    }

    public function test_yes_sends_the_video_to_meta_and_books_the_pay_once(): void
    {
        $video = $this->topVideo();

        $this->decide($video, 'yes')->assertSessionHas('status');
        $this->decide($video, 'yes')->assertSessionHas('error');

        $this->assertSame('new', AdHandoff::sole()->status);
        $this->assertSame(15000, Payout::sole()->amount_cents);
        $this->actingAs($this->user('meta'))->get('/meta')->assertOk()->assertSee($video->title);
        $this->actingAs($this->user('pay'))->get('/pay')->assertOk()->assertSee('$150 owed to 1 creator');
    }

    public function test_no_books_nothing(): void
    {
        $this->decide($this->topVideo(), 'no')->assertSessionHas('status');

        $this->assertSame(0, AdHandoff::count() + Payout::count());
    }

    public function test_a_video_below_the_cut_cannot_be_approved(): void
    {
        $low = $this->measured($this->creator(), 600);
        $this->topVideo();

        $this->decide($low, 'yes')->assertSessionHas('error');
        $this->assertSame(0, Payout::count());
    }

    public function test_yes_can_be_undone_until_ads_start(): void
    {
        $video = $this->topVideo();
        $this->decide($video, 'yes');
        $this->delete("/videos/{$video->id}/decision")->assertSessionHas('status');
        $this->assertNull($video->refresh()->decision);
        $this->assertSame(0, AdHandoff::count() + Payout::count());

        $this->decide($video, 'yes');
        $this->post('/meta/'.AdHandoff::sole()->id.'/start', ['campaign' => 'June'])->assertSessionHas('status');
        $this->delete("/videos/{$video->id}/decision")->assertSessionHas('error');
        $this->assertSame('yes', $video->refresh()->decision);
        $this->assertSame(1, Payout::count());
    }

    public function test_a_paid_yes_cannot_be_undone(): void
    {
        $video = $this->topVideo();
        $this->decide($video, 'yes');
        $this->post('/pay', ['payouts' => [(string) Payout::sole()->id], 'reference' => 'B1'])->assertSessionHas('status');

        $this->delete("/videos/{$video->id}/decision")->assertSessionHas('error');
        $this->assertSame(1, AdHandoff::count());
        $this->assertSame('yes', $video->refresh()->decision);
    }

    public function test_two_videos_from_one_creator_become_one_payment_and_never_two(): void
    {
        $creator = $this->creator();
        $videos = array_map(fn ($v) => $this->measured($creator, $v), [9000, 9500, 1000, 1100, 1200, 1300]);
        $this->rankWeek();
        $this->decide($videos[0], 'yes');
        $this->decide($videos[1], 'yes');
        $ids = Payout::pluck('id')->implode(',');

        $this->actingAs($this->user('pay'))->post('/pay', ['payouts' => [$ids], 'reference' => 'B1'])->assertSessionHas('status');
        $this->post('/pay', ['payouts' => [$ids], 'reference' => 'B2'])->assertSessionHas('error');

        $this->assertSame(30000, Payment::sole()->amount_cents);
    }

    public function test_nobody_is_marked_paid_without_payment_details(): void
    {
        $this->decide($this->topVideo(['pay_to' => null]), 'yes');

        $this->post('/pay', ['payouts' => [(string) Payout::sole()->id], 'reference' => 'B1'])->assertSessionHas('error');
        $this->assertSame(0, Payment::count());
    }

    public function test_a_new_fee_does_not_change_old_pay(): void
    {
        $video = $this->topVideo();
        $this->decide($video, 'yes');
        $this->put("/creators/{$video->creator_id}", ['pay_to' => 'Bank 1234', 'fee' => '99.50'])->assertSessionHas('status');

        $this->assertSame(9950, $video->creator->refresh()->fee_cents);
        $this->assertSame(15000, Payout::sole()->amount_cents);
    }

    public function test_the_bank_list_cannot_carry_a_formula(): void
    {
        $this->decide($this->topVideo(['name' => '=1+1']), 'yes');

        $csv = $this->get('/pay/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('150.00', $csv);
    }

    public function test_each_team_only_sees_its_own_pages(): void
    {
        $this->get('/review')->assertRedirect('/login');
        $this->actingAs($this->user('meta'))->get('/review')->assertForbidden();
        $this->get('/pay')->assertForbidden();
        $this->actingAs($this->user('pay'))->get('/meta')->assertForbidden();
        $this->post('/videos/'.$this->topVideo()->id.'/decision', ['answer' => 'yes'])->assertForbidden();
    }
}
