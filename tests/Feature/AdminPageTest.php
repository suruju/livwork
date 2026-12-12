<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_admin_pages(): void
    {
        $this->get(route('admin.pages.index'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_admin_pages(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.pages.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('admin.pages.store'), [
                'title' => 'Student Page',
                'slug' => 'student-page',
                'content' => '<p>Hello</p>',
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('pages', ['slug' => 'student-page']);
    }

    public function test_admin_can_view_pages_index_and_forms(): void
    {
        $admin = User::factory()->admin()->create();
        $page = Page::factory()->published()->create([
            'title' => 'Privacy Policy',
            'slug' => 'privacy',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('/pages/privacy');

        $this->actingAs($admin)
            ->get(route('admin.pages.create'))
            ->assertOk()
            ->assertSee('data-rich-editor', false);

        $this->actingAs($admin)
            ->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('data-rich-editor', false);
    }

    public function test_admin_can_create_published_page_with_auto_slug_and_sanitized_content(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.pages.store'), [
                'title' => 'Terms of Service',
                'slug' => '',
                'content' => '<h2>Rules</h2><p onclick="evil()">Be <strong>kind</strong>.</p><script>alert(1)</script>',
                'meta_description' => 'The rules for using LivWork.',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.pages.index'))
            ->assertSessionHas('status');

        $page = Page::query()->where('slug', 'terms-of-service')->first();

        $this->assertNotNull($page);
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertStringContainsString('<strong>kind</strong>', $page->content);
        $this->assertStringNotContainsString('<script', $page->content);
        $this->assertStringNotContainsString('onclick', $page->content);
    }

    public function test_admin_can_update_page_keeping_same_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $page = Page::factory()->create([
            'title' => 'Old Title',
            'slug' => 'my-page',
            'content' => '<p>Old content</p>',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pages.update', $page), [
                'title' => 'New Title',
                'slug' => 'my-page',
                'content' => '<p>New <em>content</em></p>',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page->refresh();

        $this->assertSame('New Title', $page->title);
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertStringContainsString('<em>content</em>', $page->content);
    }

    public function test_admin_cannot_use_duplicate_or_reserved_slug(): void
    {
        $admin = User::factory()->admin()->create();
        Page::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($admin)
            ->from(route('admin.pages.create'))
            ->post(route('admin.pages.store'), [
                'title' => 'Duplicate',
                'slug' => 'taken-slug',
                'content' => '<p>Hello</p>',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.pages.create'))
            ->assertSessionHasErrors('slug');

        $this->actingAs($admin)
            ->from(route('admin.pages.create'))
            ->post(route('admin.pages.store'), [
                'title' => 'About',
                'slug' => 'about',
                'content' => '<p>Hello</p>',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.pages.create'))
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_cannot_save_empty_content(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.pages.create'))
            ->post(route('admin.pages.store'), [
                'title' => 'Empty Page',
                'slug' => 'empty-page',
                'content' => '<p>&nbsp;</p>',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.pages.create'))
            ->assertSessionHasErrors('content');

        $this->assertDatabaseMissing('pages', ['slug' => 'empty-page']);
    }

    public function test_admin_can_delete_page(): void
    {
        $admin = User::factory()->admin()->create();
        $page = Page::factory()->create(['slug' => 'delete-me']);

        $this->actingAs($admin)
            ->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.pages.index'));

        $this->assertModelMissing($page);
    }

    public function test_guest_can_view_published_page(): void
    {
        Page::factory()->published()->create([
            'title' => 'Privacy Policy',
            'slug' => 'privacy',
            'content' => '<p>We <strong>protect</strong> your data.</p>',
        ]);

        $this->get(route('pages.show', 'privacy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('<strong>protect</strong>', false)
            ->assertSee('id="site-footer"', false);
    }

    public function test_draft_and_unknown_pages_are_not_public(): void
    {
        Page::factory()->create(['slug' => 'secret-draft']);

        $this->get(route('pages.show', 'secret-draft'))->assertNotFound();
        $this->get(route('pages.show', 'does-not-exist'))->assertNotFound();
    }

    public function test_public_page_content_is_sanitized_on_output(): void
    {
        Page::factory()->published()->create([
            'title' => 'Unsafe Page',
            'slug' => 'unsafe-page',
            'content' => '<p onclick="evil()">Safe <strong>text</strong></p><script>alert(1)</script>',
        ]);

        $this->get(route('pages.show', 'unsafe-page'))
            ->assertOk()
            ->assertSee('<strong>text</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onclick', false);
    }
}
