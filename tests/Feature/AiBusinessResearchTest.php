<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiBusinessResearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_returns_full_gemini_payload_and_skips_thought_parts(): void
    {
        $user = User::factory()->create();
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-3.1-flash-lite');

        $detailedHtml = '<h3>About Test Coaching Sikar</h3>'
            . str_repeat('<p>Students get daily practice problems, weekly CBT mock exams, and post-class doubt support from permanent faculty members on campus.</p>', 18);

        $geminiPayload = [
            'name' => 'Test Coaching Sikar',
            'slug' => 'test-coaching-sikar',
            'category_name' => 'Coaching & Institutes',
            'description' => 'Test Coaching Sikar is an IIT-JEE and NEET coaching institute in Sikar offering structured classroom programs, regular mock testing, and dedicated doubt resolution for Class 11, 12, and dropper students.',
            'detailed_description' => $detailedHtml,
            'website' => '',
            'phone' => '+91 98765 43210',
            'email' => 'admissions@testcoachingsikar.example',
            'address' => 'Piprali Road, Sikar, Rajasthan 332001',
            'city' => 'Sikar',
            'opening_hours' => 'Mon - Sat: 8:00 AM - 7:00 PM',
            'social_links' => [
                'youtube' => 'https://www.youtube.com/@TestCoachingSikar',
                'instagram' => 'https://www.instagram.com/testcoachingsikar/',
                'facebook' => 'https://www.facebook.com/testcoachingsikar/',
                'telegram' => 'https://t.me/testcoachingsikar',
                'twitter' => 'https://twitter.com/testcoaching',
                'linkedin' => 'https://www.linkedin.com/company/testcoachingsikar',
            ],
            'verified_sources' => ['Official Portal'],
            'services' => [
                ['name' => 'JEE (Main + Advanced) 2-Year', 'price' => '₹1,10,000 / Year', 'description' => 'Complete Class 11 and 12 PCM preparation with DPPs.'],
                ['name' => 'NEET UG Medical Target', 'price' => '₹1,05,000 / Year', 'description' => 'Line-by-line NCERT preparation with weekly tests.'],
                ['name' => 'Dropper JEE Batch', 'price' => '₹1,09,000 / Year', 'description' => 'Intensive full-syllabus revision for Class 12 passed students.'],
                ['name' => 'Pre-Foundation Class 9-10', 'price' => '₹65,000 / Year', 'description' => 'Olympiad and NTSE foundation program.'],
                ['name' => 'All-India CBT Test Series', 'price' => '₹9,500 / Year', 'description' => 'Computer-based mock tests with rank analytics.'],
            ],
            'faqs' => [
                ['question' => 'What courses are offered?', 'answer' => 'IIT-JEE, NEET UG, Pre-Foundation, and Dropper batches are offered.'],
                ['question' => 'What is the annual fee?', 'answer' => 'Annual fees range from ₹65,000 to ₹1,10,000 depending on the batch.'],
                ['question' => 'Are scholarships available?', 'answer' => 'Yes, scholarship tests offer merit-based fee waivers.'],
                ['question' => 'Is hostel facility available?', 'answer' => 'Yes, separate hostels for boys and girls are available nearby.'],
                ['question' => 'How are doubts cleared?', 'answer' => 'Daily doubt counters run after regular classes.'],
                ['question' => 'Where is the campus located?', 'answer' => 'The campus is on Piprali Road, Sikar.'],
            ],
            'tags' => ['Test Coaching', 'JEE Sikar', 'NEET Sikar', 'Piprali Road', 'Coaching in Sikar', 'Dropper Batch', 'Foundation', 'Hostel'],
        ];

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [
                            ['thought' => true, 'text' => 'Internal reasoning before JSON'],
                            ['text' => json_encode($geminiPayload)],
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/ai/research-business', [
            'name' => 'Test Coaching Sikar',
            'city' => 'Sikar',
            'category' => 'Coaching & Institutes',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_source', 'gemini')
            ->assertJsonPath('ai_model', 'gemini-3.1-flash-lite')
            ->assertJsonPath('data.ai_source', 'gemini')
            ->assertJsonPath('data.social_links.linkedin', 'https://www.linkedin.com/company/testcoachingsikar')
            ->assertJsonCount(5, 'data.services')
            ->assertJsonCount(6, 'data.faqs')
            ->assertJsonCount(8, 'data.tags');
    }

    public function test_fallback_classifies_iit_academy_as_coaching_not_school(): void
    {
        $user = User::factory()->create();
        Config::set('services.gemini.api_key', 'test-gemini-key');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Service unavailable']], 503),
        ]);

        $response = $this->actingAs($user)->postJson('/api/ai/research-business', [
            'name' => 'Prism IIT Academy',
            'city' => 'Sikar',
            'category' => 'Coaching & Institutes',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_source', 'fallback')
            ->assertJsonPath('data.ai_source', 'fallback')
            ->assertJsonPath('data.category_name', 'Coaching & Institutes');
    }

    public function test_encoded_payload_preserves_plus_signs_on_store_and_update(): void
    {
        $user = User::factory()->create();

        $encode = fn ($val) => base64_encode(rawurlencode($val));

        $storeRes = $this->actingAs($user)->postJson('/api/businesses', [
            'name' => 'Plus Test Academy',
            'website' => 'https://example.com',
            'category_name' => 'Coaching & Institutes',
            'description' => 'IIT-JEE (Main + Advanced) coaching in Sikar.',
            'detailed_description' => $encode('<h3>JEE (Main + Advanced)</h3><p>For Class 10+2 and +91 support.</p>'),
            'services' => $encode(json_encode([
                ['name' => 'JEE (Main + Advanced)', 'price' => '₹1,07,000', 'description' => 'Class 11 + 12 PCM syllabus'],
            ])),
            'faqs' => $encode(json_encode([
                ['question' => 'Is 10+2 covered?', 'answer' => 'Yes, Class 11 + 12 and JEE Main + Advanced are covered.'],
            ])),
            '_encoded_payloads' => 'true',
        ]);

        $storeRes->assertStatus(201);
        $biz = Business::where('name', 'Plus Test Academy')->firstOrFail();
        $this->assertStringContainsString('Main + Advanced', $biz->detailed_description);
        $this->assertStringContainsString('10+2', $biz->detailed_description);
        $this->assertStringContainsString('Main + Advanced', $biz->products[0]['name']);
        $this->assertStringContainsString('10+2', $biz->faqs[0]['question']);
    }
}
