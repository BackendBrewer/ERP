<?php

namespace Tests\Feature;

use App\Services\DeliverWhatsAppTest;
use App\Services\WhatsAppCloudApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhatsAppCloudApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://graph.facebook.com/v27.0/555000000001/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whatsapp' => [
            'version' => 'v27.0',
            'phone_number_id' => '555000000001',
            'token' => 'fake-token',
            'test_recipient' => '15550100123',
            'test_template' => 'hello_world',
            'test_language' => 'en_US',
        ]]);

        Http::preventStrayRequests();
    }

    public function test_default_command_and_declined_send_never_contact_meta(): void
    {
        Http::fake();
        $this->artisan('whatsapp:test')->expectsOutputToContain('No message sent.')->assertSuccessful();
        $this->artisan('whatsapp:test', ['--send' => true])
            ->expectsConfirmation('Send one approved test template to your opted-in test number ending in 0123?', 'no')
            ->assertFailed();
        Http::assertNothingSent();
    }

    public function test_confirmed_test_posts_only_the_approved_template_to_the_configured_number(): void
    {
        Http::fake([self::URL => Http::response(['messages' => [['id' => 'wamid.fake']]])]);
        $this->artisan('whatsapp:test', ['--send' => true])
            ->expectsConfirmation('Send one approved test template to your opted-in test number ending in 0123?', 'yes')
            ->expectsOutput('Accepted by Meta. Delivery is not verified.')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::URL && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer fake-token')
            && $request['to'] === '15550100123' && $request['type'] === 'template'
            && $request['template'] === ['name' => 'hello_world', 'language' => ['code' => 'en_US']]);
    }

    public function test_confirmed_queue_stores_one_job_without_contacting_meta_or_storing_credentials(): void
    {
        Http::fake();
        $this->artisan('whatsapp:test', ['--queue' => true])
            ->expectsConfirmation('Send one approved test template to your opted-in test number ending in 0123?', 'yes')
            ->expectsOutput('One WhatsApp test queued. Nothing sent by this command.')
            ->assertSuccessful();

        $this->assertDatabaseCount('jobs', 1);
        $row = DB::table('jobs')->first();
        $this->assertSame(DeliverWhatsAppTest::QUEUE, $row->queue);
        $this->assertStringNotContainsString('15550100123', $row->payload);
        $this->assertStringNotContainsString('fake-token', $row->payload);
        Http::assertNothingSent();
    }

    public function test_queued_attempts_are_spaced_and_replayed_jobs_do_not_resend(): void
    {
        Http::fake([self::URL => Http::response(['messages' => [['id' => 'wamid.fake']]])]);
        $api = app(WhatsAppCloudApi::class);
        $first = (new DeliverWhatsAppTest($api->testSettingsFingerprint()))->withFakeQueueInteractions();
        $second = (new DeliverWhatsAppTest($api->testSettingsFingerprint()))->withFakeQueueInteractions();
        $first->handle($api);
        $second->handle($api);
        $second->assertReleased(DeliverWhatsAppTest::INTERVAL_SECONDS);
        Http::assertSentCount(1);

        $this->travel(DeliverWhatsAppTest::INTERVAL_SECONDS + 1)->seconds();
        $first->handle($api);
        $second->handle($api);
        Http::assertSentCount(2);

        $third = new DeliverWhatsAppTest($api->testSettingsFingerprint());
        config(['services.whatsapp.test_recipient' => '15550100456']);
        $third->handle($api);
        Http::assertSentCount(2);
    }

    public function test_queue_pauses_on_meta_rate_limit_and_does_not_retry_the_attempt(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['code' => 130429]], 400)]);
        $api = app(WhatsAppCloudApi::class);
        $first = (new DeliverWhatsAppTest($api->testSettingsFingerprint()))->withFakeQueueInteractions();
        $second = (new DeliverWhatsAppTest($api->testSettingsFingerprint()))->withFakeQueueInteractions();
        $first->handle($api);
        $this->travel(30)->seconds();
        $first->handle($api);
        $second->handle($api);
        $second->assertReleased(DeliverWhatsAppTest::INTERVAL_SECONDS);
        Http::assertSentCount(1);
    }

    public function test_timeout_is_unknown_and_is_not_retried(): void
    {
        Http::fake([self::URL => Http::response([], 503)]);
        $this->assertSame('unknown', app(WhatsAppCloudApi::class)->testTemplate());
        Http::assertSentCount(1);
    }

    public function test_missing_configuration_or_production_never_sends(): void
    {
        Http::fake();
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertSame('disabled', app(WhatsAppCloudApi::class)->testTemplate());
        $this->artisan('whatsapp:test')->assertFailed();

        $this->app->detectEnvironment(fn () => 'testing');
        config(['services.whatsapp.version' => 'https://elsewhere.invalid']);
        $this->assertSame('disabled', app(WhatsAppCloudApi::class)->testTemplate());
        Http::assertNothingSent();
    }
}
