<?php

namespace Tests\Feature;

use App\Mail\LoginLinkEmail;
use App\Models\JobListing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ProConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_application_access_is_limited_to_eligible_listings_and_the_assigned_group(): void
    {
        config(['jobs.free_application_test_percentage' => 100]);
        $job = $this->job();
        $apply = route('jobs.apply', $job->id);

        $this->get($apply)->assertForbidden();
        $this->get(route('jobs.show', $job->id))
            ->assertSee('Example Employer Ltd')->assertSee('Free application')->assertSee($apply)
            ->assertSessionHas('pro_conversion.variant', 'free');
        $this->get($apply)->assertRedirect($job->source_url);
        $this->assertDatabaseHas('pro_conversion_events', ['event' => 'experiment_click', 'variant' => 'free']);

        $this->withSession(['pro_conversion.variant' => 'control'])
            ->get(route('jobs.show', $job->id))->assertDontSee('Example Employer Ltd')->assertDontSee($apply);
        $this->get($apply)->assertForbidden();

        $this->withSession(['pro_conversion.variant' => 'free']);
        $job->update(['origin' => 'employer']);
        $this->get($apply)->assertForbidden();
        $job->update(['origin' => 'manual', 'posted_at' => now()->subDays(8)]);
        $this->get($apply)->assertForbidden();
        $job->update(['posted_at' => now()->subDay()]);
        config(['jobs.free_application_test_percentage' => 0]);
        $this->get($apply)->assertForbidden();
    }

    public function test_guest_checkout_returns_after_email_sign_in_and_confirmed_mpesa_payment_grants_pro(): void
    {
        config([
            'jobs.free_application_test_percentage' => 100,
            'payments.default' => 'mpesa',
            'payments.mpesa.consumer_key' => 'test-key',
            'payments.mpesa.consumer_secret' => 'test-secret',
            'payments.mpesa.shortcode' => '174379',
            'payments.mpesa.passkey' => 'test-passkey',
            'payments.mpesa.environment' => 'sandbox',
            'payments.mpesa.callback_secret' => 'test-callback-secret',
            'payments.mpesa.callback_url' => url('/webhooks/mpesa/callback/test-callback-secret'),
        ]);
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            'sandbox.safaricom.co.ke/oauth/*' => Http::response(['access_token' => 'test-token']),
            'sandbox.safaricom.co.ke/mpesa/*' => Http::response([
                'ResponseCode' => '0',
                'CheckoutRequestID' => 'test-checkout',
            ]),
        ]);
        $user = User::factory()->create();
        $job = $this->job();
        $this->get(route('jobs.show', $job->id))->assertOk();
        $pricing = '/pricing?plan=pro&checkout=1';
        Livewire::test('subscribe-button')->call('promptCheckout')
            ->assertRedirect('/account?'.http_build_query(['next' => $pricing]));
        $account = $this->get('/account?'.http_build_query(['next' => $pricing]));
        Livewire::test('auth-forms', ['redirectTo' => $account->viewData('redirectTo')])
            ->set('email', $user->email)->call('submit')->assertSet('sentTo', $user->email);
        $this->get(Mail::sent(LoginLinkEmail::class)->sole()->url)->assertRedirect($pricing);
        $this->get($pricing)->assertOk()->assertSee('Pay KES 250 with M-Pesa');

        $checkout = Livewire::test('subscribe-button', ['openCheckout' => true])
            ->set('phone', '0712345678')->call('subscribe')->assertSee('Check your phone');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/processrequest')
            && $request['Amount'] === 250 && $request['PhoneNumber'] === '254712345678');
        $this->assertDatabaseHas('payments', ['external_reference' => 'test-checkout', 'status' => 'pending']);
        $this->assertFalse($user->fresh()->hasActiveAccess());

        $this->postJson('/webhooks/mpesa/callback/test-callback-secret', ['Body' => ['stkCallback' => [
            'CheckoutRequestID' => 'test-checkout', 'ResultCode' => 0,
        ]]])->assertOk();

        $checkout->call('checkPaymentStatus')->assertRedirect('/account#search-plan');
        $this->assertTrue($user->fresh()->hasActiveAccess());
        $this->assertSame('free', Payment::sole()->payload['conversion_variant']);
        $this->assertDatabaseHas('pro_conversion_events', ['event' => 'checkout_start', 'variant' => 'free']);
        $this->artisan('pro:conversion-report')->expectsTable(
            ['Group', 'Exposed visitors', 'Application clickers', 'Click rate', 'Paid visitors', 'Paid rate'],
            [['control', 0, 0, '—', 0, '—'], ['free', 1, 0, '0.00%', 1, '100.00%']],
        )->assertSuccessful();
    }

    private function job(): JobListing
    {
        return JobListing::create([
            'id' => 'free-test-role', 'origin' => 'manual', 'tier' => 'basic',
            'title' => 'Remote Support Specialist', 'company' => 'Example Employer Ltd',
            'location' => 'Worldwide', 'remote_type' => 'Remote', 'description' => 'Customer support role.',
            'source_id' => 'free-test-role', 'source_name' => 'Manual',
            'source_url' => 'https://jobs.lever.co/example/remote-support/apply',
            'posted_at' => now()->subDay(), 'kenya_friendly' => true, 'kenya_score' => 95,
            'tags' => [], 'kenya_reasons' => [], 'audience_segments' => [],
        ]);
    }
}
