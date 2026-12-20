<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class InlineHandlerTest extends TestCase
{
    use RefreshDatabase;

    private const HOSTILE_NAME = "x');alert(1);('<b>";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@jewelerp.in')->firstOrFail());
    }

    /**
     * Blade escaping is undone by the HTML parser inside on* attributes, so user data
     * there becomes executable. Views must use data attributes handled in app.js.
     */
    public function test_views_contain_no_inline_event_handlers(): void
    {
        $offenders = [];

        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            if (preg_match_all('/\son[a-z]+\s*=\s*["\']/i', $file->getContents(), $matches)) {
                $offenders[] = $file->getRelativePathname().': '.implode(', ', array_map('trim', $matches[0]));
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_hostile_names_render_as_inert_text_in_delete_confirmations(): void
    {
        Customer::query()->firstOrFail()->update(['name' => self::HOSTILE_NAME]);
        Supplier::query()->firstOrFail()->update(['name' => self::HOSTILE_NAME]);

        foreach ([route('crm.index'), route('purchases.index')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString(self::HOSTILE_NAME, $html, $url);
            $this->assertStringContainsString('data-confirm="Delete', $html, $url);
            $this->assertStringContainsString(e(self::HOSTILE_NAME), $html, $url);
        }
    }
}
