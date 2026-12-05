<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_contact_form_stores_message_for_admin_inbox(): void
    {
        $response = $this->from('/kontak')->post('/kontak', [
            'name' => 'Warga Pandanwangi',
            'contact' => '081234567890',
            'message' => 'Saya ingin menanyakan persyaratan surat keterangan usaha.',
            'privacy' => '1',
        ]);

        $response->assertRedirect('/kontak')
            ->assertSessionHas('contact_status', 'Terima kasih. Pesan Anda sudah kami terima dan akan ditindaklanjuti petugas desa.');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Warga Pandanwangi',
            'contact' => '081234567890',
            'message' => 'Saya ingin menanyakan persyaratan surat keterangan usaha.',
            'is_read' => false,
        ]);
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->from('/kontak')->post('/kontak', [])
            ->assertRedirect('/kontak')
            ->assertSessionHasErrors(['name', 'contact', 'message', 'privacy']);

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_contact_form_honeypot_is_silently_ignored(): void
    {
        $this->from('/kontak')->post('/kontak', [
            'name' => 'Bot Pengirim',
            'contact' => 'bot@example.test',
            'message' => 'Pesan otomatis yang seharusnya tidak disimpan.',
            'privacy' => '1',
            'website_url' => 'https://spam.example.test',
        ])->assertRedirect('/kontak')
            ->assertSessionHas('contact_status');

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_contact_form_is_limited_to_five_submissions_per_minute(): void
    {
        for ($request = 0; $request < 5; $request++) {
            $this->from('/kontak')->post('/kontak', [])->assertRedirect('/kontak');
        }

        $this->from('/kontak')->post('/kontak', [])->assertTooManyRequests();
    }
}
