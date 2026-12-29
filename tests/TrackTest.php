<?php

declare(strict_types=1);

namespace Nevue\Laravel\Tests;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Nevue\Laravel\Facades\Nevue;
use Nevue\Laravel\SendEvent;

final class TrackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function visit(callable $action, string $path = '/register?token=secret'): void
    {
        Route::post('/register', function () use ($action) {
            $action();
            Http::assertNothingSent(); // Not before the response.

            return 'ok';
        });

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->withHeader('User-Agent', 'Mozilla/5.0 Test')
            ->post('https://shop.test'.$path)
            ->assertOk();
    }

    public function test_an_event_of_the_visitor_goes_out_after_the_response(): void
    {
        Http::fake(['*' => Http::response(['accepted' => 1], 202)]);

        $this->visit(fn () => Nevue::track('Signup', ['plan' => 'pro']));

        Http::assertSentCount(1);
        Http::assertSent(function (Request $sent) {
            $this->assertSame('https://api.nevue.io/api/v1/events', $sent->url());
            $this->assertSame('Bearer nvk_test', $sent->header('Authorization')[0]);
            $this->assertSame('https://shop.test/register', $sent['url']);
            $this->assertSame(self::SITE, $sent['site_id']);
            $this->assertSame('Signup', $sent['name']);
            $this->assertSame(['plan' => 'pro'], $sent['properties']);
            $this->assertSame('203.0.113.7', $sent['ip']);
            $this->assertSame('Mozilla/5.0 Test', $sent['user_agent']);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $sent['event_id']);
            $this->assertSame([], array_diff(array_keys($sent->data()), ['site_id', 'name', 'url', 'event_id', 'properties', 'ip', 'user_agent']));

            return true;
        });
    }

    public function test_a_refund_from_a_webhook_says_nothing_about_the_caller(): void
    {
        Http::fake(['*' => Http::response(['accepted' => 1], 202)]);

        $this->visit(fn () => Nevue::track('Refund', order: 're_9', revenue: '-49.90', currency: 'eur', url: 'https://shop.test/', visitor: false));

        Http::assertSent(function (Request $sent) {
            $this->assertSame(['site_id' => self::SITE, 'name' => 'Refund', 'url' => 'https://shop.test/', 'order_id' => 're_9', 'revenue' => ['amount' => '-49.90', 'currency' => 'EUR']], $sent->data());

            return true;
        });
    }

    public function test_a_command_or_job_sends_at_once_and_has_no_visitor(): void
    {
        Http::fake(['*' => Http::response(['accepted' => 1], 202)]);

        Nevue::track('Renewal', order: 7, revenue: 0.1 + 0.2);

        Http::assertSent(function (Request $sent) {
            $this->assertSame(['site_id' => self::SITE, 'name' => 'Renewal', 'url' => 'https://shop.test', 'order_id' => 7, 'revenue' => ['amount' => '0.3', 'currency' => 'USD']], $sent->data());

            return true;
        });
    }

    public function test_nothing_is_sent_without_a_key_or_a_site(): void
    {
        Http::fake();

        config()->set('nevue.key', null);
        Nevue::track('Signup');
        config()->set(['nevue.key' => 'nvk_test', 'nevue.site' => '']);
        Nevue::track('Signup');

        Http::assertNothingSent();
    }

    public function test_the_app_goes_on_when_nevue_does_not_answer(): void
    {
        Http::fake(fn () => throw new ConnectionException('no answer'));

        $this->visit(fn () => Nevue::track('Signup'));
        Nevue::track('Renewal');

        $this->addToAssertionCount(1);
    }

    public function test_a_refusal_is_written_to_the_log_and_not_tried_again(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'hostname_not_allowed']], 403)]);
        Log::spy();

        (new SendEvent(['name' => 'Signup']))->handle();

        Log::shouldHaveReceived('warning')->once()->with('Nevue refused an event.', ['event' => 'Signup', 'status' => 403, 'answer' => 'hostname_not_allowed']);
    }

    public function test_an_overload_is_tried_again_by_the_queue(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'overloaded']], 503)]);

        $this->expectException(RequestException::class);

        (new SendEvent(['name' => 'Signup']))->handle();
    }

    public function test_the_queue_takes_the_event_with_its_time(): void
    {
        Queue::fake();
        Http::fake(['*' => Http::response(['accepted' => 1], 202)]);
        config()->set('nevue.queue', true);

        $this->visit(fn () => Nevue::track('Signup'));

        Http::assertNothingSent();
        Queue::assertPushed(SendEvent::class, function (SendEvent $job) {
            $job->handle();

            return true;
        });
        Http::assertSent(fn (Request $sent) => abs(strtotime($sent['timestamp']) - time()) < 5 && $sent['ip'] === '203.0.113.7');
    }
}
