<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class BusinessExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_export_businesses(): void
    {
        $this->get('/admin/businesses/export')->assertRedirect();

        $user = User::factory()->create(['is_admin' => false, 'role' => 'visitor']);
        $response = $this->actingAs($user)->get('/admin/businesses/export');
        $this->assertContains($response->getStatusCode(), [302, 403]);
    }

    public function test_admin_can_download_businesses_as_valid_xlsx(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        Business::create([
            'name' => '=MATRIX Coaching & Institute',
            'slug' => 'matrix-coaching-institute',
            'category' => 'coaching-institutes',
            'category_name' => 'Coaching Institutes',
            'subcategory' => 'JEE & NEET',
            'phone' => '+91 9876543210',
            'email' => 'info@matrix.example',
            'website' => 'https://matrix.example',
            'address' => 'Piprali Road, Sikar',
            'city' => 'Sikar',
            'country' => 'India',
            'opening_hours' => '8 AM - 8 PM',
            'rating' => 4.6,
            'review_count' => 120,
            'trust_score' => 92,
            'followers_count' => 450,
            'monthly_visitors_count' => 3000,
            'is_verified' => true,
            'claimed_by_owner' => true,
            'verified_badge_type' => 'gold',
            'tags' => ['JEE', 'NEET'],
            'social_links' => ['instagram' => 'https://instagram.com/matrix', 'empty' => ''],
            'products' => [['name' => 'JEE Foundation', 'price' => '₹1,20,000']],
            'description' => '<p>Premier <strong>coaching</strong> in सीकर.</p>',
            'logo' => '/uploads/matrix-logo.webp',
        ]);

        $response = $this->actingAs($admin)->get('/admin/businesses/export');

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
        $this->assertStringContainsString(
            '.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $bytes = $response->streamedContent();
        $this->assertNotEmpty($bytes);

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmpFile, $bytes);

        try {
            $zip = new ZipArchive();
            $this->assertSame(true, $zip->open($tmpFile));

            foreach ([
                '[Content_Types].xml',
                '_rels/.rels',
                'xl/workbook.xml',
                'xl/_rels/workbook.xml.rels',
                'xl/styles.xml',
                'xl/worksheets/sheet1.xml',
            ] as $entry) {
                $content = $zip->getFromName($entry);
                $this->assertNotFalse($content, "Missing XLSX entry: {$entry}");
                $xml = simplexml_load_string($content);
                $this->assertNotFalse($xml, "Invalid XML in XLSX entry: {$entry}");
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertStringContainsString('t="inlineStr"', $sheetXml);
            $this->assertStringContainsString('=MATRIX Coaching &amp; Institute', $sheetXml);
            $this->assertStringNotContainsString('<f>', $sheetXml);
            $this->assertStringContainsString('+91 9876543210', $sheetXml);
            $this->assertStringContainsString('Coaching Institutes', $sheetXml);
            $this->assertStringContainsString('JEE, NEET', $sheetXml);
            $this->assertStringContainsString('Instagram: https://instagram.com/matrix', $sheetXml);
            $this->assertStringContainsString('JEE Foundation (₹1,20,000)', $sheetXml);
            $this->assertStringContainsString('Premier coaching in सीकर.', $sheetXml);
            $this->assertStringContainsString('/business/coaching-institutes/matrix-coaching-institute', $sheetXml);
            $this->assertStringContainsString('<v>4.6</v>', $sheetXml);
            $this->assertStringContainsString('<v>120</v>', $sheetXml);
            $this->assertStringContainsString('<autoFilter ref="A1:AD2"/>', $sheetXml);

            $zip->close();
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_admin_can_export_empty_business_list(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin/businesses/export');
        $response->assertStatus(200);

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_xlsx_empty_');
        file_put_contents($tmpFile, $response->streamedContent());

        try {
            $zip = new ZipArchive();
            $this->assertSame(true, $zip->open($tmpFile));
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertNotFalse($sheetXml);
            $this->assertNotFalse(simplexml_load_string($sheetXml));
            $this->assertStringContainsString('<autoFilter ref="A1:AD1"/>', $sheetXml);
            $zip->close();
        } finally {
            @unlink($tmpFile);
        }
    }
}
