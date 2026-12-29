<?php

declare(strict_types=1);

namespace Nevue\Laravel\Components;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

/**
 * <x-nevue-event name="Purchase" />: an event of the page that is being shown.
 */
final class Event extends Component
{
    /**
     * @param  array<string, string|int|float|bool>  $properties
     */
    public function __construct(
        public string $name,
        public array $properties = [],
        public string|int|null $order = null,
        public string|int|float|null $revenue = null,
        public ?string $currency = null,
    ) {}

    public function shouldRender(): bool
    {
        return (bool) config('nevue.site');
    }

    public function render(): HtmlString
    {
        $options = array_filter([
            'properties' => $this->properties ?: null,
            'orderId' => $this->order,
            'revenue' => $this->revenue === null ? null : [
                'amount' => (string) $this->revenue,
                'currency' => strtoupper($this->currency ?? config('nevue.currency')),
            ],
        ], fn ($value) => $value !== null);

        $call = implode(',', array_map(
            // No sign that could end the script or an attribute.
            fn ($part) => json_encode($part, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR),
            $options === [] ? [$this->name] : [$this->name, $options],
        ));

        $nonce = Vite::cspNonce() ? ' nonce="'.e(Vite::cspNonce()).'"' : '';

        // The script of Nevue loads later and takes over what is waiting in q.
        return new HtmlString("<script{$nonce}>window.nevue??={q:[],track(...c){this.q.push([\"track\",c])}};window.nevue.track({$call})</script>");
    }
}
