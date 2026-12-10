<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogSeoScoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id,
            'two_factor_enabled' => false,
        ]);
    }

    private function makePost(array $attrs = []): BlogPost
    {
        $para = '<p>' . str_repeat('Alibaug beaches are lovely and calm in winter months. ', 5) . '</p>';
        $body = str_repeat($para, 14) . '<p>Our alibaug travel guide covers the rest.</p>';

        return BlogPost::create(array_merge([
            'author_id' => $this->admin->id,
            'title' => 'Alibaug Travel Guide for a Weekend',
            'slug' => 'alibaug-travel-guide',
            'content' => $body,
            'status' => 'published',
            'meta_title' => 'Alibaug Travel Guide: Beaches, Stays and Food Tips',
            'meta_description' => 'Our Alibaug travel guide: which beaches to visit, where to stay and what to eat.',
            'focus_keyword' => 'Alibaug Travel Guide',
        ], $attrs));
    }

    public function test_score_is_worked_out_and_stored_on_save(): void
    {
        $good = $this->makePost();
        $this->assertGreaterThanOrEqual(80, $good->seo_score);
        $this->assertSame($good->computeSeoScore(), $good->fresh()->seo_score);

        $none = $this->makePost(['slug' => 'no-keyword', 'focus_keyword' => null]);
        $this->assertSame(0, $none->fresh()->seo_score);

        $weak = $this->makePost(['slug' => 'weak', 'focus_keyword' => 'ferry timings']);
        $this->assertLessThan(50, $weak->fresh()->seo_score);
    }

    public function test_focus_keyword_is_saved_when_a_post_is_updated(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->admin)->put(route('admin.blog.posts.update', $post), [
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'published',
            'meta_title' => $post->meta_title,
            'meta_description' => $post->meta_description,
            'focus_keyword' => 'alibaug beaches',
            'seo_score' => 3,
        ])->assertRedirect();

        $post->refresh();
        $this->assertSame('alibaug beaches', $post->focus_keyword);
        $this->assertSame($post->computeSeoScore(), $post->seo_score);
    }

    public function test_posts_list_shows_the_seo_score(): void
    {
        $post = $this->makePost();
        $this->makePost(['slug' => 'other', 'title' => 'Other post', 'focus_keyword' => null]);

        $this->actingAs($this->admin)->get(route('admin.blog.posts.index'))
            ->assertOk()
            ->assertSee('SEO Score')
            ->assertSee($post->computeSeoScore() . '%')
            ->assertSee('No keyword');
    }

    public function test_editor_scripts_parse(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.blog.posts.edit', $this->makePost()))->assertOk()->getContent();

        preg_match_all('#<script>(.*?)</script>#s', $html, $m);
        $script = collect($m[1])->first(fn ($s) => str_contains($s, 'function setScore'));
        $this->assertNotNull($script, 'SEO script not found on the editor page');

        $file = tempnam(sys_get_temp_dir(), 'seo') . '.js';
        file_put_contents($file, $script);
        exec('node --check ' . escapeshellarg($file) . ' 2>&1', $out, $code);
        @unlink($file);

        if ($code === 127 || $code === 9009) {
            $this->markTestSkipped('node is not installed');
        }
        $this->assertSame(0, $code, implode("\n", $out));
    }
}
