<?php

declare(strict_types=1);

namespace Nevue\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Nevue
{
    public const SERVICE = 'https://api.nevue.io';

    public function __construct(
        private readonly Application $app,
        private readonly Repository $config,
    ) {}

    /**
     * Sends an event from your server. It never throws and never holds up the response.
     *
     * @param  array<string, string|int|float|bool>  $properties  What describes the event, such as a plan. No personal data.
     * @param  string|int|null  $order  The number of the order, booking or sign-up. The same number counts once.
     * @param  string|int|float|null  $revenue  The amount in whole units, such as "49.90". Below zero it is a refund.
     * @param  bool  $visitor  False when the caller is not your visitor, as in a webhook.
     */
    public function track(
        string $name,
        array $properties = [],
        string|int|null $order = null,
        string|int|float|null $revenue = null,
        ?string $currency = null,
        ?string $url = null,
        bool $visitor = true,
    ): void {
        if (! $this->config->get('nevue.site') || ! $this->config->get('nevue.key')) {
            return;
        }

        $request = $this->webRequest();

        $event = [
            'site_id' => $this->config->get('nevue.site'),
            'name' => $name,
            // Without the query string: it can hold tokens and addresses.
            'url' => $url ?? $request?->url() ?? $this->config->get('app.url'),
        ];

        if ($order !== null) {
            $event['order_id'] = $order;
        } else {
            // Lets the same event be sent again without counting twice.
            $event['event_id'] = (string) Str::uuid();
        }

        if ($properties !== []) {
            $event['properties'] = $properties;
        }

        if ($revenue !== null) {
            $event['revenue'] = [
                'amount' => (string) $revenue,
                'currency' => strtoupper($currency ?? $this->config->get('nevue.currency')),
            ];
        }

        if ($visitor && $request?->ip() && $request->userAgent()) {
            $event['ip'] = $request->ip();
            $event['user_agent'] = Str::limit($request->userAgent(), 1024, '');
        }

        $this->send($event, $request !== null);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function send(array $event, bool $hasResponse): void
    {
        if ($this->config->get('nevue.queue')) {
            SendEvent::dispatch($event + ['timestamp' => now()->toIso8601String()]);

            return;
        }

        $send = function () use ($event): void {
            rescue(fn () => (new SendEvent($event))->handle());
        };

        // A command or a job has no response to wait for.
        $hasResponse ? $this->app->terminating($send) : $send();
    }

    /**
     * The request of a page or form. Commands and jobs have a made-up one, without a route.
     */
    private function webRequest(): ?Request
    {
        $request = $this->app->make('request');

        return $request instanceof Request && $request->route() !== null ? $request : null;
    }
}
