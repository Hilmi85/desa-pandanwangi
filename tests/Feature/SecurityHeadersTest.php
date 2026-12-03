<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Post;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_use_nonce_based_security_headers_without_inline_code(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'DENY');

        $this->assertStrictCspAndNonce($response->headers->get('Content-Security-Policy'), $response->getContent());
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_admin_pages_are_noindex_no_store_and_use_the_same_strict_csp(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertStrictCspAndNonce($response->headers->get('Content-Security-Policy'), $response->getContent());
    }

    public function test_chart_pages_and_styleguide_have_no_inline_style_attributes(): void
    {
        $budgetYear = BudgetYear::query()->create([
            'year' => 2026,
            'title' => 'APBDes 2026',
            'status' => 'published',
            'published_at' => now(),
        ]);
        BudgetItem::query()->create([
            'budget_year_id' => $budgetYear->id,
            'type' => 'income',
            'name' => 'Pendapatan desa',
            'budget_amount' => 100000,
            'realization_amount' => 50000,
        ]);

        foreach (['/styleguide', '/transparansi/apbdes/2026'] as $uri) {
            $response = $this->get($uri)->assertOk();
            $this->assertStrictCspAndNonce($response->headers->get('Content-Security-Policy'), $response->getContent());
        }

        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'must_change_password' => false,
        ]);
        $adminResponse = $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertStrictCspAndNonce($adminResponse->headers->get('Content-Security-Policy'), $adminResponse->getContent());
    }

    public function test_json_ld_escapes_script_closing_payloads_in_content_titles(): void
    {
        $payload = '</script><script>alert(1)</script>';
        $post = Post::query()->create([
            'type' => 'news',
            'title' => $payload,
            'slug' => 'judul-aman',
            'content' => 'Isi berita aman.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $html = $this->get(route('news.show', $post->slug))->assertOk()->getContent();

        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringContainsString('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E', $html);
    }

    private function assertStrictCspAndNonce(?string $policy, string $html): void
    {
        $this->assertNotNull($policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $this->assertStringContainsString("style-src-attr 'none'", $policy);
        $this->assertSame(1, preg_match("/'nonce-([^']+)'/", $policy, $matches));
        $this->assertStringContainsString('nonce="'.$matches[1].'"', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }
}
