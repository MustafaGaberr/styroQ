<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\DB;
use League\OAuth2\Server\ResourceServer;
use Maatwebsite\Excel\Facades\Excel;
use Mockery;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class AdminContactExportTest extends TestCase
{
    private const HEADINGS = ['Name', 'Phone', 'Email', 'Time (GMT)', 'Message'];

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'app.key' => 'base64:'.base64_encode(random_bytes(32)),
                'app.debug' => false,
                'database.default' => 'sqlite',
                'database.connections.sqlite.url' => null,
                'database.connections.sqlite.database' => ':memory:',
                'session.driver' => 'array',
                'cache.default' => 'array',
                'debugbar.enabled' => false,
            ]);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(ResourceServer::class, Mockery::mock(ResourceServer::class));
        DB::statement('CREATE TABLE contact_us (id INTEGER PRIMARY KEY, name TEXT, phone TEXT, email TEXT, created_at TEXT, message TEXT)');
    }

    public function test_admin_receives_newest_first_xlsx_with_literal_contact_text(): void
    {
        DB::table('contact_us')->insert([
            [
                'id' => 1, 'name' => 'First contact', 'phone' => '0123456789',
                'email' => '@fixture.example.test', 'created_at' => '2026-11-10 08:15:00',
                'message' => "-first line\nsecond line",
            ],
            [
                'id' => 2, 'name' => '=1+1', 'phone' => '+96512345678',
                'email' => 'fixture@example.test', 'created_at' => '2026-11-11 16:30:00',
                'message' => "Ø´ÙƒØ±Ø§Ù‹\nÙ…Ø±Ø­Ø¨Ø§",
            ],
        ]);

        $this->assertWorkbook(static function (Worksheet $sheet): void {
            $rows = $sheet->rangeToArray('A1:E3', null, false, false);
            self::assertSame([
                self::HEADINGS,
                ['=1+1', '+96512345678', 'fixture@example.test', '2026-11-11 04:30 PM', "Ø´ÙƒØ±Ø§Ù‹\nÙ…Ø±Ø­Ø¨Ø§"],
                ['First contact', '0123456789', '@fixture.example.test', '2026-11-10 08:15 AM', "-first line\nsecond line"],
            ], $rows);
            foreach (['A2', 'B2', 'E2', 'B3', 'C3', 'E3'] as $coordinate) {
                self::assertSame(DataType::TYPE_STRING, $sheet->getCell($coordinate)->getDataType(), $coordinate);
            }
        });
    }

    public function test_empty_export_contains_only_the_headings(): void
    {
        $this->assertWorkbook(static function (Worksheet $sheet): void {
            self::assertSame(1, $sheet->getHighestDataRow());
            self::assertSame([self::HEADINGS], $sheet->rangeToArray('A1:E1'));
        });
    }

    public function test_anonymous_and_storefront_users_cannot_download_contacts(): void
    {
        $this->getJson('/api/export-messages')->assertUnauthorized();
        $this->actingAs(new User(['id' => 7]), 'web')
            ->getJson('/api/export-messages')->assertUnauthorized();
    }

    private function assertWorkbook(callable $assertions): void
    {
        Excel::getFacadeRoot();
        $binder = Cell::getValueBinder();
        $response = $this->actingAs(new Admin(['id' => 7]), 'api')->get('/api/export-messages');
        $response->assertOk()->assertDownload('data.xlsx');
        $download = $response->baseResponse;
        self::assertInstanceOf(BinaryFileResponse::class, $download);
        $file = $download->getFile()->getPathname();

        try {
            $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            self::assertTrue($download->headers->hasCacheControlDirective('no-store'));
            self::assertSame($binder, Cell::getValueBinder());
            $workbook = IOFactory::createReader('Xlsx')->load($file);
            try {
                $assertions($workbook->getActiveSheet());
            } finally {
                $workbook->disconnectWorksheets();
            }
        } finally {
            unlink($file);
        }
    }
}
