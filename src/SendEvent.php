<?php

declare(strict_types=1);

namespace Nevue\Laravel;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class SendEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 1800];

    /**
     * @param  array<string, mixed>  $event
     */
    public function __construct(private readonly array $event) {}

    public function handle(): void
    {
        $answer = Http::withToken(config('nevue.key'))
            ->connectTimeout(3)
            ->timeout(5)
            ->acceptJson()
            ->asJson()
            ->post(rtrim(config('nevue.service', Nevue::SERVICE), '/').'/api/v1/events', $this->event);

        if ($this->canTryAgain($answer)) {
            $answer->throw();
        }

        if ($answer->failed()) {
            // Sending the same thing again would not help.
            Log::warning('Nevue refused an event.', [
                'event' => $this->event['name'],
                'status' => $answer->status(),
                'answer' => $answer->json('error.code'),
            ]);
        }
    }

    private function canTryAgain(Response $answer): bool
    {
        return $answer->serverError() || $answer->tooManyRequests();
    }
}
