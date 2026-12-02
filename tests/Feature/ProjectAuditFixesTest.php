<?php

namespace Tests\Feature;

use App\Models\BingWebmasterSetting;
use App\Models\Community;
use App\Models\Post;
use App\Models\Slider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_slider_link_field_persists_correctly(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $response = $this->actingAs($admin)->postJson('/api/admin/sliders', [
            'title' => 'Sikar JEE Banner',
            'subtitle' => 'Compare top institutes',
            'image_url' => '/uploads/banner.webp',
            'mobile_image_url' => '/uploads/banner-mobile.webp',
            'link' => '/category/jee',
            'order' => 1,
            'locations' => ['home'],
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $slider = Slider::where('title', 'Sikar JEE Banner')->first();
        $this->assertNotNull($slider);
        $this->assertEquals('/category/jee', $slider->link);
        $this->assertEquals('/uploads/banner-mobile.webp', $slider->mobile_image_url);
    }

    public function test_admin_export_seo_returns_csv_download(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Post::factory()->create([
            'title' => 'Best Coaching in Sikar',
            'slug' => 'best-coaching-in-sikar',
            'published' => true,
            'community_id' => null,
        ]);

        $this->get('/admin/export-seo')->assertStatus(302);

        $response = $this->actingAs($admin)->get('/admin/export-seo');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('Best Coaching in Sikar', $response->streamedContent());
    }

    public function test_social_auto_drafts_skip_community_and_unpublished_posts(): void
    {
        $user = User::factory()->create();
        $community = Community::create(['name' => 'sikar_forum', 'owner_id' => $user->id]);

        $communityPost = Post::create([
            'community_id' => $community->id,
            'author_id' => $user->id,
            'title' => 'Hostel question near Piprali Road',
            'type' => 'TEXT',
            'content' => 'Which hostel is closest?',
            'published' => true,
        ]);

        $draftPost = Post::factory()->create([
            'title' => 'Unpublished Editorial Draft',
            'slug' => 'unpublished-editorial-draft',
            'community_id' => null,
            'published' => false,
        ]);

        $this->assertDatabaseMissing('x_post_shares', ['post_id' => $communityPost->id]);
        $this->assertDatabaseMissing('linkedin_post_shares', ['post_id' => $communityPost->id]);
        $this->assertDatabaseMissing('x_post_shares', ['post_id' => $draftPost->id]);
    }

    public function test_public_cached_response_sets_vary_header(): void
    {
        $response = $this->get('/about');
        $response->assertStatus(200);
        $this->assertStringContainsString('X-Inertia', (string) $response->headers->get('Vary'));
    }

    public function test_user_profile_excludes_blog_posts_without_community(): void
    {
        $user = User::factory()->create(['username' => 'author_sikar']);
        $community = Community::create(['name' => 'neet_hub', 'owner_id' => $user->id]);

        Post::factory()->create([
            'title' => 'Editorial Blog Without Community',
            'slug' => 'editorial-blog-without-community',
            'author_id' => $user->id,
            'community_id' => null,
            'published' => true,
        ]);

        Post::create([
            'title' => 'Community Discussion Post',
            'slug' => 'community-discussion-post',
            'community_id' => $community->id,
            'author_id' => $user->id,
            'type' => 'TEXT',
            'content' => 'Forum discussion',
            'published' => true,
        ]);

        $response = $this->get('/u/author_sikar');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->component('User/Show')
                ->has('posts.data', 1)
                ->where('posts.data.0.community', 'neet_hub')
        );
    }

    public function test_bing_settings_initializes_default_client_id_when_env_unset(): void
    {
        config(['services.bing.client_id' => null]);
        $setting = BingWebmasterSetting::current();
        $this->assertNotEmpty($setting->client_id);
    }

    public function test_admin_inertia_login_redirects_via_inertia_location(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-inertia@coachingsinsikar.com',
            'is_admin' => true,
            'role' => 'admin',
            'password' => bcrypt('Secret@123'),
        ]);

        $response = $this->withHeaders(['X-Inertia' => 'true'])->post('/login', [
            'email' => $admin->email,
            'password' => 'Secret@123',
        ]);

        $response->assertStatus(409);
        $this->assertStringContainsString('/admin', (string) $response->headers->get('X-Inertia-Location'));
    }

    public function test_all_public_and_admin_pages_and_apis_load_without_server_errors(): void
    {
        $publicRoutes = [
            '/', '/blog', '/news', '/feed', '/business', '/category',
            '/search?q=coaching', '/about', '/contact', '/editorial-policy',
            '/fact-checking-policy', '/privacy', '/terms', '/stories',
            '/login', '/register', '/api/businesses', '/api/search/suggestions?q=neet',
        ];

        foreach ($publicRoutes as $uri) {
            $res = $this->get($uri);
            $this->assertLessThan(400, $res->getStatusCode(), "Public route {$uri} returned {$res->getStatusCode()}");
        }

        $admin = User::factory()->create([
            'email' => 'audit-admin@coachingsinsikar.com',
            'is_admin' => true,
            'role' => 'super_admin',
        ]);

        $adminRoutes = [
            '/dashboard', '/business/create',
            '/admin', '/admin/posts/new', '/admin/businesses', '/admin/categories',
            '/admin/communities', '/admin/community-posts', '/admin/users', '/admin/authors',
            '/admin/authors/new', '/admin/pages', '/admin/stories', '/admin/stories/new',
            '/admin/media', '/admin/inquiries', '/admin/contact-messages', '/admin/newsletters',
            '/admin/seo-audit', '/admin/navigation', '/admin/slider',
            '/admin/search-console', '/admin/bing', '/admin/facebook', '/admin/instagram',
            '/admin/linkedin', '/admin/pinterest', '/admin/x',
            '/api/admin/posts', '/api/admin/community-posts', '/api/admin/businesses',
            '/api/admin/categories', '/api/admin/communities', '/api/admin/users',
            '/api/admin/authors', '/api/admin/pages', '/api/admin/stories',
            '/api/admin/media', '/api/admin/sliders', '/api/admin/navigations',
            '/api/admin/inquiries', '/api/admin/contact-messages', '/api/admin/newsletters',
            '/admin/export-seo',
        ];

        foreach ($adminRoutes as $uri) {
            $res = $this->actingAs($admin)->get($uri);
            $this->assertLessThan(400, $res->getStatusCode(), "Admin route {$uri} returned {$res->getStatusCode()}");
        }
    }
}
