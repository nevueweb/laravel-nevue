# Nevue for Laravel

[Nevue](https://nevue.io) web analytics for [Laravel](https://laravel.com). See which post, ad, search or AI assistant brings visitors, sign-ups and sales. No cookies.

The package gives you three things: one line for your layout, one line for your thank-you page, and a method to send events from your server.

## Install

```sh
composer require nevue/laravel
```

Write your site ID in `.env`:

```ini
NEVUE_SITE_ID=nv_YOUR-SITE-ID
```

Put this line in the `<head>` of your layout:

```blade
<x-nevue />
```

Publish your site and open it once. The visit shows in Nevue within seconds.

**Where is the site ID?** Add your site at [nevue.io](https://nevue.io). The ID is the value of `data-site` in the line you get. It is not a secret: it stands in the HTML of your site.

Without the ID the package writes nothing and sends nothing. Leave it out of the `.env` of your own computer and of your tests.

## Price

Nevue is a paid service. The first 30 days are free, with every feature and without a card. After that, plans start at $9 a month: [see all prices](https://nevue.io/pricing). This package is free and open source.

## Leave yourself out

Your own visits do not have to count:

```blade
@unless(auth()->user()?->is_admin)
    <x-nevue />
@endunless
```

Or leave out a part of the site: `<x-nevue data-exclude="/admin/*" />`.

## Sales on the thank-you page

```blade
<x-nevue-event
    name="Purchase"
    :order="$order->id"
    :revenue="$order->total"
    currency="EUR"
    :properties="['plan' => $order->plan]"
/>
```

Nevue ties the sale to the visit, so you see which source brought the money.

- With `order`, a page that is opened again does not count the sale twice.
- `revenue` is in whole units: `49.90`, not `4990`. If you store cents, divide by 100 first.
- `currency` can be left out. Then it is `NEVUE_CURRENCY` from your `.env`, or `USD`.
- Never put a name, an email address or other personal data in `properties`.

The same tag works for a sign-up or any other event: `<x-nevue-event name="Signup" />`. It can stand anywhere in the page.

## Events from your server

Some things have no page of their own: a form that redirects, a refund, a paid invoice. Make a key in Nevue under Account → API keys, with the permission "Send events from a server", and add it to `.env`. This key is a secret.

```ini
NEVUE_KEY=YOUR-KEY
```

```php
use Nevue\Laravel\Facades\Nevue;

public function store(Request $request)
{
    // …
    Nevue::track('Signup', ['plan' => 'free']);

    return redirect('/welcome');
}
```

The event goes out after the visitor has your answer, so nobody waits for it. If Nevue cannot be reached, your site goes on as if nothing happened.

**In a webhook, say that the caller is not your visitor.** Otherwise the server of Stripe would look like a person who came to your site:

```php
Nevue::track('Refund', order: "refund-{$refund->id}", revenue: '-49.90', currency: 'EUR', visitor: false);
```

An amount below zero is taken off your revenue.

Do you count a sale both on the page and in a webhook? Give both the same name and the same `order`, and it counts once. The page has to come first: it knows where the visitor came from, the webhook does not.

**Behind a proxy or load balancer**, tell Laravel [which proxies to trust](https://laravel.com/docs/requests#configuring-trusted-proxies). Otherwise every visitor seems to have the address of the proxy, and the event does not find its visit.

### Through your queue

```ini
NEVUE_QUEUE=true
```

Events then go through your queue and are tried again if something goes wrong. They keep the time at which they happened. The address and the browser of the visitor stay in the job until it is done.

## Pages that do not exist

Put a mark on your error page, and Nevue lists the addresses that people looked for and did not find:

```blade
<x-nevue :status="404" />
```

Switch on "Pages not found (404)" in Nevue under Settings → Tracking → More options.

## Livewire

With `wire:navigate` each page change counts as one page view.

## All settings

| In `.env` | What it does |
| --- | --- |
| `NEVUE_SITE_ID` | Your site. Without it the package does nothing |
| `NEVUE_KEY` | The key for events from your server |
| `NEVUE_CURRENCY` | The currency of amounts that do not name one. `USD` if you leave it out |
| `NEVUE_QUEUE` | `true` sends events through your queue |
| `NEVUE_SRC` | Loads the script from [your own address](https://nevue.io/docs/own-address), such as `/YOUR-PATH/s.js` |

To have the file in your project: `php artisan vendor:publish --tag=nevue-config`.

Clicks, forms, downloads and searches can be switched on in your Nevue account, without a change in your code.

## Content Security Policy

If your site has one, allow `https://api.nevue.io` in `script-src` and `connect-src`. Both tags carry the nonce of `Vite::useCspNonce()` if you use it.

## Privacy

The package sets no cookie and stores nothing on the visitor's device. With an event from your server it sends the address and the browser name of the visitor, so that the event finds its visit. Nevue keeps neither of them: [what Nevue stores](https://nevue.io/data-policy).

## Requirements

PHP 8.2 or newer with Laravel 12, PHP 8.3 or newer with Laravel 13.

## Help

Documentation: [nevue.io/docs](https://nevue.io/docs). Questions: [support@nevue.io](mailto:support@nevue.io).

MIT licence. Laravel and Livewire are trademarks of their owners. Nevue has no connection with them.
