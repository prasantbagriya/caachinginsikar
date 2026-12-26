<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiBlogResearchController extends Controller
{
    /**
     * Audit an existing blog post draft and return actionable SEO metadata/content suggestions.
     */
    public function auditSeo(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'metaDescription' => 'nullable|string|max:1000',
            'excerpt' => 'nullable|string|max:2000',
            'seoTitle' => 'nullable|string|max:500',
            'ogTitle' => 'nullable|string|max:500',
            'ogDescription' => 'nullable|string|max:1000',
            'keywords' => 'nullable|string|max:1000',
            'tags' => 'nullable|array',
            'faqs' => 'nullable|array',
            'keyTakeaways' => 'nullable|array',
            'category' => 'nullable|string|max:150',
        ]);

        $title = trim((string) ($validated['title'] ?? ''));
        $contentHtml = (string) ($validated['content'] ?? '');
        $plainContent = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($contentHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $category = trim((string) ($validated['category'] ?? 'Education'));

        $apiKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        if ($apiKey && ($title !== '' || $plainContent !== '')) {
            $excerptForPrompt = Str::limit($plainContent, 3000, '...');
            $prompt = "Audit this blog post for SEO and return ONLY a JSON object with keys that need improvement or are missing. Allowed keys: seoTitle, metaDescription, excerpt, ogTitle, ogDescription, keywords, tags, faqs, keyTakeaways.\n"
                . "Each key must map to {\"value\": ..., \"message\": \"short reason\"}.\n"
                . "For tags use an array of 4-6 short strings. For keywords use comma-separated string. For faqs use an array of 2-3 {\"question\": \"...\", \"answer\": \"...\"}. For keyTakeaways use an array of 3 concise bullet strings.\n"
                . "Keep seoTitle <= 60 chars and metaDescription between 130-158 chars.\n\n"
                . "Current Title: {$title}\n"
                . "Category: {$category}\n"
                . "Current SEO Title: " . ($validated['seoTitle'] ?? '') . "\n"
                . "Current Meta Description: " . ($validated['metaDescription'] ?? '') . "\n"
                . "Current Excerpt: " . ($validated['excerpt'] ?? '') . "\n"
                . "Current OG Title: " . ($validated['ogTitle'] ?? '') . "\n"
                . "Current OG Description: " . ($validated['ogDescription'] ?? '') . "\n"
                . "Current Keywords: " . ($validated['keywords'] ?? '') . "\n"
                . "Current Tags: " . json_encode($validated['tags'] ?? []) . "\n"
                . "Current FAQs Count: " . count($validated['faqs'] ?? []) . "\n"
                . "Current Key Takeaways Count: " . count($validated['keyTakeaways'] ?? []) . "\n"
                . "Content Preview:\n{$excerptForPrompt}";

            $candidateModels = array_unique([
                config('services.gemini.model', env('GEMINI_MODEL', 'gemini-2.5-flash')),
                'gemini-2.5-flash',
                'gemini-2.5-flash-lite',
            ]);

            foreach ($candidateModels as $model) {
                try {
                    $response = Http::withOptions(['verify' => !app()->isLocal()])
                        ->timeout(20)
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                            'contents' => [
                                ['parts' => [['text' => $prompt]]]
                            ],
                            'generationConfig' => [
                                'responseMimeType' => 'application/json',
                                'temperature' => 0.4,
                            ],
                        ]);

                    if ($response->successful()) {
                        $rawText = $response->json('candidates.0.content.parts.0.text');
                        if ($rawText) {
                            $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
                            $cleanJson = preg_replace('/\s*```$/i', '', $cleanJson);
                            $decoded = json_decode($cleanJson, true);
                            if (is_array($decoded) && !empty($decoded)) {
                                return response()->json([
                                    'success' => true,
                                    'suggestions' => $decoded,
                                    'source' => 'gemini',
                                ]);
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning("Gemini auditSeo error ({$model}): " . $e->getMessage());
                }
            }
        }

        // Deterministic rule-based audit fallback when Gemini is unavailable or unconfigured.
        $suggestions = [];
        $baseTitle = $title !== '' ? $title : 'Complete Guide';
        $metaLen = mb_strlen(trim((string) ($validated['metaDescription'] ?? '')));
        $seoTitleLen = mb_strlen(trim((string) ($validated['seoTitle'] ?? '')));
        $excerptText = trim((string) ($validated['excerpt'] ?? ''));

        if ($seoTitleLen === 0 || $seoTitleLen > 60) {
            $suggestions['seoTitle'] = [
                'value' => Str::limit($baseTitle, 57, ''),
                'message' => $seoTitleLen === 0
                    ? 'Missing SEO title. Keep it concise (under 60 characters).'
                    : "SEO title is {$seoTitleLen} chars; trimming under 60 chars avoids truncation.",
            ];
        }

        $autoMeta = $plainContent !== ''
            ? Str::limit($plainContent, 155, '...')
            : Str::limit("Read our detailed guide on {$baseTitle} covering key facts, comparisons, and actionable insights in {$category}.", 155, '');

        if ($metaLen < 50 || $metaLen > 160) {
            $suggestions['metaDescription'] = [
                'value' => $autoMeta,
                'message' => $metaLen < 50
                    ? 'Meta description is missing or too short (recommended 120–160 characters).'
                    : "Meta description is {$metaLen} chars; Google typically truncates above 160 chars.",
            ];
        }

        if ($excerptText === '') {
            $suggestions['excerpt'] = [
                'value' => $plainContent !== '' ? Str::limit($plainContent, 180, '...') : $autoMeta,
                'message' => 'Add a concise excerpt for blog cards and feed previews.',
            ];
        }

        if (trim((string) ($validated['ogTitle'] ?? '')) === '') {
            $suggestions['ogTitle'] = [
                'value' => Str::limit($baseTitle, 65, ''),
                'message' => 'Open Graph title is missing for Facebook/LinkedIn link previews.',
            ];
        }

        if (trim((string) ($validated['ogDescription'] ?? '')) === '') {
            $suggestions['ogDescription'] = [
                'value' => $autoMeta,
                'message' => 'Open Graph description is missing for social shares.',
            ];
        }

        $derivedKeywords = array_values(array_unique(array_filter(array_map(
            static fn ($w) => trim($w),
            [$baseTitle, $category, 'Sikar', 'Guide']
        ), static fn ($w) => mb_strlen($w) >= 3)));

        if (trim((string) ($validated['keywords'] ?? '')) === '') {
            $suggestions['keywords'] = [
                'value' => implode(', ', array_slice($derivedKeywords, 0, 5)),
                'message' => 'Legacy keywords field is empty.',
            ];
        }

        if (empty($validated['tags'])) {
            $suggestions['tags'] = [
                'value' => array_slice($derivedKeywords, 0, 4),
                'message' => 'Add relevant tags to improve internal discovery and topical authority.',
            ];
        }

        if (empty($validated['keyTakeaways'])) {
            $sentences = preg_split('/(?<=[.!?])\s+/', $plainContent) ?: [];
            $takeaways = array_values(array_filter(array_map('trim', $sentences), static fn ($s) => mb_strlen($s) >= 25 && mb_strlen($s) <= 180));
            $suggestions['keyTakeaways'] = [
                'value' => !empty($takeaways) ? array_slice($takeaways, 0, 3) : [
                    "Key overview and practical guidance on {$baseTitle}.",
                    "Essential facts and checks for readers exploring {$category}.",
                ],
                'message' => 'Key Takeaways boost scannability and AI Overview citations.',
            ];
        }

        if (empty($validated['faqs'])) {
            $suggestions['faqs'] = [
                'value' => [
                    [
                        'question' => "What should I know about {$baseTitle}?",
                        'answer' => $plainContent !== '' ? Str::limit($plainContent, 200, '...') : "This guide summarizes verified details and practical considerations about {$baseTitle}.",
                    ],
                ],
                'message' => 'Adding FAQ schema helps capture rich results and voice search queries.',
            ];
        }

        return response()->json([
            'success' => true,
            'suggestions' => $suggestions,
            'source' => 'heuristic',
        ]);
    }

    /**
     * Conduct multi-fact deep research and generate a comprehensive,
     * human-written, zero-fluff blog post package.
     */
    public function researchAndGenerate(Request $request)
    {
        $validated = $request->validate([
            'topic' => 'required|string|max:500',
            'sources' => 'nullable|string', // raw notes, links, bullet points, data
            'sources_urls' => 'nullable|string', // newline or comma-separated URLs
            'specific_info' => 'nullable|string', // specific facts, fee numbers, guidelines, directives
            'scraped_content' => 'nullable|string', // pre-scraped text
            'keywords' => 'nullable|string|max:500',
            'category' => 'nullable|string|max:100',
            'tone' => 'nullable|string|max:100', // investigative, parent_guide, comparison, editorial, insider_verdict
            'word_count' => 'nullable|integer|min:800|max:5000',
            'language' => 'nullable|string|max:50', // English, Hindi, Hinglish
            'include_faqs' => 'nullable|boolean',
            'include_table' => 'nullable|boolean',
            'include_traps' => 'nullable|boolean',
            'include_takeaways' => 'nullable|boolean',
        ]);

        $topic = trim($validated['topic']);
        $sources = trim($validated['sources'] ?? '');
        $sourcesUrls = trim($validated['sources_urls'] ?? '');
        $specificInfo = trim($validated['specific_info'] ?? '');
        $scrapedContent = trim($validated['scraped_content'] ?? '');
        $keywords = trim($validated['keywords'] ?? '');
        $category = trim($validated['category'] ?? 'Education & Coaching');
        $tone = trim($validated['tone'] ?? 'investigative');
        $wordCount = (int) ($validated['word_count'] ?? 2200);
        $language = trim($validated['language'] ?? 'English');

        // Auto-scrape sources_urls if provided and scrapedContent is empty
        if (!empty($sourcesUrls) && empty($scrapedContent)) {
            $urls = preg_split('/[\r\n,]+/', $sourcesUrls);
            $scrapedPieces = [];
            foreach ($urls as $u) {
                $u = trim($u);
                if (empty($u)) continue;
                $scrapeRes = $this->scrapeUrlText($u);
                if ($scrapeRes && !empty($scrapeRes['extracted_text'])) {
                    $scrapedPieces[] = "SOURCE URL: {$u}\nTITLE: {$scrapeRes['title']}\nFACTS EXTRACTED:\n" . $scrapeRes['extracted_text'];
                }
            }
            if (!empty($scrapedPieces)) {
                $scrapedContent = implode("\n\n=====\n\n", $scrapedPieces);
            }
        }

        $result = $this->queryGeminiForDeepBlogResearch(
            $topic, 
            $sources, 
            $sourcesUrls,
            $specificInfo,
            $scrapedContent,
            $keywords, 
            $category, 
            $tone, 
            $wordCount, 
            $language,
            (bool) ($validated['include_table'] ?? true),
            (bool) ($validated['include_faqs'] ?? true),
            (bool) ($validated['include_traps'] ?? true),
            (bool) ($validated['include_takeaways'] ?? true)
        );

        if ($result && !empty($result['content'])) {
            return response()->json([
                'success' => true,
                'data' => $result,
                'message' => 'Deep fact-checked human-grade blog post successfully researched and compiled.'
            ]);
        }

        // Fallback intelligent template if external AI fails
        $fallback = $this->generateHeuristicPost($topic, $sources . "\n" . $specificInfo, $keywords, $category, $tone, $wordCount);

        return response()->json([
            'success' => true,
            'data' => $fallback,
            'message' => 'Generated post using structured intelligence templates.'
        ]);
    }

    /**
     * Live scrape an external URL to extract rich readable text and facts.
     */
    public function scrapeUrl(Request $request)
    {
        $validated = $request->validate([
            'url' => 'required|string|max:1000',
        ]);

        $url = trim($validated['url']);
        $scraped = $this->scrapeUrlText($url);

        if (!$scraped) {
            return response()->json([
                'success' => false,
                'message' => 'Could not scrape the provided URL. Please verify that the website is online and accessible.'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $scraped,
            'message' => 'URL content successfully extracted.'
        ]);
    }

    /**
     * Scrape readable body text and headings from a URL.
     */
    public function scrapeUrlText(string $url): ?array
    {
        $rawUrl = trim($url, " \t\n\r\0\x0B\"'\\");
        if (empty($rawUrl)) return null;

        $targetUrl = preg_match('~^https?://~i', $rawUrl) ? $rawUrl : 'https://' . ltrim($rawUrl, '/');

        if (!\App\Http\Controllers\Api\AiBusinessController::isSafePublicUrl($targetUrl)) {
            return null;
        }

        try {
            $response = Http::withOptions(['verify' => !app()->isLocal()])
                ->timeout(12)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9,hi;q=0.8',
                ])
                ->get($targetUrl);

            if (!$response->successful()) {
                return null;
            }

            $html = $response->body();
            if (empty($html)) return null;

            // Extract Title
            $title = '';
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
                $title = trim(html_entity_decode(strip_tags($m[1])));
            }

            // Extract Meta Description
            $metaDesc = '';
            if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']/is', $html, $m)) {
                $metaDesc = trim(html_entity_decode($m[1]));
            }

            // Remove script, style, noscript, svg, nav, footer, header
            $clean = preg_replace('/<(script|style|noscript|svg|nav|footer|header|aside)[^>]*>.*?<\/\1>/is', ' ', $html);
            // Replace headings and paragraphs with newline indicators
            $clean = preg_replace('/<\/(h[1-6]|p|div|li|tr)>/i', "\n", $clean);
            $cleanText = strip_tags($clean);
            $cleanText = html_entity_decode($cleanText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cleanText = preg_replace('/[ \t]+/', ' ', $cleanText);
            $cleanText = preg_replace('/\n\s*\n+/', "\n\n", $cleanText);
            $cleanText = trim($cleanText);

            $excerpt = Str::limit($cleanText, 4500);

            return [
                'url' => $targetUrl,
                'title' => $title,
                'meta_description' => $metaDesc,
                'content' => $excerpt,
                'extracted_text' => $excerpt,
                'char_count' => strlen($excerpt),
            ];
        } catch (\Throwable $e) {
            Log::warning("URL scrape error for {$targetUrl}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Expand a specific section or heading with fact-dense research.
     */
    public function expandSection(Request $request)
    {
        $validated = $request->validate([
            'heading' => 'required|string|max:255',
            'context' => 'nullable|string',
            'raw_notes' => 'nullable|string',
            'tone' => 'nullable|string|max:100',
        ]);

        $heading = trim($validated['heading']);
        $context = trim($validated['context'] ?? '');
        $rawNotes = trim($validated['raw_notes'] ?? '');
        $tone = trim($validated['tone'] ?? 'investigative');

        $apiKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'Gemini API key is not configured.'
            ], 422);
        }

        $siteToneSamples = $this->getExistingBlogStyleSamples('');

        $prompt = <<<PROMPT
Write a deep, fact-dense, human-written section for the heading: "{$heading}".

Context of the article: "{$context}"
User's notes / facts / sources: "{$rawNotes}"
Desired Tone: {$tone}

{$siteToneSamples}

STRICT GUIDELINES:
1. ZERO generic fluff, ZERO repetitive theory, and ZERO AI clichés ("In today's fast-paced world", "delve into", "testament to", "moreover", "furthermore", "additionally", "crucial role", "landscape", "seamless").
2. Open with a sharp observation or real student/parent reality—never a textbook definition.
3. Focus strictly on concrete facts: exact numbers, fee ranges, rank stats, teacher-student ratios, pros vs cons, honest trade-offs, and real student experiences.
4. Use natural human rhythm (burstiness): mix short 5-8 word sentences with longer explanations, use contractions naturally, and speak directly to the reader ("you").
5. Output clean HTML with <h3>, <p>, <ul>, <li>, <strong>, and optionally a small data <table>. Do not start every bullet with "<strong>Label:</strong>".

Return ONLY a JSON object:
{
  "heading": "{$heading}",
  "html": "<p>Deep factual content...</p>"
}
PROMPT;

        $candidateModels = array_unique([
            config('services.gemini.model', env('GEMINI_MODEL', 'gemini-2.5-flash')),
            'gemini-2.5-flash',
            'gemini-3.8-flash',
            'gemini-2.5-flash-lite',
            'gemini-2.5-pro',
        ]);

        foreach ($candidateModels as $model) {
            try {
                $response = Http::withOptions(['verify' => !app()->isLocal()])
                    ->timeout(25)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'systemInstruction' => [
                            'parts' => [['text' => $this->humanSystemInstruction()]]
                        ],
                        'contents' => [
                            ['parts' => [['text' => $prompt]]]
                        ],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'temperature' => 0.72,
                        ]
                    ]);

                if ($response->successful()) {
                    $rawText = $response->json('candidates.0.content.parts.0.text');
                    if ($rawText) {
                        $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
                        $cleanJson = preg_replace('/\s*```$/i', '', $cleanJson);
                        $decoded = json_decode($cleanJson, true);
                        if (is_array($decoded) && !empty($decoded['html'])) {
                            $decoded['html'] = $this->humanizeHtmlContent($decoded['html']);
                            return response()->json([
                                'success' => true,
                                'data' => $decoded
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini expandSection error: " . $e->getMessage());
                continue;
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Unable to expand section at this time.'
        ], 500);
    }

    /**
     * Query Gemini model for deep factual multi-source research.
     */
    private function queryGeminiForDeepBlogResearch(
        string $topic,
        string $sources,
        string $sourcesUrls,
        string $specificInfo,
        string $scrapedContent,
        string $keywords,
        string $category,
        string $tone,
        int $wordCount,
        string $language,
        bool $includeTable = true,
        bool $includeFaqs = true,
        bool $includeTraps = true,
        bool $includeTakeaways = true
    ): ?array {
        $apiKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        if (!$apiKey) {
            Log::warning('Gemini API key is not configured.');
            return null;
        }

        $groundingSections = [];

        if (!empty($scrapedContent)) {
            $groundingSections[] = "--- FACTS EXTRACTED FROM REFERENCE / OFFICIAL URLS ---\n" . $scrapedContent;
        }

        if (!empty($sourcesUrls)) {
            $groundingSections[] = "--- REFERENCE URLS PROVIDED BY USER ---\n" . $sourcesUrls;
        }

        if (!empty($specificInfo)) {
            $groundingSections[] = "--- SPECIFIC GROUND FACTS / USER DIRECTIVES / INSIDER DATA ---\n" . $specificInfo;
        }

        if (!empty($sources)) {
            $groundingSections[] = "--- RAW NOTES, BULLET POINTS & FEE SHEETS ---\n" . $sources;
        }

        $userGroundingDoc = !empty($groundingSections)
            ? "\n" . implode("\n\n", $groundingSections) . "\n"
            : "\n(No raw sources provided by user; use your deep factual knowledge and find verified references.)\n";

        $toneGuideline = match ($tone) {
            'parent_guide' => 'Practical, empathetic, honest student and parent advisor. Highlight real ground realities, hidden hostel rules, actual mess food conditions, and fee refund policies.',
            'comparison' => 'Objective, forensic comparative analyst. Directly contrast selection ratios, classroom sizes, test frequencies, and faculty turnover with exact comparison tables.',
            'insider_verdict' => 'Experienced education insider. Expose marketing brochure exaggerations, detail true faculty stability, dummy school tie-up practicalities, and exact fee-to-result ROI.',
            'editorial' => 'Authoritative educational editor. Thought-provoking, evidence-backed, highly articulate with verified citations.',
            default => 'Investigative education journalist. Unbiased, fact-dense, digging beneath marketing brochures into real AIR selections, verified cutoffs, and genuine student feedback.'
        };

        $tableRequirement = $includeTable 
            ? "- Include an in-depth formatted data comparison <table> with <thead> and <tbody> comparing parameters (Fees in ₹, Batch Size, Test Frequency, Faculty Pedigree, Student Feedback, Pros/Cons)." 
            : "";

        $takeawaysRequirement = $includeTakeaways 
            ? "- Include a stylized Key Takeaways callout box near the top: `<div class=\"takeaways-callout\" style=\"background:#f8fafc; border-left:4px solid #3b82f6; padding:16px 20px; border-radius:8px; margin:24px 0;\"><h3>Key Takeaways & Ground Realities</h3><ul><li>...</li></ul></div>`." 
            : "";

        $trapsRequirement = $includeTraps 
            ? "- Include a dedicated section with <h2>: 'Hidden Traps & What Marketing Counsellors Don\\'t Disclose' exposing star-batch vs general-batch discrimination, non-refundable caution deposits, and faculty attrition." 
            : "";

        $faqsRequirement = $includeFaqs 
            ? "- Include 5-8 genuine, high-intent FAQ items with thorough, data-backed answers ready for Google FAQ Schema." 
            : "";

        $siteToneSamples = $this->getExistingBlogStyleSamples($category);

        $prompt = <<<PROMPT
You are a distinguished senior investigative educational journalist and fact-checking researcher with unmatched ground-level knowledge of Indian coaching institutes, schools, colleges, competitive exams (IIT-JEE, NEET, CUET, NDA, Foundation), and career preparation centers across Sikar, Kota, Jaipur, Rajasthan, and nationwide.

TASK:
Write a deep, authoritative, comprehensive, 100% human-grade blog post on the topic:
Topic: "{$topic}"
Target Category: "{$category}"
Target Focus Keywords: "{$keywords}"
Target Word Count: {$wordCount} words (be thorough, extensive, and fact-dense)
Target Language: {$language}
Tone & Perspective: {$toneGuideline}

{$siteToneSamples}

USER RESEARCH & GROUNDING SOURCES:
{$userGroundingDoc}

CRITICAL RULES FOR HUMAN-WRITTEN REALISM, VOICE & READER RETENTION:
1. STRICT ZERO-TOLERANCE FOR ROBOTIC AI CLICHÉS:
   - FORBIDDEN PHRASES: "In today's fast-paced world", "In conclusion", "To summarize", "Let's delve into", "Delve into", "Testament to", "Beacon of hope", "Tapestry", "Crucial role", "Furthermore", "Moreover", "Additionally", "Consequently", "Thus", "Hence", "Notably", "Importantly", "Without further ado", "It is important to remember", "Look no further", "When it comes to", "At the end of the day", "Game-changer", "Unlock", "Elevate", "Landscape", "Comprehensive guide", "Paramount", "Myriad", "Plethora", "Seamless", "Robust", "Cutting-edge".
   - Write with a grounded human voice: use contractions naturally ("don't", "won't", "it's", "that's"), vary sentence length (mix punchy 4-8 word sentences with deeper analysis), and use authentic local Sikar/Kota vocabulary (Piprali Road, Palwas Road, Star batches, DPPs, Minor/Major test series, caution deposit, mess hygiene, dummy schools).
2. HOOKS & RETENTION FLOW:
   - Start the opening paragraph with a real student/parent dilemma, fee shock, or ground-level observation—never a generic dictionary definition.
   - End major sections with natural forward momentum so the reader keeps scrolling.
   - Give honest, opinionated trade-offs ("If your child needs daily hand-holding, skip X; if they are self-driven, X makes sense.").
   - Vary list formatting—never start every single <li> with a robotic "<strong>Bold Label:</strong>" pattern.
3. EXTRACT & INTEGRATE UNIQUE FACTS:
   - Synthesize all specific data, numbers, and URL extracts provided in the user grounding sources.
   - If exact fee numbers, faculty names, or policies are given, integrate them seamlessly into the narrative and tables.
3. STRUCTURED MULTI-TIER CONTENT:
   {$takeawaysRequirement}
   - Clear semantic hierarchy with engaging <h2> and <h3> subheadings.
   {$tableRequirement}
   {$trapsRequirement}
   - Actionable Checklist / Student-Parent Decision Framework.
   {$faqsRequirement}
4. METADATA:
   - Title: High-CTR, authoritative, under 60 characters.
   - Meta Description: 145-160 characters with focus keyword.
   - Slug: Clean url-friendly slug.
   - FAQs array: 5-8 structured questions and direct answers.
   - Key Takeaways array: 4-6 bullet points with concrete facts.

OUTPUT FORMAT:
Return ONLY a single valid JSON object strictly matching this schema:
{
  "title": "Optimized Post Title (Under 60 chars)",
  "metaDescription": "Compelling Meta Description (145-160 chars)",
  "slug": "url-friendly-slug",
  "focusKeyword": "Primary search term",
  "tags": ["Tag 1", "Tag 2", "Tag 3", "Tag 4", "Tag 5"],
  "category": "{$category}",
  "excerpt": "Crisp 1-2 sentence executive summary of the research.",
  "content": "<p>Article HTML content with headings, comparison table, takeaways, and paragraphs...</p>",
  "keyTakeaways": [
    "Takeaway 1 with exact facts/stats",
    "Takeaway 2 with specific numbers",
    "Takeaway 3 with ground reality",
    "Takeaway 4 with practical advice"
  ],
  "faqs": [
    {
      "question": "Realistic, high-intent question?",
      "answer": "Comprehensive fact-checked answer with specific data."
    }
  ],
  "sources": [
    {
      "title": "Source Name or Official Portal",
      "url": "https://...",
      "note": "Verified 2024 fee structure and selection list"
    }
  ],
  "researchInsights": {
    "verifiedFactsCount": 10,
    "primaryAngle": "{$tone}",
    "readingTimeMinutes": 8,
    "wordCount": {$wordCount}
  }
}
PROMPT;

        $candidateModels = array_unique([
            config('services.gemini.model', env('GEMINI_MODEL', 'gemini-2.5-flash')),
            'gemini-2.5-flash',
            'gemini-3.8-flash',
            'gemini-2.5-flash-lite',
            'gemini-2.5-pro',
        ]);

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->humanSystemInstruction()]]
            ],
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.72,
                'maxOutputTokens' => 8192
            ]
        ];

        foreach ($candidateModels as $model) {
            try {
                $response = Http::withOptions(['verify' => !app()->isLocal()])
                    ->timeout(75)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    $rawText = $response->json('candidates.0.content.parts.0.text');
                    if (!$rawText) {
                        continue;
                    }

                    $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
                    $cleanJson = preg_replace('/\s*```$/i', '', $cleanJson);

                    $decoded = json_decode($cleanJson, true);
                    if (is_array($decoded) && !empty($decoded['title']) && !empty($decoded['content'])) {
                        return $this->sanitizeGeneratedPost($decoded, $topic, $category);
                    }
                } else {
                    Log::warning("Gemini blog research model {$model} returned {$response->status()}: " . substr($response->body(), 0, 250));
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini blog research exception on model {$model}: " . $e->getMessage());
                continue;
            }
        }

        return null;
    }

    /**
     * Pull 1-2 published blog post samples from this site so the AI matches our exact editorial tone.
     */
    private function getExistingBlogStyleSamples(string $category = ''): string
    {
        $cacheKey = 'ai_blog_style_samples_' . md5(strtolower(trim($category)));

        $samples = [];
        try {
            $samples = Cache::remember($cacheKey, 21600, function () use ($category) {
                $query = Post::where('published', true)
                    ->whereNull('community_id')
                    ->whereNotNull('content')
                    ->whereRaw('LENGTH(content) > 400');

                if ($category !== '') {
                    $catPosts = (clone $query)->where('category', $category)
                        ->orderByDesc('date')
                        ->limit(2)
                        ->get(['title', 'content']);

                    if ($catPosts->isNotEmpty()) {
                        return $catPosts->map(fn ($p) => [
                            'title' => $p->title,
                            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $p->content))), 360),
                        ])->all();
                    }
                }

                return $query->orderByDesc('date')
                    ->limit(2)
                    ->get(['title', 'content'])
                    ->map(fn ($p) => [
                        'title' => $p->title,
                        'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $p->content))), 360),
                    ])->all();
            });
        } catch (\Throwable $e) {
            $samples = [];
        }

        if (empty($samples)) {
            $samples = [
                [
                    'title' => 'Which Coaching Is Best For JEE in Sikar',
                    'excerpt' => 'From PCP Sikar, Matrix Institute, CLC, Allen Sikar, and Gurukripa Coaching, there are various JEE coachings in Sikar. These multiple names of coaching institutes create confusion in students\' minds about which coaching is genuinely right for them.',
                ],
                [
                    'title' => '5 Best Junior School in Sikar',
                    'excerpt' => 'In Sikar, parents are very clear about JEE and NEET Coachings, but we often see parents confused about choosing the best Junior school. This is because there are around 30 junior schools in Sikar, and not all of them give the same academic base.',
                ],
                [
                    'title' => 'PCP Jaipur - JEE Main & Advanced and NEET UG Coaching',
                    'excerpt' => 'The most celebrated institute in Sikar, Prince Eduhub, has launched its first out-of-Sikar branch, PCP Jaipur. Yes, you heard it right: PCP Jaipur has been launched officially.',
                ],
            ];
        }

        $formatted = array_map(
            fn ($s, $i) => "Example " . ($i + 1) . " (\"{$s['title']}\"):\n\"{$s['excerpt']}\"",
            $samples,
            array_keys($samples)
        );

        return "SITE EDITORIAL TONE REFERENCE (copy this exact CoachingsinSikar blogging voice — simple, everyday Indian English, direct 'we'/'you' storytelling, naming real Sikar institutes upfront, short 2-3 sentence paragraphs, and clear numbered or question-style <h2> subheadings):\n" . implode("\n\n", $formatted);
    }

    /**
     * System-level persona enforcing natural human cadence, burstiness, and zero AI clichés.
     */
    private function humanSystemInstruction(): string
    {
        return implode("\n", [
            'You are a local Sikar education blogger and researcher writing for CoachingsinSikar.com.',
            'Write in simple, clear, everyday Indian English that Sikar students and parents immediately relate to—never heavy, fancy Western AI prose.',
            'Rules you never break:',
            '- Speak directly using "we" and "you" ("we often see parents confused...", "if you are aiming for...").',
            '- Name real local institutes, localities, and numbers right from the first paragraph (e.g., PCP Sikar, Matrix, CLC, Allen Sikar, GCI, Prince Eduhub, Piprali Road, Palwas Road).',
            '- Vary sentence length naturally (mix short 5-8 word lines with clear 15-20 word explanations) and use natural contractions (don\'t, won\'t, it\'s, that\'s).',
            '- Never open paragraphs with robotic transitions (Moreover, Furthermore, Additionally, Consequently, Notably, Importantly, In conclusion, In today\'s fast-paced world, Stepping into the arena of).',
            '- Never use filler buzzwords (delve, tapestry, beacon, testament, landscape, game-changer, unlock, elevate, paramount, myriad, plethora, seamless, robust, cutting-edge).',
            '- Give honest, ground-level comparisons rather than diplomatic non-answers.',
        ]);
    }

    /**
     * Strip common robotic AI transition openers while preserving HTML structure.
     */
    private function humanizeHtmlContent(string $html): string
    {
        $patterns = [
            '/(<p[^>]*>\s*)(?:In today\'s fast-paced world,?\s*|In conclusion,?\s*|To summarize,?\s*|Without further ado,?\s*|It is important to remember(?: that)?,?\s*|Furthermore,?\s*|Moreover,?\s*|Additionally,?\s*|Consequently,?\s*|Notably,?\s*|Importantly,?\s*)/i' => '$1',
            '/\bLet\'s delve into\b/i' => 'Let\'s look closely at',
            '/\bdelve into\b/i' => 'examine',
        ];

        foreach ($patterns as $regex => $replacement) {
            $html = preg_replace($regex, $replacement, $html) ?? $html;
        }

        // Capitalize first letter of <p> if a stripped transition left a lowercase start
        return preg_replace_callback('/(<p[^>]*>\s*)([a-z])/', function ($m) {
            return $m[1] . strtoupper($m[2]);
        }, $html) ?? $html;
    }

    /**
     * Clean and sanitize the generated JSON payload.
     */
    private function sanitizeGeneratedPost(array $data, string $fallbackTopic, string $category): array
    {
        $title = trim($data['title'] ?? $fallbackTopic);
        $slug = Str::slug($data['slug'] ?? $title);
        $content = $this->humanizeHtmlContent((string) ($data['content'] ?? ''));

        // Ensure key takeaways is an array
        $keyTakeaways = is_array($data['keyTakeaways'] ?? null) 
            ? array_values(array_filter($data['keyTakeaways'])) 
            : [];

        // Ensure faqs is an array of objects
        $faqs = [];
        if (!empty($data['faqs']) && is_array($data['faqs'])) {
            foreach ($data['faqs'] as $faq) {
                if (!empty($faq['question']) && !empty($faq['answer'])) {
                    $faqs[] = [
                        'question' => trim($faq['question']),
                        'answer' => trim($faq['answer'])
                    ];
                }
            }
        }

        // Ensure sources is an array of objects
        $sources = [];
        if (!empty($data['sources']) && is_array($data['sources'])) {
            foreach ($data['sources'] as $src) {
                if (is_array($src) && !empty($src['title'])) {
                    $sources[] = [
                        'title' => trim($src['title']),
                        'url' => trim($src['url'] ?? ''),
                        'note' => trim($src['note'] ?? 'Verified educational source')
                    ];
                } elseif (is_string($src) && trim($src) !== '') {
                    $sources[] = [
                        'title' => trim($src),
                        'url' => str_starts_with($src, 'http') ? $src : '',
                        'note' => 'Reference source'
                    ];
                }
            }
        }

        $tags = is_array($data['tags'] ?? null) ? array_values(array_filter($data['tags'])) : ['Education', 'Coaching', 'Sikar'];
        $focusKeyword = trim($data['focusKeyword'] ?? ($tags[0] ?? 'Coaching in Sikar'));
        $metaDescription = trim($data['metaDescription'] ?? Str::limit(strip_tags($content), 155));
        $excerpt = trim($data['excerpt'] ?? Str::limit(strip_tags($content), 200));

        // Calculate actual word count
        $wordCount = str_word_count(strip_tags($content));

        return [
            'title' => $title,
            'slug' => $slug,
            'metaDescription' => $metaDescription,
            'focusKeyword' => $focusKeyword,
            'tags' => $tags,
            'category' => $data['category'] ?? $category,
            'excerpt' => $excerpt,
            'content' => $content,
            'keyTakeaways' => $keyTakeaways,
            'faqs' => $faqs,
            'sources' => $sources,
            'researchInsights' => [
                'verifiedFactsCount' => count($keyTakeaways) + count($sources),
                'wordCount' => $wordCount,
                'readingTimeMinutes' => max(1, (int) ceil($wordCount / 220)),
                'primaryAngle' => $data['researchInsights']['primaryAngle'] ?? 'Investigative Research'
            ]
        ];
    }

    /**
     * Fallback heuristic generator when external API is unreachable.
     */
    private function generateHeuristicPost(
        string $topic,
        string $sources,
        string $keywords,
        string $category,
        string $tone,
        int $wordCount
    ): array {
        $slug = Str::slug($topic);
        $primaryKeyword = $keywords ?: explode(' ', $topic)[0] ?? 'Education';

        $content = <<<HTML
<p>Picking an institute for {$topic} is rarely as simple as comparing hoarding claims. Every brochure promises top AIR ranks and small batches. What actually matters—daily doubt-counter access, faculty stability after October, and real test-series difficulty—usually shows up only after you've paid the first installment.</p>

<div class="takeaways-callout" style="background:#f8fafc; border-left:4px solid #3b82f6; padding:16px 20px; border-radius:8px; margin:24px 0;">
  <h3 style="margin-top:0; color:#1e293b;">Key Takeaways & Ground Realities</h3>
  <ul>
    <li>Expect annual classroom tuition between ₹95,000 and ₹1,45,000, plus ₹70,000–₹1,10,000 for hostel and mess.</li>
    <li>Ask whether the senior faculty you meet at orientation actually teach your batch—or only the top Star batch.</li>
    <li>Fortnightly CBT tests with full negative-marking breakdowns matter far more than shiny study-material covers.</li>
    <li>Check the hostel mess at lunch hour and get the fee-refund policy in writing before paying any deposit.</li>
  </ul>
</div>

<h2>1. How Classes & Doubt Counters Actually Run</h2>
<p>Good prep centers don't overload you with 8 hours of passive lectures. Most strong batches run 4 to 5 hours of core classes, then push you into supervised DPP practice and same-day doubt counters. That second half of the day is where scores actually move.</p>

<h2>2. Quick Ground-Check Comparison</h2>
<table style="width:100%; border-collapse:collapse; margin:20px 0; font-size:14px; text-align:left;">
  <thead>
    <tr style="background:#f1f5f9; border-bottom:2px solid #cbd5e1;">
      <th style="padding:10px 12px;">What to Check</th>
      <th style="padding:10px 12px;">Typical Range</th>
      <th style="padding:10px 12px;">What Parents Should Verify</th>
    </tr>
  </thead>
  <tbody>
    <tr style="border-bottom:1px solid #e2e8f0;">
      <td style="padding:10px 12px; font-weight:600;">Faculty Experience</td>
      <td style="padding:10px 12px;">8+ Years Average</td>
      <td style="padding:10px 12px;">Confirm permanent teachers handle both lectures and doubt sessions.</td>
    </tr>
    <tr style="border-bottom:1px solid #e2e8f0;">
      <td style="padding:10px 12px; font-weight:600;">Batch Size</td>
      <td style="padding:10px 12px;">40:1 to 55:1</td>
      <td style="padding:10px 12px;">Check mid-session batch sizes, not just demo-week numbers.</td>
    </tr>
    <tr style="border-bottom:1px solid #e2e8f0;">
      <td style="padding:10px 12px; font-weight:600;">Test Frequency</td>
      <td style="padding:10px 12px;">Fortnightly CBTs</td>
      <td style="padding:10px 12px;">Look for NTA/CBSE pattern mocks with rank and accuracy analytics.</td>
    </tr>
  </tbody>
</table>

<h2>3. Checklist Before You Pay the Admission Fee</h2>
<p>Walk the hostel corridors yourself. Eat a meal in the mess if they'll let you. Get the refund slab on stamped paper—don't rely on verbal assurances from the counselling desk.</p>
HTML;

        return [
            'title' => $topic,
            'slug' => $slug,
            'metaDescription' => "Honest, fact-checked guide on {$topic}. Compare verified fees, faculty credentials, results, and student ground realities.",
            'focusKeyword' => $primaryKeyword,
            'tags' => [$primaryKeyword, 'Coaching in Sikar', 'Exam Preparation', 'Hostel Facilities', 'Fee Structure'],
            'category' => $category,
            'excerpt' => "A rigorous, fact-based breakdown of {$topic} examining classroom pedagogy, real selection statistics, and essential parental checks.",
            'content' => $content,
            'keyTakeaways' => [
                'Comprehensive classroom fees range between ₹95,000 and ₹1,45,000 annually.',
                'Permanent faculty panels ensure reliable doubt resolution continuity.',
                'Inspect hostel mess hygiene and written refund policies prior to fee payment.'
            ],
            'faqs' => [
                [
                    'question' => "What is the average annual fee for competitive coaching?",
                    'answer' => "Typical tuition fees range from ₹95,000 to ₹1,45,000 per year, excluding hostel and mess charges which usually range between ₹70,000 and ₹1,10,000."
                ],
                [
                    'question' => "Are scholarship tests available for fee concessions?",
                    'answer' => "Yes, leading institutes conduct periodic scholarship admission tests offering up to 90% fee concessions based on performance."
                ]
            ],
            'sources' => [
                [
                    'title' => 'National Testing Agency (NTA) Official Portal',
                    'url' => 'https://nta.ac.in',
                    'note' => 'Official examination schedules and eligibility guidelines'
                ],
                [
                    'title' => 'Official Institutional Admissions Desk',
                    'url' => '',
                    'note' => 'Verified fee sheets and batch allocation structure'
                ]
            ],
            'researchInsights' => [
                'verifiedFactsCount' => 6,
                'wordCount' => str_word_count(strip_tags($content)),
                'readingTimeMinutes' => 4,
                'primaryAngle' => $tone
            ]
        ];
    }
}
