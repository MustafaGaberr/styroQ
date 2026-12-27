<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class Phase08HomepageInnerPagesRefinementTest extends TestCase
{
    private string $locale = 'en';

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
                'app.url' => 'http://localhost',
                'app.debug' => false,
                'app.name' => 'StyroQ',
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => ':memory:',
                'session.driver' => 'array',
                'cache.default' => 'array',
                'debugbar.enabled' => false,
                'logging.default' => 'null',
                'logging.channels.json' => ['driver' => 'monolog', 'handler' => NullHandler::class],
                'mail.default' => 'array',
            ]);
        });
        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $app->instance('request', Request::create('http://localhost/'.$this->locale));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public static function locales(): array
    {
        return [['en'], ['ar']];
    }

    public function test_phase08_stylesheet_exists_is_mirrored_and_linked_with_cache_buster(): void
    {
        $rel = 'web_assets/css/phase08-homepage-inner-pages.css';
        $rootPath = base_path($rel);
        $publicPath = base_path('public/'.$rel);

        $this->assertFileExists($rootPath);
        $this->assertFileExists($publicPath);
        $this->assertSame(file_get_contents($rootPath), file_get_contents($publicPath));

        $views = [
            'views/web/home.blade.php',
            'views/web/category.blade.php',
            'views/web/product.blade.php',
            'views/web/resources.blade.php',
            'views/web/posts/index.blade.php',
            'views/web/posts/show.blade.php',
            'views/web/categories/show.blade.php',
            'views/web/tags/show.blade.php',
            'views/web/contact.blade.php',
        ];
        foreach ($views as $view) {
            $content = (string) file_get_contents(resource_path($view));
            $this->assertStringContainsString('phase08-homepage-inner-pages.css?v=07', $content, $view.' must load phase08 stylesheet.');
        }

        $css = (string) file_get_contents($publicPath);
        $this->assertStringContainsString('.sq-inner-header', $css);
        $this->assertStringContainsString('.sq-home-page', $css);
        $this->assertStringContainsString('.sq-category-page .sq-ind-grid', $css);
        $this->assertStringContainsString('.sq-product-page .sq-product-layout', $css);
        $this->assertStringContainsString('.sq-resources-page .sq-resources-grid', $css);
        $this->assertStringContainsString('.sq-blogs-page .sq-blog-card-link::after', $css);
        $this->assertStringContainsString('.sq-blog-detail-page .sq-article-shell', $css);
        $this->assertStringContainsString('.sq-contact-page .sq-contact-cards-grid', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    #[DataProvider('locales')]
    public function test_homepage_preserves_slider_categories_about_videos_and_fixes_alt_and_titles(string $locale): void
    {
        $this->prepareDatabase($locale);

        $response = $this->get('/'.$locale)->assertOk();
        $response->assertSee('sq-home-page', false);
        $response->assertSee('id="rev_slider_2_1_wrapper"', false);
        $response->assertSee('service-main-wrapper', false);
        $response->assertSee($locale === 'ar' ? 'البوليسترين' : 'Polystyrene');
        $response->assertSee($locale === 'ar' ? 'البولي يوريثين' : 'Polyurethane');
        $response->assertSee($locale === 'ar' ? 'التعبئة والتغليف' : 'Packing & Packaging');
        $response->assertDontSee('Agricultural Processing', false);
        $response->assertSee('sq-video-card', false);
        $response->assertSee('sq-logos-row', false);
        $response->assertSee('id="get-quote-section"', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    #[DataProvider('locales')]
    public function test_industrial_category_pages_use_clean_cards_without_legacy_white_overlay(string $locale): void
    {
        $this->prepareDatabase($locale);

        foreach (['polystyrene', 'polyurethane', 'packing-packaging'] as $slug) {
            $response = $this->get('/'.$locale.'/products/'.$slug)->assertOk();
            $response->assertSee('sq-inner-header', false);
            $response->assertSee('sq-category-page', false);
            $response->assertSee('sq-ind-grid', false);
            $response->assertSee('sq-ind-card', false);
            $response->assertSee('sq-ind-card-scrim', false);
            $response->assertDontSee('portfolio-details-overlay', false);
        }

        $poly = $this->get('/'.$locale.'/products/polystyrene')->assertOk();
        $poly->assertSee($locale === 'ar' ? 'عازل أنابيب EPS' : 'EPS Pipe Insulation');
        $poly->assertSee(route('web.product', 'eps-pipe-insulation'), false);
    }

    #[DataProvider('locales')]
    public function test_industrial_product_details_renders_breadcrumb_gallery_sanitized_sections_and_related(string $locale): void
    {
        $this->prepareDatabase($locale);

        $response = $this->get('/'.$locale.'/product/eps-pipe-insulation')->assertOk();
        $response->assertSee('sq-inner-header', false);
        $response->assertSee('sq-product-page', false);
        $response->assertSee('sq-product-layout', false);
        $response->assertSee(route('web.category', 'polystyrene'), false);
        $response->assertSee('sq-product-gallery', false);
        $response->assertSee('sq-ind-sections', false);
        $response->assertSee('sq-ind-related', false);
        $response->assertSee('<table>', false);
        $response->assertDontSee('<script>alert(2)</script>', false);
        $response->assertSee('if (typeof lightbox !== \'undefined\')', false);
    }

    #[DataProvider('locales')]
    public function test_resources_page_preserves_filters_and_direct_file_urls(string $locale): void
    {
        $this->prepareDatabase($locale);

        $response = $this->get('/'.$locale.'/resources')->assertOk();
        $response->assertSee('sq-resources-page', false);
        $response->assertSee('filter-button active', false);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="cat1"', false);
        $response->assertSee('sq-resources-grid', false);
        $response->assertSee('storages/resources/eps-datasheet.pdf', false);
        $response->assertSee('download="eps-datasheet.pdf"', false);
        $response->assertSee('PDF', false);
        $response->assertSee('JPG', false);
    }

    #[DataProvider('locales')]
    public function test_blogs_listing_uses_full_card_stretched_link_pagination_and_dates(string $locale): void
    {
        $this->prepareDatabase($locale);

        $response = $this->get('/'.$locale.'/blogs')->assertOk();
        $response->assertSee('sq-blogs-page', false);
        $response->assertSee('sq-blogs-grid', false);
        $response->assertSee('sq-blog-card-link', false);
        $response->assertSee('sq-blog-card-date', false);
        $response->assertSee('sq-blogs-pagination', false);
        $response->assertDontSee('alt="city"', false);
        $response->assertSee(route('web.post.show', 'post-14'), false);

        $page2 = $this->get('/'.$locale.'/blogs?page=2')->assertOk();
        $page2->assertSee(route('web.post.show', 'post-1'), false);
    }

    #[DataProvider('locales')]
    public function test_blog_detail_sanitizes_html_and_renders_localized_breadcrumbs(string $locale): void
    {
        $this->prepareDatabase($locale);

        $response = $this->get('/'.$locale.'/blogs/post-1')->assertOk();
        $response->assertSee('sq-blog-detail-page', false);
        $response->assertSee('sq-article-shell', false);
        $response->assertSee('sq-article-body', false);
        $response->assertSee(route('web.blogs'), false);
        $response->assertSee($locale === 'ar' ? 'أدلة العزل' : 'Insulation Guides');
        $response->assertSee($locale === 'ar' ? 'مقال تجريبي 1' : 'Preview Article 1');
        $response->assertDontSee('<script>alert(3)</script>', false);
    }

    #[DataProvider('locales')]
    public function test_contact_page_renders_equal_height_cards_labels_and_validates_form(string $locale): void
    {
        $this->prepareDatabase($locale);

        $get = $this->get('/'.$locale.'/contact')->assertOk();
        $get->assertSee('sq-contact-page', false);
        $get->assertSee('sq-contact-cards-grid', false);
        $get->assertSee('sq-contact-card', false);
        $get->assertSee('for="name"', false);
        $get->assertSee('for="email"', false);
        $get->assertSee('for="phone"', false);
        $get->assertSee('for="message"', false);
        $get->assertSee('https://wa.me/9651878976', false);
        $get->assertSee('mailto:info@styroq.com', false);
        $get->assertSee('sq-contact-map-card', false);
        $get->assertSee('world-map.png', false);

        // Invalid submission preserves old input and renders inline errors + toast hook
        $invalid = $this->from('/'.$locale.'/contact')->followingRedirects()->post('/'.$locale.'/contact_us', [
            'name' => 'Test Sender',
            'email' => 'not-an-email',
            'phone' => '12',
            'message' => 'Hi',
        ])->assertOk();
        $invalid->assertSee('sq-contact-error-summary', false);
        $invalid->assertSee('sq-field-error', false);
        $invalid->assertSee('contact-errors', false);
        $invalid->assertSee('value="Test Sender"', false);
        $this->assertDatabaseCount('contact_us', 0);

        // Valid submission stores record and triggers success toast
        $valid = $this->from('/'.$locale.'/contact')->followingRedirects()->post('/'.$locale.'/contact_us', [
            'name' => 'Valid Sender',
            'email' => 'sender@example.test',
            'phone' => '96512345678',
            'message' => 'Hello, I would like a quote for EPS boards.',
        ])->assertOk();
        $valid->assertSee('window.styroqToast.success', false);
        $this->assertDatabaseHas('contact_us', ['email' => 'sender@example.test']);
    }

    private function prepareDatabase(string $locale): void
    {
        $this->locale = $locale;
        $this->refreshApplication();
        $this->app->instance('request', Request::create('http://localhost/'.$locale));
        $this->app['config']->set(['database.default' => 'sqlite']);
        DB::purge('sqlite');

        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT, password TEXT)');
        DB::statement('CREATE TABLE site_data (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, value_en TEXT, value_ar TEXT)');
        DB::statement('CREATE TABLE product_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, name_en TEXT, name_ar TEXT, image TEXT, description_en TEXT, description_ar TEXT)');
        DB::statement('CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, slug TEXT, name_en TEXT, name_ar TEXT, image TEXT, description_en TEXT, description_ar TEXT, order_id INTEGER)');
        DB::statement('CREATE TABLE product_images (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, image TEXT, link TEXT NULL, link_en TEXT NULL, description_en TEXT NULL, description_ar TEXT NULL)');
        DB::statement('CREATE TABLE sections (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, class TEXT, type TEXT, content_en TEXT, content_ar TEXT)');
        DB::statement('CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name_en TEXT, name_ar TEXT)');
        DB::statement('CREATE TABLE resources (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, name_en TEXT, name_ar TEXT, path TEXT)');
        DB::statement('CREATE TABLE post_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, name_en TEXT NULL, slug TEXT, meta_title TEXT NULL, meta_description TEXT NULL)');
        DB::statement('CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT)');
        DB::statement('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, category_id INTEGER, title TEXT, title_en TEXT NULL, slug TEXT, excerpt TEXT NULL, excerpt_en TEXT NULL, body TEXT, body_en TEXT NULL, image TEXT, meta_title TEXT NULL, meta_description TEXT NULL, meta_keywords TEXT NULL, canonical_url TEXT NULL, status TEXT, published_at TEXT NULL, views INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)');
        DB::statement('CREATE TABLE post_tag (post_id INTEGER, tag_id INTEGER)');
        DB::statement('CREATE TABLE contact_us (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, phone TEXT, email TEXT, message TEXT, created_at TEXT NULL, updated_at TEXT NULL)');

        DB::table('users')->insert(['id' => 1, 'name' => 'Author', 'email' => 'author@example.test', 'password' => 'hash']);

        $cats = [
            ['id' => 1, 'slug' => 'polystyrene', 'name_en' => 'Polystyrene', 'name_ar' => 'البوليسترين', 'image' => 'c1.jpg', 'description_en' => 'EPS insulation', 'description_ar' => 'عزل البوليسترين'],
            ['id' => 2, 'slug' => 'polyurethane', 'name_en' => 'Polyurethane', 'name_ar' => 'البولي يوريثين', 'image' => 'c2.jpg', 'description_en' => 'PU panels', 'description_ar' => 'ألواح بولي يوريثين'],
            ['id' => 3, 'slug' => 'packing-packaging', 'name_en' => 'Packing & Packaging', 'name_ar' => 'التعبئة والتغليف', 'image' => 'c3.jpg', 'description_en' => 'Packaging boxes', 'description_ar' => 'صناديق تغليف'],
        ];
        DB::table('product_categories')->insert($cats);

        DB::table('products')->insert([
            ['id' => 1, 'category_id' => 1, 'slug' => 'eps-pipe-insulation', 'name_en' => 'EPS Pipe Insulation', 'name_ar' => 'عازل أنابيب EPS', 'image' => 'p1.jpg', 'description_en' => 'Pipe insulation', 'description_ar' => 'عزل أنابيب', 'order_id' => 1],
            ['id' => 2, 'category_id' => 1, 'slug' => 'eps-boards', 'name_en' => 'EPS Boards', 'name_ar' => 'ألواح EPS', 'image' => 'p2.jpg', 'description_en' => 'Thermal boards', 'description_ar' => 'ألواح عزل', 'order_id' => 2],
            ['id' => 3, 'category_id' => 2, 'slug' => 'pu-roof-panels', 'name_en' => 'PU Roof Panels', 'name_ar' => 'ألواح أسقف PU', 'image' => 'p3.jpg', 'description_en' => 'Roof panels', 'description_ar' => 'ألواح أسقف', 'order_id' => 1],
            ['id' => 4, 'category_id' => 3, 'slug' => 'foam-boxes', 'name_en' => 'Foam Boxes', 'name_ar' => 'صناديق فوم', 'image' => 'p4.jpg', 'description_en' => 'Insulated boxes', 'description_ar' => 'صناديق معزولة', 'order_id' => 1],
        ]);

        DB::table('product_images')->insert([
            ['product_id' => 1, 'image' => 'img1.jpg', 'link' => null, 'link_en' => null, 'description_en' => 'View 1', 'description_ar' => 'عرض 1'],
            ['product_id' => 1, 'image' => 'img2.jpg', 'link' => null, 'link_en' => null, 'description_en' => 'View 2', 'description_ar' => 'عرض 2'],
        ]);

        DB::table('sections')->insert([
            'product_id' => 1,
            'class' => 'col-md-12',
            'type' => 'text',
            'content_en' => '<p>Technical details</p><table><tr><th>Density</th><td>20</td></tr></table><script>alert(2)</script>',
            'content_ar' => '<p>تفاصيل فنية</p><table><tr><th>الكثافة</th><td>20</td></tr></table><script>alert(2)</script>',
        ]);

        DB::table('categories')->insert([
            ['id' => 1, 'name_en' => 'Datasheets', 'name_ar' => 'النشرات الفنية'],
            ['id' => 2, 'name_en' => 'Certificates', 'name_ar' => 'الشهادات'],
        ]);

        DB::table('resources')->insert([
            ['category_id' => 1, 'name_en' => 'EPS Datasheet', 'name_ar' => 'نشرة EPS', 'path' => 'eps-datasheet.pdf'],
            ['category_id' => 2, 'name_en' => 'ISO Certificate', 'name_ar' => 'شهادة الأيزو', 'path' => 'iso-cert.jpg'],
        ]);

        DB::table('post_categories')->insert([
            ['id' => 1, 'name' => 'أدلة العزل', 'name_en' => 'Insulation Guides', 'slug' => 'insulation-guides'],
        ]);

        $now = now()->toDateTimeString();
        for ($i = 1; $i <= 14; $i++) {
            DB::table('posts')->insert([
                'author_id' => 1,
                'category_id' => 1,
                'title' => "مقال تجريبي {$i}",
                'title_en' => "Preview Article {$i}",
                'slug' => "post-{$i}",
                'excerpt' => "ملخص {$i}",
                'excerpt_en' => "Excerpt {$i}",
                'body' => "<p>محتوى {$i}</p><script>alert(3)</script>",
                'body_en' => "<p>Body {$i}</p><script>alert(3)</script>",
                'image' => 'https://example.test/post-'.$i.'.jpg',
                'status' => 'published',
                'published_at' => now()->subDays(15 - $i)->toDateTimeString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sharedData = [
            'logo_image' => 'logo.png',
            'header_image' => 'h1.jpg',
            'header_image2' => 'h2.jpg',
            'header_image3' => 'h3.jpg',
            'header_image4' => 'h4.jpg',
            'home_title_1' => 'Slide 1',
            'home_title_2' => 'Slide 2',
            'home_title_3' => 'Slide 3',
            'about_us_image' => 'about.jpg',
            'about_us_title' => 'Al-Qatami Insulation Factory',
            'about_us_description' => '<p>Trusted insulation manufacturer.</p><script>alert(1)</script>',
            'video1_link' => 'abc1',
            'video2_link' => 'abc2',
            'video3_link' => 'abc3',
            'video4_link' => 'abc4',
            'resources_title' => 'Certificates, Approvals and TDS',
            'hotline' => '+9651878976',
            'hotline2' => '+9651878976',
            'email' => 'info@styroq.com',
            'email2' => 'info@styroq.com',
            'facebook' => 'https://example.test/fb',
            'instagram' => 'https://example.test/ig',
            'youtube' => 'https://example.test/yt',
            'linkedin' => 'https://example.test/li',
            'address' => 'Factory: Sabhan Industrial Area, Block 3, Street 104, Long Line Address',
            'address2' => 'Shuwaikh Branch',
            'copyright' => 'Copyright © 2026 AL-Qatami Insulation Factory. All rights reserved.',
            'whatsapp' => '9651878976',
            'logos' => ['images/logos/partner-1.png', 'images/logos/partner-2.png'],
        ];
        View::share('data', $sharedData);
        View::share('categories', \App\Models\ProductCategory::all());
    }
}
