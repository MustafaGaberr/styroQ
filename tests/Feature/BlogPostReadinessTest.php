<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\Admin;
use App\Models\Post;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use League\OAuth2\Server\ResourceServer;
use Tests\TestCase;

class BlogPostReadinessTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                'app.url' => 'http://localhost',
                'app.asset_url' => null,
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => ':memory:',
                'logging.default' => 'null',
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/en'));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE post_categories (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, name_en TEXT)');
        DB::statement('CREATE TABLE tags (id INTEGER PRIMARY KEY, slug TEXT, name TEXT)');
        DB::statement('CREATE TABLE post_tag (post_id INTEGER, tag_id INTEGER)');
        DB::statement("CREATE TABLE posts (id INTEGER PRIMARY KEY, author_id INTEGER, category_id INTEGER, title TEXT NOT NULL,
            title_en TEXT, slug TEXT NOT NULL, body TEXT NOT NULL, body_en TEXT, excerpt TEXT, excerpt_en TEXT,
            image TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'draft', published_at TEXT,
            meta_title TEXT, meta_title_en TEXT, meta_description TEXT, meta_description_en TEXT, meta_keyword TEXT,
            canonical_url TEXT, views INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT)");
        DB::table('post_categories')->insert(['id' => 4, 'slug' => 'fixture-category', 'name' => 'Fixture category']);
        DB::table('tags')->insert(['id' => 5, 'slug' => 'fixture-tag', 'name' => 'Fixture tag']);
        DB::table('users')->insert([['id' => 7, 'name' => 'Unrelated customer'], ['id' => 9, 'name' => 'Selected author']]);
        View::share('data', array_fill_keys(explode(' ', 'address address2 copyright email facebook hotline instagram linkedin logo_image whatsapp youtube'), ''));
        View::share('categories', []);
    }

    #[DataProvider('missingImages')]
    public function test_creates_post_without_image(array $image): void
    {
        $this->asWriter(70);
        $this->postJson('/api/blogs_posts_save', $this->payload() + $image)->assertOk()
            ->assertJsonPath('success.image', '');
        $this->assertDatabaseHas('posts', ['slug' => 'fixture-post', 'image' => '']);
    }

    public static function missingImages(): iterable
    {
        yield 'omitted' => [[]];
        yield 'explicit null' => [['image' => null]];
    }

    public function test_missing_body_returns_a_field_error(): void
    {
        $this->asWriter(70);
        $payload = $this->payload();
        unset($payload['body']);
        $this->postJson('/api/blogs_posts_save', $payload)->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('posts', 0);
    }

    #[DataProvider('writerIds')]
    public function test_admin_id_does_not_supply_a_storefront_author(int $adminId): void
    {
        $this->asWriter($adminId);
        $this->post('/api/blogs_posts_save', $this->payload() + ['image' => UploadedFile::fake()->image('fixture.png')], ['Accept' => 'application/json'])->assertOk();
        $post = Post::sole();
        self::assertNull($post->author_id);
        self::assertNull($post->author);
        Storage::disk('public')->assertExists($post->image);
    }

    public static function writerIds(): iterable
    {
        yield 'overlap' => [7];
        yield 'admin only' => [70];
    }

    public function test_existing_storefront_author_and_image_survive_an_edit(): void
    {
        $this->asWriter(7);
        $post = Post::create($this->payload() + ['slug' => 'fixture-post', 'author_id' => 9, 'image' => 'images/blogs/existing.png']);
        $this->postJson('/api/blogs_posts_update/'.$post->id, $this->payload() + ['image' => null])->assertOk();
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'author_id' => 9, 'image' => 'images/blogs/existing.png']);
    }

    public function test_text_only_edit_accepts_optional_fields_and_preserves_omitted_english_metadata(): void
    {
        $this->asWriter(7);
        $post = Post::create($this->payload() + [
            'slug' => 'fixture-post', 'author_id' => 9, 'image' => '', 'meta_description_en' => 'Fixture excerpt',
        ]);

        $this->postJson('/api/blogs_posts_update/'.$post->id, array_replace(
            array_diff_key($this->payload(), ['excerpt_en' => true]),
            ['body_en' => null, 'excerpt' => null, 'body' => 'Edited body']
        ))->assertOk();
        $this->assertDatabaseHas('posts', [
            'id' => $post->id, 'author_id' => 9, 'body' => 'Edited body', 'body_en' => null,
            'excerpt' => null, 'excerpt_en' => 'Fixture excerpt', 'meta_description_en' => 'Fixture excerpt',
        ]);
    }

    public function test_blog_writes_require_the_admin_guard(): void
    {
        $post = Post::create($this->payload() + ['slug' => 'fixture-post', 'author_id' => 9, 'image' => '']);
        $this->app->instance(ResourceServer::class, $this->createStub(ResourceServer::class));
        $this->actingAs(new \App\Models\User(['id' => 7]), 'web');

        $this->postJson('/api/blogs_posts_save', $this->payload())->assertUnauthorized();
        $this->postJson('/api/blogs_posts_update/'.$post->id, ['body' => 'Unauthorized edit'])->assertUnauthorized();
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'author_id' => 9, 'body' => 'نص تجريبي']);
    }

    public function test_explicit_author_must_be_a_storefront_user(): void
    {
        $this->asWriter(70);
        $this->postJson('/api/blogs_posts_save', $this->payload() + ['author_id' => 70])
            ->assertUnprocessable()->assertJsonValidationErrors('author_id');
        $this->assertDatabaseCount('posts', 0);

        $this->postJson('/api/blogs_posts_save', $this->payload() + ['author_id' => 9])->assertOk();
        self::assertSame('Selected author', Post::sole()->author->name);
    }

    public function test_image_resolution_preserves_existing_images_and_omits_unresolvable_sources(): void
    {
        $disk = Storage::disk('public');
        $disk->put('images/blogs/present.png', 'synthetic');
        $disk->makeDirectory('images/blogs/directory.png');
        foreach (['', '../secret.png', 'images/blogs/missing.png', 'images/blogs/directory.png'] as $image) {
            self::assertNull((new Post(['image' => $image]))->image_url);
        }
        self::assertSame('https://example.invalid/remote.png', (new Post(['image' => 'https://example.invalid/remote.png']))->image_url);
        self::assertSame('http://localhost/storages/images/blogs/present.png', (new Post(['image' => 'images/blogs/present.png']))->image_url);
    }

    public function test_non_image_upload_does_not_create_a_post(): void
    {
        $this->asWriter(70);
        $this->post('/api/blogs_posts_save', $this->payload() + [
            'image' => UploadedFile::fake()->createWithContent('fixture.txt', 'Synthetic text upload'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_legacy_rich_text_keeps_formatting_and_strips_active_content(): void
    {
        $html = \App\Support\StorefrontHtml::clean(
            '<p dir="rtl"><strong>نص تجريبي</strong><a href="https://example.invalid">link</a></p>'
            .'<img src="/public.png" onerror="fixture()"><a href="javascript:fixture()">bad</a>'
        );

        $this->assertStringContainsString('<strong>نص تجريبي</strong>', $html);
        $this->assertStringContainsString('href="https://example.invalid"', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    private function asWriter(int $id): void
    {
        // This suite exercises blog behavior behind the API guard; the MySQL suite issues real Passport tokens.
        $this->app->instance(ResourceServer::class, $this->createStub(ResourceServer::class));
        $this->actingAs(new Admin(['id' => $id, 'name' => 'Fixture Writer']), 'api');
    }

    private function payload(): array
    {
        return [
            'title' => 'مقالة تجريبية', 'title_en' => 'Fixture post', 'body' => 'نص تجريبي',
            'body_en' => 'Fixture body', 'excerpt' => 'ملخص تجريبي', 'excerpt_en' => 'Fixture excerpt',
            'category_id' => 4, 'status' => 'published',
        ];
    }
}
