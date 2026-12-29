<?php

declare(strict_types=1);

namespace Nevue\Laravel\Tests;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Illuminate\Support\Facades\Vite;

final class ScriptTest extends TestCase
{
    use InteractsWithViews;

    public function test_it_prints_the_line_of_the_site(): void
    {
        $html = (string) $this->blade('<x-nevue />');

        $this->assertStringContainsString('<script defer ', $html);
        $this->assertStringContainsString('data-site="'.self::SITE.'"', $html);
        $this->assertStringContainsString('src="https://api.nevue.io/js/sites/'.self::SITE.'/tracker.js"', $html);
        $this->assertStringContainsString('data-cfasync="false"', $html);
        $this->assertStringNotContainsString('nonce', $html);
        $this->assertStringNotContainsString('<meta', $html);
        $this->assertSame(1, substr_count($html, '<script'));
    }

    public function test_it_prints_nothing_without_a_site(): void
    {
        config()->set('nevue.site', null);

        $this->assertSame('', trim((string) $this->blade('<x-nevue /><x-nevue-event name="Signup" />')));
    }

    public function test_options_become_attributes_and_are_escaped(): void
    {
        $html = (string) $this->blade('<x-nevue data-exclude="/admin/**" :data-site-search="$q" />', ['q' => 'q"><b>']);

        $this->assertStringContainsString('data-exclude="/admin/**"', $html);
        $this->assertStringContainsString('data-site-search="q&quot;&gt;&lt;b&gt;"', $html);
    }

    public function test_the_script_can_come_from_the_own_domain(): void
    {
        config()->set('nevue.src', '/abc123/s.js');

        $this->assertStringContainsString('src="/abc123/s.js"', (string) $this->blade('<x-nevue />'));
    }

    public function test_it_takes_the_nonce_of_the_page(): void
    {
        Vite::useCspNonce('n0nce');

        $html = (string) $this->blade('<x-nevue /><x-nevue-event name="Signup" />');

        $this->assertSame(2, substr_count($html, 'nonce="n0nce"'));
    }

    public function test_a_page_that_was_not_found_carries_a_mark(): void
    {
        $this->assertStringContainsString('<meta name="nevue:status" content="404"><script', (string) $this->blade('<x-nevue :status="404" />'));
    }

    public function test_a_bare_event(): void
    {
        $this->assertStringEndsWith('window.nevue.track("Signup")</script>', trim((string) $this->blade('<x-nevue-event name="Signup" />')));
    }

    public function test_a_sale(): void
    {
        $html = (string) $this->blade('<x-nevue-event name="Purchase" :order="1042" revenue="49.90" currency="eur" :properties="[\'plan\' => \'pro\']" />');

        $this->assertStringContainsString('window.nevue.track("Purchase",{"properties":{"plan":"pro"},"orderId":1042,"revenue":{"amount":"49.90","currency":"EUR"}})', $html);
    }

    public function test_the_currency_of_the_settings_is_used(): void
    {
        config()->set('nevue.currency', 'BRL');

        $this->assertStringContainsString('"revenue":{"amount":"0","currency":"BRL"}', (string) $this->blade('<x-nevue-event name="Purchase" :revenue="0" />'));
    }

    public function test_a_value_cannot_leave_the_script(): void
    {
        $html = (string) $this->blade('<x-nevue-event :name="$bad" :properties="[\'a\' => $bad]" :order="$bad" />', ['bad' => '</script><script>alert(1)//']);

        $this->assertSame(1, substr_count($html, '</script>'));
        $this->assertStringNotContainsString('alert(1)//<', $html);
        $this->assertSame(1, substr_count(strtolower($html), '<script'));
    }
}
