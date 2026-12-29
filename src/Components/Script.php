<?php

declare(strict_types=1);

namespace Nevue\Laravel\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use Nevue\Laravel\Nevue;

/**
 * <x-nevue />: the line that counts the visits. Attributes such as data-exclude="/admin/**" go to the script.
 */
final class Script extends Component
{
    /**
     * @param  int|null  $status  404 on the page for addresses that do not exist.
     */
    public function __construct(public ?int $status = null) {}

    public function shouldRender(): bool
    {
        return (bool) config('nevue.site');
    }

    public function render(): View
    {
        $site = config('nevue.site');

        return view('nevue::script', [
            'tag' => array_filter([
                'data-site' => $site,
                'src' => config('nevue.src') ?: rtrim(config('nevue.service', Nevue::SERVICE), '/')."/js/sites/{$site}/tracker.js",
                // Cloudflare can hold scripts back until the visitor moves. Then whoever only reads would never count.
                'data-cfasync' => 'false',
                'nonce' => Vite::cspNonce(),
            ]),
        ]);
    }
}
