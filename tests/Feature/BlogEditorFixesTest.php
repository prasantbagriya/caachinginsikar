<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogEditorFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seo_audit_endpoint_requires_admin_and_returns_suggestions(): void
    {
        $this->postJson('/api/admin/seo-audit', ['title' => 'Test'])->assertStatus(401);

        $user = User::factory()->create(['is_admin' => false, 'role' => 'visitor']);
        $this->actingAs($user)->postJson('/api/admin/seo-audit', ['title' => 'Test'])->assertStatus(403);

        config(['services.gemini.api_key' => null]);
        putenv('GEMINI_API_KEY=');

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $res = $this->actingAs($admin)->postJson('/api/admin/seo-audit', [
            'title' => 'Best JEE Coaching in Sikar Complete Comparison Guide for Students and Parents 2026',
            'content' => '<p>Choosing the right JEE coaching in Sikar requires comparing fee structure, batch sizes, faculty continuity, and real test-series analytics.</p>',
            'metaDescription' => '',
            'category' => 'JEE Coaching',
            'tags' => [],
            'faqs' => [],
            'keyTakeaways' => [],
        ]);

        $res->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'suggestions' => [
                    'seoTitle' => ['value', 'message'],
                    'metaDescription' => ['value', 'message'],
                    'tags' => ['value', 'message'],
                    'faqs' => ['value', 'message'],
                    'keyTakeaways' => ['value', 'message'],
                ],
            ]);
    }

    public function test_video_upload_endpoint_security_and_authorization(): void
    {
        Storage::fake('uploads');

        $user = User::factory()->create(['is_admin' => false, 'role' => 'visitor']);
        $this->actingAs($user)->postJson('/api/admin/upload-video', [
            'file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
        ])->assertStatus(403);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)->postJson('/api/admin/upload-video', [
            'file' => UploadedFile::fake()->createWithContent('fake.mp4', '<?php echo "bad"; ?>'),
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/admin/upload-video', [
            'file' => UploadedFile::fake()->create('shell.php', 50, 'application/x-php'),
        ])->assertStatus(422);
    }

    public function test_purifier_preserves_editor_formatting_and_strips_scripts(): void
    {
        $dirty = '<h2 style="text-align: center;">Heading</h2>'
            . '<p><s>old</s> <mark>highlight</mark> <sub>2</sub> <sup>3</sup></p>'
            . '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" allowfullscreen="true"></iframe>'
            . '<video src="/uploads/videos/sample.mp4" controls="controls"></video>'
            . '<ul data-type="taskList"><li data-type="taskItem" data-checked="true">Done</li></ul>'
            . '<script>alert("xss")</script>'
            . '<a href="javascript:alert(1)">Bad</a>';

        $cleaned = clean($dirty);

        $this->assertStringContainsString('<h2 style="text-align:center;">Heading</h2>', $cleaned);
        $this->assertStringContainsString('<s>old</s>', $cleaned);
        $this->assertStringContainsString('<mark>highlight</mark>', $cleaned);
        $this->assertStringContainsString('<sub>2</sub>', $cleaned);
        $this->assertStringContainsString('<sup>3</sup>', $cleaned);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $cleaned);
        $this->assertStringContainsString('<video src="/uploads/videos/sample.mp4"', $cleaned);
        $this->assertStringContainsString('data-type="taskList"', $cleaned);
        $this->assertStringContainsString('data-checked="true"', $cleaned);
        $this->assertStringNotContainsString('<script', $cleaned);
        $this->assertStringNotContainsString('javascript:', $cleaned);
    }

    public function test_post_save_persists_unchecked_flags_and_cleared_arrays(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $post = Post::factory()->create([
            'title' => 'Flag Toggle Post',
            'slug' => 'flag-toggle-post',
            'isNoIndex' => true,
            'isSponsored' => true,
            'isPillarPage' => true,
            'isAiAssisted' => true,
            'keyTakeaways' => ['Old takeaway'],
            'searchIntent' => 'transactional',
            'community_id' => null,
        ]);

        $res = $this->actingAs($admin)->postJson('/api/admin/posts', [
            'id' => $post->id,
            'title' => 'Flag Toggle Post',
            'slug' => 'flag-toggle-post',
            'content' => '<p>Updated body</p>',
            'published' => true,
            'isNoIndex' => false,
            'isSponsored' => false,
            'isPillarPage' => false,
            'isAiAssisted' => false,
            'keyTakeaways' => [],
            'searchIntent' => 'navigational',
        ]);

        $res->assertStatus(200)->assertJson(['success' => true]);

        $post->refresh();
        $this->assertFalse((bool) $post->isNoIndex);
        $this->assertFalse((bool) $post->isSponsored);
        $this->assertFalse((bool) $post->isPillarPage);
        $this->assertFalse((bool) $post->isAiAssisted);
        $this->assertSame([], $post->keyTakeaways);
        $this->assertSame('navigational', $post->searchIntent);
    }
}
