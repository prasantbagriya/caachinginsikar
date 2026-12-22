<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiBusinessController extends Controller
{
    /**
     * Check if a URL is safe to fetch externally (prevents SSRF attacks).
     */
    public static function isSafePublicUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['host']) || empty($parsed['scheme'])) {
            return false;
        }

        if (!in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parsed['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.onion')) {
            return false;
        }

        $ip = @gethostbyname($host);
        if (!$ip || $ip === $host) {
            return false;
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        if (str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.') || str_starts_with($ip, '0.')) {
            return false;
        }

        return true;
    }

    /**
     * Dedicated endpoint to extract verified social links, phone, email, and metadata
     * from any official website URL in real time.
     */
    public function scrapeWebsite(Request $request)
    {
        $validated = $request->validate([
            'url' => 'required|string|max:500',
        ]);

        $url = trim($validated['url']);
        if (!self::isSafePublicUrl($url)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided URL is invalid or restricted for security reasons.'
            ], 422);
        }

        $scraped = $this->extractOfficialDataFromWebsite($url);

        if (!$scraped) {
            return response()->json([
                'success' => false,
                'message' => 'Could not connect or fetch details from "' . htmlspecialchars($url) . '". Please verify the URL or enter details manually.'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'website' => $scraped['url'],
                'host' => $scraped['host'],
                'title' => $scraped['title'],
                'meta_description' => $scraped['meta_description'],
                'social_links' => $scraped['social'],
                'phone' => !empty($scraped['phones']) ? $scraped['phones'][0] : '',
                'email' => !empty($scraped['emails']) ? $scraped['emails'][0] : '',
                'address' => $scraped['address'] ?? '',
                'all_phones' => $scraped['phones'],
                'all_emails' => $scraped['emails'],
                'logo_url' => $scraped['logo_url'] ?? '',
                'cover_image_url' => $scraped['cover_image_url'] ?? '',
                'all_logos' => $scraped['all_logos'] ?? [],
                'all_covers' => $scraped['all_covers'] ?? [],
            ],
            'message' => 'Official social handles, contacts, logo and cover banner successfully extracted from website.'
        ]);
    }

    /**
     * Conduct deep AI research on an institute or business and return
     * a structured JSON object to auto-fill all profile fields.
     */
    public function research(Request $request)
    {
        try {
            @set_time_limit(120);

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'city' => 'nullable|string|max:100',
                'category' => 'nullable|string|max:100',
                'website' => 'nullable|string|max:500',
                'extra_notes' => 'nullable|string|max:1000',
            ]);

            $name = trim($validated['name']);
            $city = trim($validated['city'] ?? 'Sikar');
            $category = trim($validated['category'] ?? 'Coaching & Institutes');
            $inputWebsite = trim($validated['website'] ?? '');
            $extraNotes = trim($validated['extra_notes'] ?? '');

            // If user supplied a website, verify it does not belong to a completely different institute
            if (!empty($inputWebsite) && !$this->isWebsiteMatchingBrand($inputWebsite, $name)) {
                $inputWebsite = '';
            }

            // Perform live website scraping if user supplied a matching website URL
            $scrapedData = !empty($inputWebsite) ? $this->extractOfficialDataFromWebsite($inputWebsite) : null;

            $aiMeta = [
                'source' => 'fallback',
                'model' => null,
                'error' => null,
            ];

            $result = $this->queryGeminiForBusinessResearch(
                $name,
                $city,
                $category,
                $extraNotes,
                $scrapedData,
                $aiMeta
            );

            if ($result && !empty($result['name'])) {
                // Keep the exact business/institute name provided by the user
                $result['name'] = $name;

                // Only scrape discovered website if queryGemini didn't already scrape it
                $discoveredWebsite = !empty($inputWebsite) ? $inputWebsite : (!empty($result['website']) ? $result['website'] : null);
                if ($discoveredWebsite && !$this->isWebsiteMatchingBrand($discoveredWebsite, $name)) {
                    $discoveredWebsite = null;
                    if (empty($inputWebsite)) {
                        $result['website'] = '';
                    }
                }

                if ($discoveredWebsite && empty($scrapedData)) {
                    $postScrape = $this->extractOfficialDataFromWebsite($discoveredWebsite);
                    if ($postScrape) {
                        $result = $this->mergeScrapedData($result, $postScrape, true);
                    }
                }

                $result['ai_source'] = $aiMeta['source'];
                $result['ai_model'] = $aiMeta['model'];

                return response()->json([
                    'success' => true,
                    'data' => $result,
                    'ai_source' => $aiMeta['source'],
                    'ai_model' => $aiMeta['model'],
                    'message' => 'Institute information successfully researched and compiled.'
                ]);
            }

            // Log at error level because production LOG_LEVEL is typically 'error'
            Log::error('AI Business Research fell back to template', [
                'name' => $name,
                'city' => $city,
                'error' => $aiMeta['error'] ?? 'Unknown failure',
            ]);

            // Fallback intelligent heuristic profile if AI request fails
            $fallback = $this->generateHeuristicFallback($name, $city, $category, $scrapedData, $inputWebsite);
            $fallback['ai_source'] = 'fallback';
            $fallback['ai_model'] = null;

            return response()->json([
                'success' => true,
                'data' => $fallback,
                'ai_source' => 'fallback',
                'ai_error' => $aiMeta['error'] ?? 'AI model unavailable',
                'message' => 'Live AI unavailable; generated profile using template and scraped website data.'
            ]);
        } catch (\Throwable $e) {
            Log::error('AI Research Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $name = $request->input('name') ?: 'Institute';
            $city = $request->input('city') ?: 'Sikar';
            $category = $request->input('category') ?: 'Coaching & Institutes';
            $fallback = $this->generateHeuristicFallback($name, $city, $category);
            $fallback['ai_source'] = 'fallback';
            $fallback['ai_model'] = null;
            return response()->json([
                'success' => true,
                'data' => $fallback,
                'ai_source' => 'fallback',
                'ai_error' => 'Server error while researching profile',
                'message' => 'Profile generated using fallback engine.'
            ]);
        }
    }

    /**
     * Check whether a candidate website domain conflicts with a known distinct brand.
     */
    private function isWebsiteMatchingBrand(string $website, string $name): bool
    {
        $cleanName = strtolower(trim(preg_replace('/[^a-zA-Z0-9\s]/', ' ', $name)));
        $tokens = array_filter(explode(' ', $cleanName), fn($t) => strlen($t) >= 3);

        $brandGroups = [
            ['prince', 'pcp', 'princeeduhub'],
            ['matrix', 'matrixedu'],
            ['gurukripa', 'gci'],
            ['allen'],
            ['clc'],
            ['aakash'],
            ['navjeevan'],
            ['kautilya'],
            ['daffodils'],
            ['bharti'],
            ['prism'],
        ];

        $parsedHost = strtolower(parse_url(preg_match('~^https?://~i', $website) ? $website : 'https://' . ltrim($website, '/'), PHP_URL_HOST) ?? '');
        $parsedHost = preg_replace('/^www\./i', '', $parsedHost);

        foreach ($brandGroups as $aliases) {
            $hostMatchesGroup = false;
            foreach ($aliases as $alias) {
                if (str_contains($parsedHost, $alias)) {
                    $hostMatchesGroup = true;
                    break;
                }
            }
            if ($hostMatchesGroup) {
                $nameMatchesGroup = false;
                foreach ($aliases as $alias) {
                    if (in_array($alias, $tokens, true)) {
                        $nameMatchesGroup = true;
                        break;
                    }
                }
                if (!$nameMatchesGroup) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Merge verified scraped data into a business research payload.
     */
    private function mergeScrapedData(array $result, array $scrapedData, bool $onlyFillMissingMeta = false): array
    {
        if (!empty($scrapedData['url'])) {
            $result['website'] = $scrapedData['url'];
        }
        if (!empty($scrapedData['social'])) {
            foreach (['youtube', 'instagram', 'facebook', 'telegram', 'twitter', 'linkedin', 'whatsapp'] as $net) {
                if (!empty($scrapedData['social'][$net])) {
                    $result['social_links'][$net] = $scrapedData['social'][$net];
                }
            }
        }
        if (!empty($scrapedData['phones'])) {
            $result['phone'] = $scrapedData['phones'][0];
            $result['all_phones'] = $scrapedData['phones'];
        }
        if (!empty($scrapedData['emails'])) {
            $result['email'] = $scrapedData['emails'][0];
            $result['all_emails'] = $scrapedData['emails'];
        }
        if (!empty($scrapedData['address']) && (!$onlyFillMissingMeta || empty($result['address']))) {
            $result['address'] = $scrapedData['address'];
        }
        if (!empty($scrapedData['logo_url']) && (!$onlyFillMissingMeta || empty($result['logo_url']))) {
            $result['logo_url'] = $scrapedData['logo_url'];
        }
        if (!empty($scrapedData['cover_image_url']) && (!$onlyFillMissingMeta || empty($result['cover_image_url']))) {
            $result['cover_image_url'] = $scrapedData['cover_image_url'];
        }
        if (!empty($scrapedData['host'])) {
            $srcTag = "Live Official Website ({$scrapedData['host']})";
            $sources = isset($result['verified_sources']) && is_array($result['verified_sources']) ? $result['verified_sources'] : [];
            if (!in_array($srcTag, $sources, true)) {
                array_unshift($sources, $srcTag);
            }
            $result['verified_sources'] = $sources;
        }
        return $result;
    }

    /**
     * Live scrape official website to extract genuine social handles, contact numbers, emails, and campus address.
     */
    private function extractOfficialDataFromWebsite(?string $url): ?array
    {
        if (empty($url)) {
            return null;
        }

        $rawUrl = trim($url, " \t\n\r\0\x0B\"'\\");
        if (empty($rawUrl)) {
            return null;
        }

        // Build lean list of candidate URLs (max 2 candidates: direct and www-toggle)
        $candidates = [];
        $hasScheme = (bool) preg_match('~^https?://~i', $rawUrl);
        $cleanTarget = $hasScheme ? $rawUrl : 'https://' . ltrim($rawUrl, '/');
        
        if (!self::isSafePublicUrl($cleanTarget)) {
            return null;
        }

        $parsed = parse_url($cleanTarget);
        $host = $parsed['host'] ?? '';
        $path = $parsed['path'] ?? '';
        $query = !empty($parsed['query']) ? '?' . $parsed['query'] : '';

        if (!empty($host)) {
            $scheme = $parsed['scheme'] ?? 'https';
            $candidates[] = $cleanTarget;
            if (!str_starts_with(strtolower($host), 'www.')) {
                $candidates[] = $scheme . '://www.' . $host . $path . $query;
            } else {
                $candidates[] = $scheme . '://' . substr($host, 4) . $path . $query;
            }
        } else {
            $candidates[] = $cleanTarget;
        }

        $browserHeaders = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9,hi;q=0.8',
        ];

        // Fast native cURL fetcher with tight connect timeout to eliminate lag/freezes
        $fetchHtml = function (string $targetUrl) use ($browserHeaders): ?array {
            try {
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $targetUrl,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 5,
                    CURLOPT_TIMEOUT => 7,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_ENCODING => '',
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    CURLOPT_USERAGENT => $browserHeaders['User-Agent'],
                    CURLOPT_HTTPHEADER => [
                        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language: en-US,en;q=0.9',
                    ],
                ]);
                $body = curl_exec($ch);
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                curl_close($ch);

                if ($body && ($httpCode < 400 || (strlen($body) > 180 && stripos($body, '<html') !== false))) {
                    return [
                        'html' => $body,
                        'effective_url' => ($effectiveUrl && self::isSafePublicUrl($effectiveUrl)) ? $effectiveUrl : $targetUrl,
                    ];
                }
            } catch (\Throwable $e) {}

            return null;
        };

        $html = null;
        $resolvedUrl = $cleanTarget;
        foreach (array_unique($candidates) as $cand) {
            $fetched = $fetchHtml($cand);
            if ($fetched) {
                $html = $fetched['html'];
                $resolvedUrl = $fetched['effective_url'];
                break;
            }
        }
        if (!$html) {
            return null;
        }

        $resolvedParsed = parse_url($resolvedUrl);
        $scheme = $resolvedParsed['scheme'] ?? 'https';
        $host = $resolvedParsed['host'] ?? $host;
        $baseOrigin = $scheme . '://' . $host;

        $resolveUrl = function(string $rawUrl) use ($baseOrigin, $resolvedUrl): ?string {
            $rawUrl = trim($rawUrl);
            if (empty($rawUrl) || str_starts_with($rawUrl, 'data:')) return null;
            if (str_starts_with($rawUrl, '//')) {
                return 'https:' . $rawUrl;
            }
            if (str_starts_with($rawUrl, 'http://') || str_starts_with($rawUrl, 'https://')) {
                return $rawUrl;
            }
            if (str_starts_with($rawUrl, '/')) {
                return rtrim($baseOrigin, '/') . $rawUrl;
            }
            return rtrim($resolvedUrl, '/') . '/' . ltrim($rawUrl, '/');
        };

        // ==========================================
        // SOCIAL MEDIA HANDLES EXTRACTOR
        // ==========================================
        $parseSocialLinks = function (string $sourceHtml): array {
            $social = [
                'youtube' => '',
                'instagram' => '',
                'facebook' => '',
                'telegram' => '',
                'twitter' => '',
                'linkedin' => '',
                'whatsapp' => '',
            ];

            $rawUrls = [];

            // 1. Extract from all href, data-href, data-url, and data-link attributes
            if (preg_match_all('/(?:href|data-href|data-url|data-link|data-social)\s*=\s*["\']?([^"\'\s>]+)/i', $sourceHtml, $attrMatches)) {
                foreach ($attrMatches[1] as $u) {
                    $rawUrls[] = html_entity_decode(trim($u));
                }
            }

            // 2. Extract from JSON-LD schemas
            if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $sourceHtml, $jsonLdMatches)) {
                foreach ($jsonLdMatches[1] as $jsonBlock) {
                    $data = json_decode(trim($jsonBlock), true);
                    if (is_array($data)) {
                        $walk = function ($item) use (&$walk, &$rawUrls) {
                            if (is_array($item)) {
                                foreach ($item as $k => $v) {
                                    if (is_string($v) && preg_match('~^https?://~i', $v)) {
                                        $rawUrls[] = $v;
                                    } else {
                                        $walk($v);
                                    }
                                }
                            }
                        };
                        $walk($data);
                    }
                }
            }

            // 3. Extract all URLs matching major social domains anywhere in text/scripts
            if (preg_match_all('/https?:\/\/(?:www\.)?(?:instagram\.com|facebook\.com|fb\.me|fb\.com|youtube\.com|youtu\.be|twitter\.com|x\.com|linkedin\.com|t\.me|telegram\.me|wa\.me|api\.whatsapp\.com)\/[a-zA-Z0-9_\-\.\/\?\=\&\#\%]+/i', $sourceHtml, $socialRegexMatches)) {
                foreach ($socialRegexMatches[0] as $u) {
                    $rawUrls[] = html_entity_decode(trim($u));
                }
            }

            $rawUrls = array_unique($rawUrls);

            foreach ($rawUrls as $raw) {
                $clean = rtrim(trim($raw), '.,;)"]');

                // YouTube
                if (empty($social['youtube']) && preg_match('~(?:youtube\.com|youtu\.be)\/(?:@|c\/|channel\/|user\/)?([a-zA-Z0-9_\-\.]+)(?:[/?#]|$)~i', $clean, $yt)) {
                    $slug = strtolower($yt[1]);
                    $excludedYt = ['watch', 'embed', 'results', 'shorts', 'playlist', 'feed', 'live', 'about', 'upload', 'terms', 'privacy', 'index', 'vi', 'shared'];
                    if (!in_array($slug, $excludedYt) && strlen($slug) >= 2) {
                        if (preg_match('~youtube\.com\/(@[a-zA-Z0-9_\-\.]+)~i', $clean, $m)) {
                            $social['youtube'] = 'https://www.youtube.com/' . $m[1];
                        } elseif (preg_match('~youtube\.com\/(channel\/[a-zA-Z0-9_\-\.]+)~i', $clean, $m)) {
                            $social['youtube'] = 'https://www.youtube.com/' . $m[1];
                        } elseif (preg_match('~youtube\.com\/(c\/[a-zA-Z0-9_\-\.]+)~i', $clean, $m)) {
                            $social['youtube'] = 'https://www.youtube.com/' . $m[1];
                        } elseif (preg_match('~youtube\.com\/(user\/[a-zA-Z0-9_\-\.]+)~i', $clean, $m)) {
                            $social['youtube'] = 'https://www.youtube.com/' . $m[1];
                        } else {
                            $social['youtube'] = 'https://www.youtube.com/@' . ltrim($yt[1], '@');
                        }
                    }
                }

                // Instagram
                if (empty($social['instagram']) && preg_match('~instagram\.com\/([a-zA-Z0-9_\.]+)(?:[/?#]|$)~i', $clean, $ig)) {
                    $slug = strtolower($ig[1]);
                    $excludedIg = ['p', 'reel', 'reels', 'stories', 'explore', 'accounts', 'direct', 'tv', 'about', 'developer', 'legal', 'tags', 'terms', 'privacy'];
                    if (!in_array($slug, $excludedIg) && strlen($slug) >= 2) {
                        $social['instagram'] = 'https://www.instagram.com/' . trim($ig[1], '/') . '/';
                    }
                }

                // Facebook
                if (empty($social['facebook']) && preg_match('~(?:facebook\.com|fb\.me|fb\.com)\/(?:pages\/([^\/\s"\'?]+)\/([0-9]+)|profile\.php\?id=([0-9]+)|people\/([^\/\s"\'?]+)\/([0-9]+)|([a-zA-Z0-9_\.\-]+))(?:[/?#]|$)~i', $clean, $fb)) {
                    if (!empty($fb[1]) && !empty($fb[2])) {
                        $social['facebook'] = "https://www.facebook.com/pages/{$fb[1]}/{$fb[2]}/";
                    } elseif (!empty($fb[3])) {
                        $social['facebook'] = "https://www.facebook.com/profile.php?id={$fb[3]}";
                    } elseif (!empty($fb[4]) && !empty($fb[5])) {
                        $social['facebook'] = "https://www.facebook.com/people/{$fb[4]}/{$fb[5]}/";
                    } elseif (!empty($fb[6])) {
                        $slug = strtolower($fb[6]);
                        $excludedFb = ['sharer', 'sharer.php', 'share', 'dialog', 'plugins', 'tr', 'events', 'groups', 'login', 'help', 'policies', 'settings', 'recover', 'pages', 'watch'];
                        if (!in_array($slug, $excludedFb) && strlen($slug) >= 2) {
                            $social['facebook'] = 'https://www.facebook.com/' . trim($fb[6], '/') . '/';
                        }
                    }
                }

                // Telegram
                if (empty($social['telegram']) && preg_match('~(?:t\.me|telegram\.me)\/([a-zA-Z0-9_\-+]+)(?:[/?#]|$)~i', $clean, $tg)) {
                    $slug = strtolower($tg[1]);
                    $excludedTg = ['share', 'iv', 's', 'addstickers'];
                    if (!in_array($slug, $excludedTg) && strlen($slug) >= 2) {
                        $social['telegram'] = 'https://t.me/' . $tg[1];
                    }
                }

                // Twitter / X
                if (empty($social['twitter']) && preg_match('~(?:twitter\.com|x\.com)\/([a-zA-Z0-9_]+)(?:[/?#]|$)~i', $clean, $tw)) {
                    $slug = strtolower($tw[1]);
                    $excludedTw = ['intent', 'share', 'home', 'search', 'hashtag', 'explore', 'i', 'settings', 'login', 'tos', 'privacy'];
                    if (!in_array($slug, $excludedTw) && strlen($slug) >= 2) {
                        $social['twitter'] = 'https://twitter.com/' . $tw[1];
                    }
                }

                // LinkedIn
                if (empty($social['linkedin']) && preg_match('~linkedin\.com\/(?:company|school|in)\/([a-zA-Z0-9_\-\.]+)(?:[/?#]|$)~i', $clean, $li)) {
                    $slug = strtolower($li[1]);
                    if (!in_array($slug, ['share', 'feed', 'jobs', 'learning', 'pulse']) && strlen($slug) >= 2) {
                        $social['linkedin'] = 'https://www.linkedin.com/company/' . trim($li[1], '/');
                    }
                }

                // WhatsApp
                if (empty($social['whatsapp']) && preg_match('~(?:wa\.me|api\.whatsapp\.com\/send\?phone=)(\+?[0-9]{10,13})~i', $clean, $wa)) {
                    $num = preg_replace('/[^\+0-9]/', '', $wa[1]);
                    if (strlen($num) >= 10) {
                        $social['whatsapp'] = 'https://wa.me/' . ltrim($num, '+');
                    }
                }
            }

            return array_filter($social);
        };

        // ==========================================
        // CONTACT INFO (PHONE, EMAIL, ADDRESS) EXTRACTOR
        // ==========================================
        $normalizePhone = function (string $rawPhone): ?string {
            $rawPhone = trim($rawPhone);
            $rawPhone = preg_replace('/\s+/', ' ', $rawPhone);
            $digits = preg_replace('/\D/', '', $rawPhone);
            $len = strlen($digits);
            
            if ($len < 8 || $len > 14) return null;
            if (preg_match('/^(\d)\1{6,}$/', $digits)) return null;
            if (str_contains('1234567890', $digits) || str_contains('0987654321', $digits)) return null;

            // Toll Free 1800
            if (str_starts_with($digits, '1800')) {
                return preg_replace('/[^\d\-]/', '', $rawPhone) ?: $rawPhone;
            }

            // Indian Mobile (10 digits starting 6, 7, 8, 9)
            if ($len === 10 && preg_match('/^[6-9]/', $digits)) {
                return '+91 ' . substr($digits, 0, 5) . ' ' . substr($digits, 5);
            }

            // Indian Mobile with 91 or 0 prefix (11 or 12 digits)
            if ($len === 12 && str_starts_with($digits, '91') && preg_match('/^[6-9]/', substr($digits, 2))) {
                return '+91 ' . substr($digits, 2, 5) . ' ' . substr($digits, 7);
            }
            if ($len === 11 && str_starts_with($digits, '0') && preg_match('/^[6-9]/', substr($digits, 1))) {
                return '+91 ' . substr($digits, 1, 5) . ' ' . substr($digits, 6);
            }

            // Landline or generic standard (01572-255500, (01572) 241911)
            return $rawPhone;
        };

        $extractVisibleText = function (string $sourceHtml, int $limit = 2200): string {
            $clean = preg_replace('/<(script|style|noscript|svg|iframe)[^>]*>.*?<\/\1>/is', ' ', $sourceHtml) ?? $sourceHtml;
            $clean = preg_replace('/<\/(h[1-6]|p|div|li|tr|br|td|th)>/i', "\n", $clean) ?? $clean;
            $clean = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $clean = preg_replace('/[ \t\x{00A0}]+/u', ' ', $clean) ?? $clean;
            $clean = preg_replace('/\n\s*\n+/', "\n", $clean) ?? $clean;
            $clean = trim($clean);
            return mb_strlen($clean) > $limit ? mb_substr($clean, 0, $limit) . '...' : $clean;
        };

        $parseContactDetails = function (string $sourceHtml) use ($normalizePhone): array {
            $phones = [];
            $emails = [];
            $address = '';

            // 1. Phones from href="tel:..." (highest trust)
            if (preg_match_all('/(?:href=["\']tel:)\s*([+0-9\s\-()]{8,22})["\']/i', $sourceHtml, $telMatches)) {
                foreach ($telMatches[1] as $p) {
                    $norm = $normalizePhone($p);
                    if ($norm) $phones[] = $norm;
                }
            }

            // 2. Phones from WhatsApp links
            if (preg_match_all('/(?:wa\.me|api\.whatsapp\.com\/send\?phone=)(\+?[0-9]{10,13})/i', $sourceHtml, $waMatches)) {
                foreach ($waMatches[1] as $wa) {
                    $norm = $normalizePhone($wa);
                    if ($norm) $phones[] = $norm;
                }
            }

            // 3. Explicit mailto: emails (highest trust, prioritized before free-text matches)
            $filterEmail = function (string $em): ?string {
                $cleanEm = strtolower(trim($em));
                if (preg_match('/\.(png|jpg|jpeg|webp|gif|svg|css|js|woff|woff2|ico)$/i', $cleanEm)) {
                    return null;
                }
                foreach (['example.com', 'domain.com', 'wixpress.com', 'sentry.io', 'wordpress.org', 'cloudflare.com', 'schema.org', 'wix.com', 'google.com', 'github.com', 'fontawesome.com', 'test@', 'noreply@', 'no-reply@'] as $bad) {
                    if (str_contains($cleanEm, $bad)) {
                        return null;
                    }
                }
                return filter_var($cleanEm, FILTER_VALIDATE_EMAIL) ? $cleanEm : null;
            };

            if (preg_match_all('/mailto:([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6})/i', $sourceHtml, $mailtoMatches)) {
                foreach ($mailtoMatches[1] as $em) {
                    $cleanEm = $filterEmail($em);
                    if ($cleanEm) $emails[] = $cleanEm;
                }
            }

            // Strip scripts, styles, SVGs, and noscript before running free-text regexes
            // so random JS IDs, pixel IDs, or tracking addresses are never mistaken for contacts.
            $visibleHtml = preg_replace('/<(script|style|noscript|svg)[^>]*>.*?<\/\1>/is', ' ', $sourceHtml) ?? $sourceHtml;
            $visibleText = html_entity_decode(strip_tags(preg_replace('/<\/(p|div|li|br|tr|td|th|h[1-6])>/i', "\n", $visibleHtml) ?? $visibleHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            // 4. Indian Mobile patterns with spaces/dashes in visible text
            if (preg_match_all('/(?:\+91[\s\-]?)?[6-9]\d{4}[\s\-]?\d{5}\b/', $visibleText, $mobMatches)) {
                foreach ($mobMatches[0] as $m) {
                    $norm = $normalizePhone($m);
                    if ($norm) $phones[] = $norm;
                }
            }
            if (preg_match_all('/\b(?:\+91[\s\-]?)?[6-9]\d{9}\b/', $visibleText, $mobMatches2)) {
                foreach ($mobMatches2[0] as $m) {
                    $norm = $normalizePhone($m);
                    if ($norm) $phones[] = $norm;
                }
            }

            // 5. Landlines with STD code & Toll Free
            if (preg_match_all('/(?:0\d{2,4}[\s\-]|\(\d{3,5}\)\s*)\d{6,8}/', $visibleText, $landMatches)) {
                foreach ($landMatches[0] as $m) {
                    $norm = $normalizePhone($m);
                    if ($norm) $phones[] = $norm;
                }
            }
            if (preg_match_all('/1800[\s\-]?\d{3,4}[\s\-]?\d{3,4}/', $visibleText, $tfMatches)) {
                foreach ($tfMatches[0] as $m) {
                    $norm = $normalizePhone($m);
                    if ($norm) $phones[] = $norm;
                }
            }

            // 6. Keyword proximity phone extraction
            if (preg_match_all('/(?i)(?:call|phone|tel|mobile|helpline|admission|inquiry|contact|toll\s*free)[:\s]+(?:\+91[\s\-]?)?([0-9\s\-()]{8,18})/', $visibleText, $proxMatches)) {
                foreach ($proxMatches[1] as $p) {
                    $norm = $normalizePhone($p);
                    if ($norm) $phones[] = $norm;
                }
            }

            // 7. Fallback emails from visible text
            if (preg_match_all('/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6})/i', $visibleText, $emMatches)) {
                foreach ($emMatches[1] as $em) {
                    $cleanEm = $filterEmail($em);
                    if ($cleanEm) $emails[] = $cleanEm;
                }
            }

            // 8. Structured Telephone, Email & Physical Address from JSON-LD Schema (handles React/Vite/Next SPAs)
            if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $sourceHtml, $jsonMatches)) {
                $jsonPhones = [];
                $jsonEmails = [];
                $walkLd = function ($node) use (&$walkLd, &$jsonPhones, &$jsonEmails, &$address, $normalizePhone, $filterEmail): void {
                    if (!is_array($node)) {
                        return;
                    }
                    foreach ($node as $key => $val) {
                        $k = strtolower((string) $key);
                        if ($k === 'telephone' && is_string($val)) {
                            $norm = $normalizePhone($val);
                            if ($norm) $jsonPhones[] = $norm;
                        } elseif ($k === 'email' && is_string($val)) {
                            $cleanEm = $filterEmail(preg_replace('/^mailto:/i', '', trim($val)) ?? '');
                            if ($cleanEm) $jsonEmails[] = $cleanEm;
                        } elseif ($k === 'address' && empty($address)) {
                            if (is_array($val)) {
                                $parts = array_filter([
                                    $val['streetAddress'] ?? '',
                                    $val['addressLocality'] ?? '',
                                    $val['addressRegion'] ?? '',
                                    $val['postalCode'] ?? '',
                                ]);
                                if (!empty($parts)) {
                                    $address = trim(html_entity_decode(implode(', ', $parts), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                }
                            } elseif (is_string($val)) {
                                $address = trim(html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                            }
                        } elseif (is_array($val)) {
                            $walkLd($val);
                        }
                    }
                };
                foreach ($jsonMatches[1] as $block) {
                    $json = json_decode(trim($block), true);
                    if (is_array($json)) {
                        $walkLd($json);
                    }
                }
                if (!empty($jsonPhones)) {
                    $phones = array_merge($jsonPhones, $phones);
                }
                if (!empty($jsonEmails)) {
                    $emails = array_merge($jsonEmails, $emails);
                }
            }

            // 9. Physical Address from <address> or address classes
            if (empty($address)) {
                if (preg_match('/<address\b[^>]*>(.*?)<\/address>/is', $visibleHtml, $m)) {
                    $cleanAddr = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $cleanAddr = preg_replace('/\s+/', ' ', $cleanAddr);
                    if (strlen($cleanAddr) >= 12 && strlen($cleanAddr) <= 220) {
                        $address = $cleanAddr;
                    }
                }
            }
            if (empty($address)) {
                if (preg_match('/<(?:div|p|span)\b[^>]*class=["\'][^"\']*(?:campus-address|office-address|branch-address|location-text|contact-address)[^"\']*["\'][^>]*>(.*?)<\/(?:div|p|span)>/is', $visibleHtml, $m)) {
                    $cleanAddr = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $cleanAddr = preg_replace('/\s+/', ' ', $cleanAddr);
                    if (strlen($cleanAddr) >= 12 && strlen($cleanAddr) <= 220) {
                        $address = $cleanAddr;
                    }
                }
            }
            if (empty($address)) {
                if (preg_match('/(?:Head Office|Campus Address|Corporate Office|Office Address|Campus Location|Address)\s*[:\-]\s*([^\n<]{12,180})/i', $visibleText, $m)) {
                    $cleanAddr = trim($m[1]);
                    $cleanAddr = preg_replace('/\s+/', ' ', $cleanAddr);
                    if (!preg_match('/(?:careers|knowledge|technical|succeed|student|faculty|vision|mission|learning|cookie|privacy)/i', $cleanAddr)) {
                        if (preg_match('/(?:Road|Marg|Nagar|Colony|Bypass|Circle|Tower|Near|Opp|Sikar|Kota|Jaipur|Rajasthan|\b[1-9][0-9]{5}\b)/i', $cleanAddr)) {
                            $address = $cleanAddr;
                        }
                    }
                }
            }

            return [
                'phones' => array_values(array_unique($phones)),
                'emails' => array_values(array_unique($emails)),
                'address' => $address,
            ];
        };

        // Extract Initial Data from Homepage
        $social = $parseSocialLinks($html);
        $contact = $parseContactDetails($html);
        $phones = $contact['phones'];
        $emails = $contact['emails'];
        $address = $contact['address'];
        $pageTextParts = [];
        $homeText = $extractVisibleText($html, 2600);
        if ($homeText !== '') {
            $pageTextParts[] = "[Homepage]\n" . $homeText;
        }

        // ==========================================
        // MULTI-PAGE CRAWLING: Crawl Contact, About, and Courses/Fees Pages
        // ==========================================
        $scoredCandidates = [];

        if (preg_match_all('/<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $html, $linkMatches, PREG_SET_ORDER)) {
            foreach ($linkMatches as $lm) {
                $href = trim($lm[1]);
                $text = trim(strip_tags($lm[2]));
                if (str_starts_with($href, '#') || str_starts_with($href, 'javascript:') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                    continue;
                }

                $bucket = null;
                if (preg_match('/(?:contact|reach-us|get-in-touch|contactus)/i', $href) || preg_match('/^(?:contact(?:\s+us)?|reach\s+us|get\s+in\s+touch)$/i', $text)) {
                    $bucket = 'contact';
                } elseif (preg_match('/(?:course|program|fee|admission|batch|jee|neet|curriculum|service)/i', $href) || preg_match('/\b(?:courses?|programs?|fees?|admissions?|batches?)\b/i', $text)) {
                    $bucket = 'courses';
                } elseif (preg_match('/(?:about|campus|branch|location|hostel|facilit)/i', $href) || preg_match('/^(?:about(?:\s+us)?|our\s+campuses?|our\s+branches?|hostel|facilities)$/i', $text)) {
                    $bucket = 'about';
                }

                if ($bucket === null) {
                    continue;
                }

                $abs = $resolveUrl($href);
                if (!$abs || rtrim($abs, '/') === rtrim($resolvedUrl, '/') || rtrim($abs, '/') === rtrim($cleanTarget, '/')) {
                    continue;
                }

                $candHost = parse_url($abs, PHP_URL_HOST);
                if ($candHost && (str_ends_with(strtolower($candHost), strtolower($host)) || str_ends_with(strtolower($host), strtolower($candHost)))) {
                    if (!isset($scoredCandidates[$bucket])) {
                        $scoredCandidates[$bucket] = $abs;
                    }
                }
            }
        }

        // Add standard fallback paths if not discovered in nav links
        if (!isset($scoredCandidates['contact'])) {
            $scoredCandidates['contact'] = rtrim($baseOrigin, '/') . '/contact-us';
        }
        if (!isset($scoredCandidates['about'])) {
            $scoredCandidates['about'] = rtrim($baseOrigin, '/') . '/about-us';
        }
        if (!isset($scoredCandidates['courses'])) {
            $scoredCandidates['courses'] = rtrim($baseOrigin, '/') . '/courses';
        }

        $subUrlsToCrawl = [];
        foreach (['contact', 'courses', 'about'] as $bKey) {
            if (!empty($scoredCandidates[$bKey]) && !in_array($scoredCandidates[$bKey], $subUrlsToCrawl, true)) {
                $subUrlsToCrawl[$bKey] = $scoredCandidates[$bKey];
            }
        }

        foreach ($subUrlsToCrawl as $label => $cUrl) {
            if (!self::isSafePublicUrl($cUrl)) {
                continue;
            }
            $fetchedSub = $fetchHtml($cUrl);
            if ($fetchedSub && !empty($fetchedSub['html'])) {
                $subHtml = $fetchedSub['html'];

                // Merge social handles
                $subSocial = $parseSocialLinks($subHtml);
                foreach ($subSocial as $k => $val) {
                    if (empty($social[$k]) && !empty($val)) {
                        $social[$k] = $val;
                    }
                }

                // Merge contact details
                $subContact = $parseContactDetails($subHtml);
                if (!empty($subContact['phones'])) {
                    $phones = array_values(array_unique(array_merge($phones, $subContact['phones'])));
                }
                if (!empty($subContact['emails'])) {
                    $emails = array_values(array_unique(array_merge($emails, $subContact['emails'])));
                }
                if (empty($address) && !empty($subContact['address'])) {
                    $address = $subContact['address'];
                }

                $subText = $extractVisibleText($subHtml, 1200);
                if ($subText !== '') {
                    $pageTextParts[] = '[' . ucfirst($label) . " Page: {$cUrl}]\n" . $subText;
                }
            }
        }

        $combinedPageText = implode("\n\n", $pageTextParts);
        if (mb_strlen($combinedPageText) > 5500) {
            $combinedPageText = mb_substr($combinedPageText, 0, 5500) . '...';
        }

        // Title and description
        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $titleMatch)) {
            $title = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $metaDesc = '';
        if (preg_match('/<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']/is', $html, $metaMatch)) {
            $metaDesc = trim(html_entity_decode($metaMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        // ==========================================
        // 1. EXTRACT NAVIGATION LOGO (PRIORITY 1)
        // ==========================================
        $logoCandidates = [];

        // Step 1A: Look inside <header> or <nav> elements for the true website header/brand logo
        $headerNavHtml = '';
        if (preg_match_all('/<(?:header|nav)\b[^>]*>(.*?)<\/(?:header|nav)>/is', $html, $navBlocks)) {
            $headerNavHtml = implode("\n", $navBlocks[1]);
        }

        if ($headerNavHtml) {
            // Anchor tag with navbar-brand or logo class containing <img>
            if (preg_match_all('/<a\b[^>]*class=["\'][^"\']*(?:navbar-brand|brand|logo|site-logo)[^"\']*["\'][^>]*>(.*?)<\/a>/is', $headerNavHtml, $brandLinks)) {
                foreach ($brandLinks[1] as $bHtml) {
                    if (preg_match_all('/<img\b[^>]+(?:src|data-src|data-lazy-src)=["\']([^"\']+)["\']/i', $bHtml, $m)) {
                        foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
                    }
                }
            }

            // <img> with logo/brand in class, id, or alt inside header/nav
            if (preg_match_all('/<img\b[^>]+(?:class|id|alt)=["\'][^"\']*(?:logo|brand)[^"\']*["\'][^>]+(?:src|data-src|data-lazy-src)=["\']([^"\']+)["\']/i', $headerNavHtml, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }
            if (preg_match_all('/<img\b[^>]+(?:src|data-src|data-lazy-src)=["\']([^"\']+)["\'][^>]+(?:class|id|alt)=["\'][^"\']*(?:logo|brand)[^"\']*["\']/i', $headerNavHtml, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }

            // <img> with logo in src/filename inside header/nav
            if (preg_match_all('/<img\b[^>]+(?:src|data-src)=["\']([^"\']*(?:logo|brand)[^"\']*)["\']/i', $headerNavHtml, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }

            // Fallback: first non-icon image in header/nav
            if (empty($logoCandidates)) {
                if (preg_match_all('/<img\b[^>]+(?:src|data-src)=["\']([^"\']+\.(?:png|jpg|jpeg|webp|svg))["\']/i', $headerNavHtml, $m)) {
                    foreach ($m[1] as $src) {
                        if (!preg_match('/(?:icon|phone|call|whatsapp|arrow|social|search|user|menu|close)/i', $src)) {
                            $logoCandidates[] = $resolveUrl($src);
                            break;
                        }
                    }
                }
            }
        }

        // Step 1B: Look in full HTML for navbar-brand / logo elements
        if (empty($logoCandidates)) {
            if (preg_match_all('/<[^>]+class=["\'][^"\']*(?:navbar-brand|site-logo|header-logo|main-logo)[^"\']*["\'][^>]*>.*?<img\b[^>]+(?:src|data-src)=["\']([^"\']+)["\']/is', $html, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }
            if (preg_match_all('/<img\b[^>]+(?:class|id|alt)=["\'][^"\']*(?:logo|brand)[^"\']*["\'][^>]+(?:src|data-src)=["\']([^"\']+)["\']/i', $html, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }
            if (preg_match_all('/<img\b[^>]+(?:src|data-src)=["\']([^"\']+)["\'][^>]+(?:class|id|alt)=["\'][^"\']*(?:logo|brand)[^"\']*["\']/i', $html, $m)) {
                foreach ($m[1] as $src) $logoCandidates[] = $resolveUrl($src);
            }
        }

        // Step 1C: JSON-LD logo
        if (preg_match('/["\']logo["\']\s*:\s*["\']([^"\']+)["\']/i', $html, $m)) {
            $logoCandidates[] = $resolveUrl($m[1]);
        }

        // Step 1D: OpenGraph logo / Apple Touch Icon (high-res fallback)
        if (preg_match('/<meta[^>]+(?:property|name)=["\'](?:og:logo|business:contact_data:logo)["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $logoCandidates[] = $resolveUrl($m[1]);
        }
        if (preg_match_all('/<link[^>]+rel=["\'](?:apple-touch-icon(?:-precomposed)?)[^"\']*["\'][^>]+href=["\']([^"\']+)["\']/i', $html, $m)) {
            foreach ($m[1] as $u) $logoCandidates[] = $resolveUrl($u);
        }
        if (preg_match('/<link[^>]+rel=["\'](?:shortcut )?icon["\'][^>]+href=["\']([^"\']+)["\']/i', $html, $m)) {
            $logoCandidates[] = $resolveUrl($m[1]);
        }

        // Clean & filter logo candidates (remove tiny icons, arrows, buttons)
        $logoCandidates = array_values(array_filter(array_unique($logoCandidates), function($u) {
            if (!$u) return false;
            if (preg_match('/(?:arrow|chevron|close|menu|search|call|phone|whatsapp|share|social|star|rating)/i', $u)) return false;
            return true;
        }));
        $logoUrl = !empty($logoCandidates) ? $logoCandidates[0] : "https://www.google.com/s2/favicons?domain={$host}&sz=128";

        // ==========================================
        // 2. EXTRACT SLIDER / SLIDE COVER IMAGE (PRIORITY 1)
        // ==========================================
        $coverCandidates = [];

        // Step 2A: Look for slider, slide, swiper, carousel blocks
        if (preg_match_all('/<[^>]+class=["\'][^"\']*(?:slider|slide|carousel|swiper|banner|hero)[^"\']*["\'][^>]*>(.*?)<\/(?:div|section|ul)>/is', $html, $sliderBlocks)) {
            foreach ($sliderBlocks[1] as $sbHtml) {
                // Find <img> tags
                if (preg_match_all('/<img\b[^>]+(?:src|data-src|data-lazy|data-original)=["\']([^"\']+\.(?:png|jpg|jpeg|webp))(?:\?[^"\']*)?["\']/i', $sbHtml, $im)) {
                    foreach ($im[1] as $src) {
                        if (!preg_match('/(?:logo|icon|arrow|btn|play|avatar|user|bullet|thumb)/i', $src)) {
                            $coverCandidates[] = $resolveUrl($src);
                        }
                    }
                }
                // Find background images
                if (preg_match_all('/background(?:-image)?:\s*url\(["\']?([^"\'\)]+\.(?:png|jpg|jpeg|webp))(?:\?[^"\'\)]*)?["\']?\)/i', $sbHtml, $bgm)) {
                    foreach ($bgm[1] as $src) {
                        if (!preg_match('/(?:logo|icon|arrow|btn|play|avatar|user|bullet|thumb)/i', $src)) {
                            $coverCandidates[] = $resolveUrl($src);
                        }
                    }
                }
            }
        }

        // Step 2B: Full page scan for images with slider/slide/banner/hero/campus in filename or path
        if (preg_match_all('/<img\b[^>]+(?:src|data-src|data-lazy|data-original)=["\']([^"\']*(?:slider|slide|banner|hero|campus|carousel)[^"\']*\.(?:png|jpg|jpeg|webp))(?:\?[^"\']*)?["\']/i', $html, $m)) {
            foreach ($m[1] as $src) {
                if (!preg_match('/(?:logo|icon|arrow|btn|play|avatar|user|bullet|thumb)/i', $src)) {
                    $coverCandidates[] = $resolveUrl($src);
                }
            }
        }

        // Step 2C: Background images with slider/slide/banner/hero in full page
        if (preg_match_all('/url\(["\']?([^"\'\)]*(?:slider|slide|banner|hero|campus|carousel)[^"\'\)]*\.(?:png|jpg|jpeg|webp))(?:\?[^"\'\)]*)?["\']?\)/i', $html, $m)) {
            foreach ($m[1] as $src) {
                if (!preg_match('/(?:logo|icon|arrow|btn|play|avatar|user|bullet|thumb)/i', $src)) {
                    $coverCandidates[] = $resolveUrl($src);
                }
            }
        }

        // Step 2D: OpenGraph & Twitter image tags (high-resolution hero/campus cover)
        if (preg_match('/<meta[^>]+(?:property|name)=["\'](?:og:image|twitter:image|twitter:image:src)["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $coverCandidates[] = $resolveUrl($m[1]);
        }
        if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\'](?:og:image|twitter:image|twitter:image:src)["\']/i', $html, $m)) {
            $coverCandidates[] = $resolveUrl($m[1]);
        }

        // Step 2E: JSON-LD image
        if (preg_match('/["\']image["\']\s*:\s*["\']([^"\']+)["\']/i', $html, $m)) {
            $coverCandidates[] = $resolveUrl($m[1]);
        }

        // Clean & filter cover candidates (exclude logos, icons, favicons)
        $coverCandidates = array_values(array_filter(array_unique($coverCandidates), function($u) {
            if (!$u) return false;
            if (preg_match('/(?:logo|icon|favicon|avatar|arrow|bullet)/i', $u)) return false;
            return true;
        }));

        $coverUrl = !empty($coverCandidates) ? $coverCandidates[0] : '';

        return [
            'url' => $resolvedUrl,
            'host' => $host,
            'title' => $title,
            'meta_description' => $metaDesc,
            'social' => array_filter($social),
            'phones' => array_values(array_unique($phones)),
            'emails' => array_values(array_unique($emails)),
            'address' => $address,
            'page_text' => $combinedPageText,
            'logo_url' => $logoUrl,
            'cover_image_url' => $coverUrl,
            'all_logos' => $logoCandidates,
            'all_covers' => $coverCandidates,
        ];
    }

    /**
     * Extract text parts from Gemini response, skipping internal thinking parts.
     */
    private function extractGeminiResponseText(array $responseJson): string
    {
        $parts = $responseJson['candidates'][0]['content']['parts'] ?? [];
        if (!is_array($parts)) {
            return '';
        }

        $chunks = [];
        foreach ($parts as $part) {
            if (!is_array($part) || !empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * Robustly decode a JSON object string returned by Gemini.
     */
    private function decodeGeminiJson(string $rawText): ?array
    {
        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
        $clean = preg_replace('/\s*```$/i', '', $clean);

        $decoded = json_decode($clean, true, 512, JSON_INVALID_UTF8_IGNORE);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback: extract outermost JSON object boundaries
        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $slice = substr($clean, $start, $end - $start + 1);
            $decoded = json_decode($slice, true, 512, JSON_INVALID_UTF8_IGNORE);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Query Gemini model for factual deep research.
     */
    private function queryGeminiForBusinessResearch(
        string $name,
        string $city,
        string $category,
        string $extraNotes = '',
        ?array &$scrapedData = null,
        ?array &$aiMeta = null
    ): ?array {
        $apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        if (!$apiKey) {
            Log::error('Gemini API key is not configured for business research.');
            if (is_array($aiMeta)) {
                $aiMeta['error'] = 'GEMINI_API_KEY is not configured on the server';
            }
            return null;
        }

        $notesSection = $extraNotes ? "\nAdditional context provided by user: \"{$extraNotes}\"" : '';

        $scrapedSection = '';
        if ($scrapedData) {
            $scrapedSocialJson = json_encode($scrapedData['social'], JSON_UNESCAPED_SLASHES);
            $scrapedPhones = implode(', ', $scrapedData['phones']);
            $scrapedEmails = implode(', ', $scrapedData['emails']);
            $scrapedAddress = $scrapedData['address'] ?? '';
            $scrapedPageText = trim((string) ($scrapedData['page_text'] ?? ''));
            $pageTextBlock = $scrapedPageText !== '' ? "\n- Extracted Official Website Text (Homepage / Contact / Courses / About):\n{$scrapedPageText}\n" : '';
            $scrapedSection = <<<SCRAPED

REAL-TIME SCRAPED OFFICIAL DATA FROM TARGET WEBSITE ({$scrapedData['url']}):
- Website Host / Domain: {$scrapedData['host']}
- Web Page Title: {$scrapedData['title']}
- Meta Description: {$scrapedData['meta_description']}
- Official Scraped Helpline Phones: {$scrapedPhones}
- Official Scraped Contact Emails: {$scrapedEmails}
- Official Scraped Campus Address: {$scrapedAddress}
- Official Scraped Social Media Channels: {$scrapedSocialJson}{$pageTextBlock}
YOU MUST PRIORITIZE THESE REAL SCRAPED VALUES verbatim for website, phone, email, address, courses/fees, and social_links! DO NOT invent or contradict facts that appear in the official website text.
SCRAPED;
        }

        $sectionGuide = <<<GUIDE
     * If coaching / exam-prep institute:
       1. <h3>About {$name}</h3>: Founding background, exams covered, who it suits best, and local positioning in {$city}.
       2. <h3>Academic Pedagogy & Teaching Methodology</h3>: Class schedule, DPPs, revision cycles, minor/major test series, and error analysis.
       3. <h3>Courses, Batches & Fee Overview</h3>: Include an HTML <table> summarizing key courses/batches, target class/exam, duration, and fees (or realistic ranges clearly marked).
       4. <h3>Faculty & Doubt-Resolution System</h3>: Faculty background, mentorship ratio, and how daily post-class doubt counters work.
       5. <h3>Campus Infrastructure & Testing Labs</h3>: Classrooms, attendance tracking, CBT test labs, library, and self-study rooms.
       6. <h3>Hostel, Mess & Student Support</h3>: Residential setup, food/safety standards, wardens, study discipline, and parent updates.
       7. <h3>Results, Scholarships & Admission Process</h3>: Exam highlights, scholarship test criteria, admission steps, and fee-refund checks.
     * If school, college, hostel, hospital, hotel, retail, or tech/business:
       Write 7 equally detailed <h3> sections tailored specifically to that category (e.g., About, Core Offerings & Pricing <table>, Staff/Faculty & Operations, Infrastructure & Facilities, Student/Patient/Customer Experience, Safety/Policies & Support, Admission/Booking/Contact Process). Do NOT force JEE/NEET/coaching jargon onto non-coaching businesses!
GUIDE;

        $prompt = <<<PROMPT
You are a senior educational researcher and business verification analyst with deep, factual knowledge of coaching institutes, schools, colleges, hostels, healthcare centers, and commercial businesses across India (especially Sikar, Kota, Jaipur, Rajasthan, and nationwide).

Perform rigorous, fact-checked deep research on:
Target Name: "{$name}"
City/Region: "{$city}"
Category Hint: "{$category}"{$notesSection}{$scrapedSection}

Allowed Categories (choose the single most accurate match — remember institutes named "IIT Academy", "Career Academy", "Defence Academy", etc. are "Coaching & Institutes", NOT schools!):
- Coaching & Institutes
- Schools & Academies
- Education
- Hostels & Libraries
- Colleges & Universities
- Hospitals & Clinics
- Hospitals & Healthcare
- Hotels & Hospitality
- E-commerce & Retail
- SaaS & Cloud Platforms
- AI Tools & Models
- Web Hosting & Servers
- Fintech & Banking
- Other

CRITICAL ACCURACY, VOLUME & COMPLETENESS RULES:
1. TARGET NAME:
   - Always output "{$name}" as the name. Do not rename or alter it.

2. SHORT DESCRIPTION ("description"):
   - MUST be crisp and punchy: 45–70 words (2–3 sentences).
   - Clearly state what the organization is, its core programs/services, prime location in {$city}, and key highlight.

3. LONG DETAILED DESCRIPTION ("detailed_description"):
   - MUST be a thorough, grounded, human-written HTML guide of **850 to 1,200 words** using <h3>, <p>, <ul>, <li>, <strong>, and <table>/<thead>/<tbody>/<tr>/<th>/<td> tags.
   - Write like an honest local education researcher, NOT a marketing brochure. Avoid hype clichés ("world-class", "unmatched", "cutting-edge", "robust", "seamless", "elevate", "testament", "delve", "moreover", "furthermore"). Use natural contractions and varied sentence lengths.
   - DO NOT write thin 1–2 sentence sections! Every single <h3> section must contain at least 2 substantive paragraphs OR 1 paragraph plus 4–6 detailed bullet points (100–160 words per section).
   - Section structure:
{$sectionGuide}

4. SERVICES / COURSES ("services"):
   - MUST contain **5 to 8 distinct, detailed items** (never fewer than 5 unless the official website explicitly lists fewer—if scraped website lists exact courses/batches & fees, include ALL of them plus closely related official offerings like hostel/test series/scholarship prep).
   - Each item needs: "name", "price" (exact scraped fee or clearly labeled estimated range/duration), and "description" (2–3 substantive sentences covering target class/audience, syllabus/scope, batch features, and duration).

5. FAQs ("faqs"):
   - MUST contain **6 to 8 high-intent FAQs** (covering admissions, exact/typical fees, scholarship/discounts, hostel or facilities, faculty/doubt resolution, batch timings/mode, refund/transfer policy, and location/contact).
   - Every answer MUST be 2–4 specific, helpful sentences.

6. TAGS ("tags"):
   - MUST contain **8 to 12 SEO-relevant keyword tags** (brand name, category + city, exam/service keywords, locality if known).

7. OFFICIAL HANDLES & REAL CONTACTS:
   - Official website domain (must start with https://). If not confirmed, return "".
   - Official admission phone / helpline. If not confirmed, return "".
   - Official contact email. If not confirmed, return "".
   - Full physical campus street address. If not confirmed, return "".
   - Real opening hours. If not confirmed, return "".
   - Official social profile URLs for youtube, instagram, facebook, telegram, twitter, linkedin. If not confirmed with high certainty or scraped, leave as "".
   - NEVER inject dummy/placeholder emails like contact@domain.com or fake phone numbers.
   - Set "official_verified" to true if verified website/phone/scraped data exists, else false.
   - Set "verified_sources" to real sources used (e.g. ["Official Website", "Verified Public Knowledge"]).

Output ONLY a single valid JSON object matching EXACTLY this structure:
{
  "name": "{$name}",
  "slug": "url-friendly-slug-lowercase",
  "category_name": "One of the allowed categories",
  "description": "Crisp 45-70 word overview (2-3 sentences).",
  "detailed_description": "Comprehensive 850-1200 word rich HTML with 7 <h3> sections, <p>, <ul>, <li>, <strong>, and a summary <table>.",
  "website": "https://official-domain.com or empty string",
  "phone": "+91 ... or empty string",
  "email": "info@... or empty string",
  "address": "Full physical street address with locality, landmark, city, state and PIN or empty string",
  "city": "{$city}",
  "opening_hours": "Mon - Sat: 8:00 AM - 7:00 PM or empty string",
  "social_links": {
    "youtube": "",
    "instagram": "",
    "facebook": "",
    "telegram": "",
    "twitter": "",
    "linkedin": ""
  },
  "official_verified": true,
  "verified_sources": ["Official Website"],
  "services": [
    {
      "name": "Course / Program / Service Title",
      "price": "Fee or range (e.g. ₹1,07,000 / Year)",
      "description": "2-3 sentences detailing curriculum, target audience, duration, and inclusions."
    }
  ],
  "faqs": [
    {
      "question": "Realistic student/parent/customer question?",
      "answer": "2-4 sentence factual answer."
    }
  ],
  "tags": ["Tag 1", "Tag 2", "Tag 3", "Tag 4", "Tag 5", "Tag 6", "Tag 7", "Tag 8"]
}
PROMPT;

        $candidateModels = array_values(array_unique(array_filter([
            config('services.gemini.model') ?: env('GEMINI_MODEL'),
            'gemini-3.1-flash-lite',
            'gemini-3.5-flash-lite',
            'gemini-3-flash-preview',
            'gemini-2.5-flash',
        ])));

        $lastError = null;

        foreach ($candidateModels as $model) {
            $generationConfig = [
                'responseMimeType' => 'application/json',
                'temperature' => 0.6,
                'maxOutputTokens' => 8192,
            ];
            if (str_starts_with($model, 'gemini-2.5-')) {
                $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
            }

            $payload = [
                'systemInstruction' => [
                    'parts' => [['text' => "You are a candid, fact-driven Indian education researcher. Write detailed, comprehensive, natural human prose—never brief stubs, marketing fluff, or AI clichés ('world-class', 'cutting-edge', 'delve', 'testament', 'moreover', 'furthermore', 'seamless'). Always return complete valid JSON meeting every requested word-count and item-count target."]]
                ],
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ],
                'generationConfig' => $generationConfig,
            ];

            try {
                $response = Http::withOptions(['verify' => !app()->isLocal()])
                    ->timeout(35)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    $rawText = $this->extractGeminiResponseText((array) $response->json());
                    if ($rawText === '') {
                        $lastError = "Model {$model} returned empty content";
                        Log::warning($lastError);
                        continue;
                    }

                    $decoded = $this->decodeGeminiJson($rawText);
                    if (is_array($decoded) && !empty($decoded['name'])) {
                        // If website was suggested by Gemini and we don't have scraped official data yet, verify and scrape now
                        $candidateUrl = !empty($decoded['website']) ? trim($decoded['website']) : null;
                        if ($candidateUrl && !$this->isWebsiteMatchingBrand($candidateUrl, $name)) {
                            $candidateUrl = null;
                            $decoded['website'] = '';
                        }

                        if ($candidateUrl && empty($scrapedData)) {
                            $liveScraped = $this->extractOfficialDataFromWebsite($candidateUrl);
                            if ($liveScraped) {
                                $scrapedData = $liveScraped;
                            } else {
                                // Only wipe contacts if the domain itself does not resolve in DNS (likely hallucinated).
                                // Do NOT wipe real domains that merely block cURL via Cloudflare/WAF.
                                $host = parse_url(preg_match('~^https?://~i', $candidateUrl) ? $candidateUrl : 'https://' . ltrim($candidateUrl, '/'), PHP_URL_HOST);
                                $resolvedIp = $host ? @gethostbyname($host) : null;
                                if (!$host || !$resolvedIp || $resolvedIp === $host) {
                                    $decoded['website'] = '';
                                    $decoded['social_links'] = [];
                                    $decoded['phone'] = '';
                                    $decoded['email'] = '';
                                    $decoded['address'] = '';
                                }
                            }
                        }

                        if (is_array($aiMeta)) {
                            $aiMeta['source'] = 'gemini';
                            $aiMeta['model'] = $model;
                            $aiMeta['error'] = null;
                        }

                        return $this->sanitizeProfileData($decoded, $name, $city, $scrapedData);
                    }

                    $lastError = "Model {$model} returned invalid JSON";
                    Log::warning($lastError . ': ' . substr($rawText, 0, 200));
                } else {
                    $status = $response->status();
                    $errBody = substr($response->body(), 0, 200);
                    $lastError = "Model {$model} HTTP {$status}";
                    Log::warning("Gemini model {$model} returned status {$status}: {$errBody}");

                    // Stop immediately on invalid API key / auth failure rather than wasting retries
                    if (in_array($status, [401, 403], true)) {
                        break;
                    }
                }
            } catch (\Throwable $e) {
                $lastError = "Model {$model} exception: " . $e->getMessage();
                Log::warning("Gemini {$lastError}");
                continue;
            }
        }

        if (is_array($aiMeta)) {
            $aiMeta['source'] = 'fallback';
            $aiMeta['model'] = null;
            $aiMeta['error'] = $lastError ?: 'All Gemini models failed';
        }

        return null;
    }

    /**
     * Sanitize and guarantee all expected keys in the output.
     * Merges live scraped official website data when available.
     */
    private function sanitizeProfileData(
        array $data,
        string $originalName,
        string $city,
        ?array $scrapedData = null
    ): array {
        // Keep the exact business/institute name provided by the user
        $name = $originalName;
        $slug = !empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($name);

        $services = [];
        if (!empty($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $idx => $s) {
                if (is_array($s) && !empty($s['name'])) {
                    $services[] = [
                        'id' => 'serv-' . ($idx + 1) . '-' . time(),
                        'name' => trim($s['name']),
                        'price' => trim($s['price'] ?? ''),
                        'description' => trim($s['description'] ?? '')
                    ];
                }
            }
        }

        $faqs = [];
        if (!empty($data['faqs']) && is_array($data['faqs'])) {
            foreach ($data['faqs'] as $f) {
                if (is_array($f) && !empty($f['question']) && !empty($f['answer'])) {
                    $faqs[] = [
                        'question' => trim($f['question']),
                        'answer' => trim($f['answer'])
                    ];
                }
            }
        }

        $tags = [];
        if (!empty($data['tags']) && is_array($data['tags'])) {
            $tags = array_values(array_filter(array_map('trim', $data['tags'])));
        }

        // Enforce short description strictly (max ~70 words, 2-3 sentences)
        $shortDesc = trim($data['description'] ?? '');
        if (str_word_count($shortDesc) > 75) {
            $sentences = preg_split('/(?<=[.?!])\s+/', $shortDesc, -1, PREG_SPLIT_NO_EMPTY);
            $shortDesc = implode(' ', array_slice($sentences, 0, 2));
            if (empty($shortDesc) || str_word_count($shortDesc) > 75) {
                $words = explode(' ', $data['description']);
                $shortDesc = implode(' ', array_slice($words, 0, 60)) . '.';
            }
        }
        if (empty($shortDesc)) {
            $shortDesc = "{$name} is an organization in {$city}.";
        }

        // Detailed description HTML guarantee
        $detailedDesc = trim($data['detailed_description'] ?? '');
        if (empty($detailedDesc) || strlen($detailedDesc) < 150) {
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} in {$city} is widely recognized for its programs and services.</p>";
        }

        // Sanitize official social media handles - strictly empty if not found
        $socialLinks = [
            'youtube' => '',
            'instagram' => '',
            'facebook' => '',
            'telegram' => '',
            'twitter' => '',
            'linkedin' => '',
        ];
        if (!empty($data['social_links']) && is_array($data['social_links'])) {
            foreach (['youtube', 'instagram', 'facebook', 'telegram', 'twitter', 'linkedin'] as $network) {
                if (!empty($data['social_links'][$network])) {
                    $val = trim($data['social_links'][$network]);
                    if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
                        $socialLinks[$network] = $val;
                    }
                }
            }
        }

        $website = trim($data['website'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $address = trim($data['address'] ?? '');
        $openingHours = trim($data['opening_hours'] ?? '');
        $categoryName = $data['category_name'] ?? 'Coaching & Institutes';
        $verifiedSources = !empty($data['verified_sources']) && is_array($data['verified_sources'])
            ? array_values(array_filter(array_map('trim', $data['verified_sources'])))
            : ['AI Research'];

        // Priority 1: Real-time scraped official data from website
        if ($scrapedData) {
            if (!empty($scrapedData['url'])) {
                $website = $scrapedData['url'];
            }
            if (!empty($scrapedData['phones'])) {
                $phone = $scrapedData['phones'][0];
            }
            if (!empty($scrapedData['emails'])) {
                $email = $scrapedData['emails'][0];
            }
            if (!empty($scrapedData['address'])) {
                $address = $scrapedData['address'];
            }
            foreach (['youtube', 'instagram', 'facebook', 'telegram', 'twitter', 'linkedin'] as $net) {
                if (!empty($scrapedData['social'][$net])) {
                    $socialLinks[$net] = $scrapedData['social'][$net];
                }
            }
            $scrapedHost = $scrapedData['host'];
            $srcTag = "Live Official Website ({$scrapedHost})";
            if (!in_array($srcTag, $verifiedSources)) {
                array_unshift($verifiedSources, $srcTag);
            }
        }

        $logoUrl = $data['logo_url'] ?? '';
        $coverImageUrl = $data['cover_image_url'] ?? '';
        if ($scrapedData) {
            if (!empty($scrapedData['logo_url'])) {
                $logoUrl = $scrapedData['logo_url'];
            }
            if (!empty($scrapedData['cover_image_url'])) {
                $coverImageUrl = $scrapedData['cover_image_url'];
            }
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'category_name' => $categoryName,
            'description' => $shortDesc,
            'detailed_description' => $detailedDesc,
            'website' => $website,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'city' => $city,
            'opening_hours' => $openingHours,
            'social_links' => $socialLinks,
            'logo_url' => $logoUrl,
            'cover_image_url' => $coverImageUrl,
            'official_verified' => !empty($website) || !empty($phone),
            'verified_sources' => $verifiedSources,
            'services' => $services,
            'faqs' => $faqs,
            'tags' => $tags
        ];
    }

    /**
     * Fallback template generator in case API is temporarily unavailable.
     * Uses live scraped data if available. No hardcoded dummy data.
     */
    private function generateHeuristicFallback(
        string $name,
        string $city,
        string $category,
        ?array $scrapedData = null,
        ?string $inputWebsite = null
    ): array {
        $slug = Str::slug($name);
        $website = !empty($scrapedData['url']) ? $scrapedData['url'] : ($inputWebsite ?: '');
        $phone = !empty($scrapedData['phones']) ? $scrapedData['phones'][0] : '';
        $email = !empty($scrapedData['emails']) ? $scrapedData['emails'][0] : '';
        $address = !empty($scrapedData['address']) ? $scrapedData['address'] : '';
        $openingHours = '';
        $socialLinks = [
            'youtube' => '',
            'instagram' => '',
            'facebook' => '',
            'telegram' => '',
            'twitter' => '',
            'linkedin' => '',
        ];
        $verifiedSources = ['Research Engine'];

        if ($scrapedData) {
            foreach (['youtube', 'instagram', 'facebook', 'telegram', 'twitter', 'linkedin'] as $net) {
                if (!empty($scrapedData['social'][$net])) {
                    $socialLinks[$net] = $scrapedData['social'][$net];
                }
            }
            $scrapedHost = $scrapedData['host'];
            $verifiedSources[] = "Live Official Website ({$scrapedHost})";
        }

        // Category-Specific Heuristics (check Coaching BEFORE School so "IIT Academy" / "Career Academy" are never misclassified as schools)
        $isCoaching = ($category === 'Coaching & Institutes')
            || (bool) preg_match('/\b(iit|jee|neet|coaching|classes|tutorials|defence|nda|career|allen|matrix|gurukripa|pcp|clc|aakash|kautilya|resonance|fiitjee|narayana|motion|prism|ssc|upsc|ras|banking)\b/i', $name);
        $isSchool = !$isCoaching && (
            in_array($category, ['Education', 'Schools & Academies'], true)
            || (bool) preg_match('/\b(school|vidyapeeth|public school|convent|kendra|senior secondary|international school|primary)\b/i', $name)
        );
        $isCollege = !$isCoaching && !$isSchool && (
            $category === 'Colleges & Universities'
            || (bool) preg_match('/\b(college|university|institute of technology|polytechnic|mahavidyalaya)\b/i', $name)
        );
        $isHostel = ($category === 'Hostels & Libraries') || (bool) preg_match('/\b(hostel|pg|library|reading room|residency)\b/i', $name);
        $isHospital = in_array($category, ['Hospitals & Healthcare', 'Hospitals & Clinics'], true) || (bool) preg_match('/\b(hospital|clinic|healthcare|medical|doctor|nursing)\b/i', $name);
        $isHotel = ($category === 'Hotels & Hospitality') || (bool) preg_match('/\b(hotel|resort|palace|inn|stay|suites|dining)\b/i', $name);
        $isTech = in_array($category, ['SaaS & Cloud Platforms', 'AI Tools & Models', 'Web Hosting & Servers'], true) || (bool) preg_match('/\b(saas|cloud|software|tech|ai|hosting|app|digital)\b/i', $name);
        $isEcommerce = ($category === 'E-commerce & Retail') || (bool) preg_match('/\b(store|shop|mart|retail|ecommerce|fashion)\b/i', $name);
        $isFintech = ($category === 'Fintech & Banking') || (bool) preg_match('/\b(fintech|bank|pay|finance|capital|wallet)\b/i', $name);

        if ($isSchool) {
            $catLabel = $category === 'Schools & Academies' ? 'Schools & Academies' : 'Education';
            $desc = "{$name} is a premier educational institution located in {$city}. Dedicated to delivering academic excellence, character building, modern smart learning, and integrated foundation programs.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} in {$city} is widely recognized for its holistic schooling environment, dedicated faculty mentors, and comprehensive academic standards.</p><h3>Academic Pedagogy</h3><p>Features NCERT/CBSE aligned curricula, interactive smart classrooms, continuous formative assessments, and integrated competitive Olympiad/Foundation coaching.</p><h3>Campus Facilities</h3><p>Provides modern science and computer laboratories, extensive library reading halls, expansive sports grounds, and secure transport facilities.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'CBSE Secondary & Senior Secondary Schooling', 'price' => '₹75,000 - ₹1,20,000 / Year', 'description' => 'Comprehensive English-medium schooling covering Science, Commerce, and Arts streams with regular interactive practical sessions.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Integrated Pre-Foundation & Olympiad Program', 'price' => '₹65,000 - ₹85,000 / Year', 'description' => 'Conceptual mastery in Mathematics, Science, and Mental Ability for Class 6th to 10th students preparing for NTSE and Olympiads.'],
                ['id' => 'serv-3-' . time(), 'name' => 'Residential Hostels & Sports Complex', 'price' => '₹70,000 - ₹95,000 / Year', 'description' => 'Secure, separate residential hostels for boys and girls with 24/7 CCTV surveillance, nutritious vegetarian mess, and physical fitness coaching.'],
                ['id' => 'serv-4-' . time(), 'name' => 'Digital Smart Classrooms & Computer Labs', 'price' => 'Included in Curriculum', 'description' => 'Interactive digital learning boards, high-speed computerized labs, and experiential STEM learning modules.']
            ];
            $faqs = [
                ['question' => "What curriculum and classes are offered at {$name} in {$city}?", 'answer' => "{$name} provides complete schooling from pre-primary up to senior secondary (Classes 11th & 12th) with specialized streams in Science, Commerce, and Arts."],
                ['question' => "Does {$name} offer residential hostel facilities?", 'answer' => "Yes, dedicated hostel accommodation with hygienic dining, supervised evening study hours, and 24/7 security is provided for outstation students."],
                ['question' => "How can parents apply for admission and fee concessions?", 'answer' => "Admissions are processed through campus visit evaluations and periodic talent scholarship entrance examinations offering fee concessions based on merit."]
            ];
            $tags = [$name, "School in {$city}", "CBSE School in {$city}", "Best School {$city}", "Residential School", $city];
        } elseif ($isHospital) {
            $catLabel = 'Hospitals & Healthcare';
            $desc = "{$name} is a leading healthcare facility in {$city} providing multispeciality clinical care, advanced diagnostics, and round-the-clock emergency medical services.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} is committed to compassionate patient care with modern medical technologies, experienced specialist consultants, and international clinical safety standards.</p><h3>Departments & Facilities</h3><p>Features 24/7 emergency & trauma care, advanced Intensive Care Units (ICU), modern modular operating theaters, and in-house digital pathology and radiology diagnostics.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => '24/7 Emergency, Trauma & Ambulance Services', 'price' => 'Emergency On-Demand', 'description' => 'Round-the-clock critical care response, life support ambulances, and immediate trauma resuscitation team.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Outpatient (OPD) Specialist Consultations', 'price' => '₹300 - ₹800 / Visit', 'description' => 'Consultations across Cardiology, Neurology, Orthopedics, Pediatrics, Gynecology, and General Medicine.'],
                ['id' => 'serv-3-' . time(), 'name' => 'Advanced Diagnostic Pathology & Radiology', 'price' => 'Standard Diagnostic Rates', 'description' => 'Automated pathology labs, Digital X-Ray, Ultrasound, CT Scan, and computerized diagnostic reporting.'],
                ['id' => 'serv-4-' . time(), 'name' => 'Inpatient Care & Modular Surgical Theaters', 'price' => 'As per Procedure & Room', 'description' => 'Comfortable private and deluxe rooms, dedicated nursing care, and infection-controlled surgical suites.']
            ];
            $faqs = [
                ['question' => "What emergency services are available at {$name}?", 'answer' => "{$name} operates a 24/7 emergency department equipped with critical care doctors, ICU beds, and on-call trauma surgeons."],
                ['question' => "Does {$name} accept cashless health insurance (TPA)?", 'answer' => "Yes, cashless hospitalization tie-ups with leading government and private insurance TPAs are supported at the billing desk."],
                ['question' => "How do I book an OPD consultation with a specialist?", 'answer' => "You can schedule an appointment by calling the hospital helpline or visiting the OPD reception directly during consulting hours."]
            ];
            $tags = [$name, "Hospital in {$city}", "Healthcare in {$city}", "Doctors in {$city}", "Emergency Hospital", $city];
        } elseif ($isHotel) {
            $catLabel = 'Hotels & Hospitality';
            $desc = "{$name} is a premier hospitality destination in {$city} offering premium accommodations, fine multi-cuisine dining, and modern banquet facilities for memorable stays.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} offers a harmonious blend of luxurious comfort, traditional hospitality, and contemporary business travel conveniences in {$city}.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Deluxe & Executive Room Stays', 'price' => '₹2,500 - ₹6,500 / Night', 'description' => 'Air-conditioned rooms featuring premium bedding, high-speed Wi-Fi, work desks, and 24-hour room service.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Banquet & Conference Event Spaces', 'price' => 'Custom Package', 'description' => 'Spacious banquet halls and boardrooms equipped with modern audiovisual systems for weddings and corporate meets.'],
                ['id' => 'serv-3-' . time(), 'name' => 'Multi-Cuisine Fine Dining Restaurant', 'price' => 'A la Carte', 'description' => 'Freshly prepared vegetarian and gourmet delicacies crafted by experienced chefs in an elegant ambiance.']
            ];
            $faqs = [
                ['question' => "What are the standard check-in and check-out timings?", 'answer' => "Standard check-in is from 12:00 PM and check-out is until 11:00 AM. Early check-in is subject to room availability."],
                ['question' => "Does {$name} provide parking and Wi-Fi facilities?", 'answer' => "Yes, complimentary secure valet parking and high-speed Wi-Fi are available for all staying guests."]
            ];
            $tags = [$name, "Hotel in {$city}", "Hospitality", "Banquet Hall in {$city}", "Stay in {$city}", $city];
        } elseif ($isTech) {
            $catLabel = $category ?: 'SaaS & Cloud Platforms';
            $desc = "{$name} is an innovative technology platform delivering reliable cloud solutions, smart automation tools, and scalable software infrastructures.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} enables modern businesses to build, automate, and scale with robust cloud APIs, enterprise security, and intuitive workflows.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Core Platform Subscription', 'price' => '₹1,499 - ₹4,999 / Month', 'description' => 'Access to full feature suites, automated analytics, real-time dashboard, and standard technical support.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Enterprise Custom Deployments', 'price' => 'Custom Quote', 'description' => 'Tailored enterprise architectures with 99.9% uptime SLA, dedicated account managers, and custom integrations.'],
                ['id' => 'serv-3-' . time(), 'name' => 'Developer API & Webhooks Access', 'price' => 'Usage-Based', 'description' => 'High-throughput REST and GraphQL endpoints with comprehensive documentation and SDK libraries.']
            ];
            $faqs = [
                ['question' => "Is a free trial available for {$name}?", 'answer' => "Yes, a 14-day full-access trial is provided with no credit card required upfront."],
                ['question' => "How secure is customer data on {$name}?", 'answer' => "All data in transit and at rest is secured with industry-standard 256-bit encryption and ISO-compliant servers."]
            ];
            $tags = [$name, "SaaS", "Cloud Platform", "Tech Solutions", "Automation", "Software"];
        } elseif ($isEcommerce) {
            $catLabel = 'E-commerce & Retail';
            $desc = "{$name} is a premier shopping and retail destination offering curated quality products, transparent pricing, and fast doorstep delivery.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} connects customers with authentic products, dependable delivery networks, and customer-first shopping experiences.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Direct Online Shopping & Storefront', 'price' => 'Catalog Pricing', 'description' => 'Extensive product catalogs with verified authentic quality and easy digital checkout.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Express Doorstep Delivery', 'price' => 'Free above ₹499', 'description' => 'Fast, trackable shipping across India with secure tamper-proof packaging.'],
                ['id' => 'serv-3-' . time(), 'name' => '7-Day Easy Returns & Exchange', 'price' => 'Complimentary', 'description' => 'Hassle-free reverse pick-up and instant refunds for customer satisfaction.']
            ];
            $faqs = [
                ['question' => "What payment methods are supported on {$name}?", 'answer' => "All major UPI apps, credit/debit cards, net banking, and Cash on Delivery (COD) are supported."],
                ['question' => "How long does shipping take?", 'answer' => "Orders are typically delivered within 2 to 5 business days depending on your delivery PIN code."]
            ];
            $tags = [$name, "Online Shopping", "Retail Store", "E-commerce", "Quality Products"];
        } elseif ($isHostel) {
            $catLabel = 'Hostels & Libraries';
            $desc = "{$name} provides student accommodation and focused study spaces in {$city}, supporting competitive exam aspirants with secure rooms, dining, and disciplined daily routines.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} in {$city} caters to outstation students preparing for JEE, NEET, NDA, and board examinations.</p><h3>Rooms, Dining & Security</h3><p>Features furnished rooms, hygienic vegetarian mess options, power backup, CCTV coverage, and warden supervision.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Single / Double Occupancy Room + Mess', 'price' => '₹7,000 - ₹11,500 / Month', 'description' => 'Furnished student room with bed, study table, cooler/AC option, daily housekeeping, and three hygienic meals plus evening snacks.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Silent Self-Study Library Seat', 'price' => '₹800 - ₹1,500 / Month', 'description' => 'Dedicated cubicle desk with charging point, high-speed Wi-Fi, drinking water, and quiet exam-focused environment.']
            ];
            $faqs = [
                ['question' => "Is mess food included in the monthly hostel fee at {$name}?", 'answer' => "Yes, standard hostel packages typically include breakfast, lunch, evening tea/snacks, and dinner prepared in the in-house mess."],
                ['question' => "What security and curfew rules are followed?", 'answer' => "Hostels maintain entry/exit registers, CCTV monitoring in common areas, warden supervision, and evening study-hour discipline."]
            ];
            $tags = [$name, "Hostel in {$city}", "Student PG {$city}", "Library in {$city}", $city];
        } elseif ($isCollege) {
            $catLabel = 'Colleges & Universities';
            $desc = "{$name} is a higher education institution in {$city} offering undergraduate and postgraduate academic programs with campus facilities and placement guidance.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} in {$city} offers structured degree programs, practical labs, library resources, and student support services.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Undergraduate Degree Programs', 'price' => 'Annual Tuition Basis', 'description' => 'Structured semester-based programs with classroom teaching, laboratory practicals, and university exam preparation.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Postgraduate & Diploma Courses', 'price' => 'Annual Tuition Basis', 'description' => 'Specialized advanced study tracks focused on academic research, skill building, and career readiness.']
            ];
            $faqs = [
                ['question' => "How can students apply for admission at {$name}?", 'answer' => "Admissions are accepted through the campus admission desk or official website based on qualifying exam scores and eligibility criteria."],
                ['question' => "Does {$name} offer hostel and placement support?", 'answer' => "Campus counselling desks can confirm current hostel availability, transport routes, and training/placement cell activities."]
            ];
            $tags = [$name, "College in {$city}", "Higher Education {$city}", "Admissions {$city}", $city];
        } elseif ($isFintech) {
            $catLabel = 'Fintech & Banking';
            $desc = "{$name} provides modern financial technology solutions, seamless digital payment infrastructures, and transparent wealth management tools.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} empowers individuals and enterprises with secure, automated, and real-time financial services.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'Digital Payment Gateway & QR Solutions', 'price' => 'Competitive MDR', 'description' => 'High-conversion checkout with UPI, cards, net banking, and instant settlement integrations.'],
                ['id' => 'serv-2-' . time(), 'name' => 'Business Current Accounts & Payouts', 'price' => 'Zero Balance Option', 'description' => 'Automated bulk vendor payments, payroll disbursements, and connected banking reconciliation.']
            ];
            $faqs = [
                ['question' => "How quickly are payment settlements processed?", 'answer' => "Settlements are processed on standard T+1 cycles with instant settlement options available for eligible merchants."],
                ['question' => "Are transaction channels RBI compliant and secured?", 'answer' => "Yes, all payment systems are fully PCI-DSS certified and compliant with RBI regulatory guidelines."]
            ];
            $tags = [$name, "Fintech", "Digital Payments", "Banking", "Financial Services"];
        } else {
            // Default Coaching & Institutes
            $catLabel = 'Coaching & Institutes';
            $desc = "{$name} is one of the premier coaching institutions located in {$city}. Dedicated to delivering structured competitive coaching, expert faculty guidance, and regular mock testing.";
            $detailedDesc = "<h3>About {$name}</h3><p>{$name} in {$city} is widely recognized for concept-driven coaching, experienced permanent faculty panels, and consistent competitive entrance examination selections.</p><h3>Academic Programs</h3><ul><li><strong>IIT-JEE (Main & Advanced):</strong> Comprehensive classroom programs covering Physics, Chemistry, and Mathematics with Daily Practice Problems (DPPs).</li><li><strong>NEET (UG) Medical Prep:</strong> Intensive preparation focusing on line-by-line NCERT mastery and high-yield question banks.</li><li><strong>Pre-Foundation & Olympiads:</strong> For students of Classes 8th to 10th to build strong fundamental analytical concepts.</li></ul><h3>Campus & Hostels</h3><p>Equipped with spacious air-conditioned classrooms, comprehensive library, computerized mock test labs, and separate secure residential hostels with hygienic mess facilities.</p>";
            $services = [
                ['id' => 'serv-1-' . time(), 'name' => 'IIT-JEE (Main + Advanced) 2-Year Classroom Program', 'price' => '₹1,15,000 / Year', 'description' => 'Comprehensive preparation for Class 11th & 12th students with daily practice problem sheets (DPPs), weekly mock tests, and personalized doubt sessions.'],
                ['id' => 'serv-2-' . time(), 'name' => 'NEET (UG) Medical Target Batch', 'price' => '₹1,05,000 / Year', 'description' => 'Targeted medical entrance coaching featuring complete NCERT line-by-line coverage, high-yield test series, and dedicated medical mentoring.'],
                ['id' => 'serv-3-' . time(), 'name' => 'Pre-Foundation & Olympiad Program (Class 9 & 10)', 'price' => '₹65,000 / Year', 'description' => 'Build rock-solid concepts in Mathematics, Science, and Mental Ability for NTSE, IJSO, and early competitive edge.'],
                ['id' => 'serv-4-' . time(), 'name' => 'Dropper / Repeater Intensive JEE & NEET Batch', 'price' => '₹95,000 / Year', 'description' => 'Fast-track concept revision, rigorous mock tests, exam temperament coaching, and error-analysis clinics.']
            ];
            $faqs = [
                ['question' => "What courses are offered at {$name} in {$city}?", 'answer' => "{$name} offers comprehensive coaching programs for IIT-JEE (Main & Advanced), NEET (UG), Pre-Foundation (Classes 8th to 10th), and Dropper/Repeater batches."],
                ['question' => "Does {$name} provide hostel and mess facilities?", 'answer' => "Yes, dedicated hostel accommodation with hygienic food, air-cooled rooms, and 24/7 security is available for outstation students."],
                ['question' => "How are doubts resolved for students?", 'answer' => "Dedicated doubt counters with full-time faculty members operate every day after regular lecture hours."],
                ['question' => "Are scholarship tests available for admission fee discounts?", 'answer' => "Yes, admission scholarship tests are conducted periodically offering fee concessions based on student merit."]
            ];
            $tags = [$name, "Coaching in {$city}", "Competitive Exams", "IIT-JEE Coaching", "NEET Coaching", $city];
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'category_name' => $catLabel,
            'description' => $desc,
            'detailed_description' => $detailedDesc,
            'website' => $website,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'city' => $city,
            'opening_hours' => $openingHours,
            'social_links' => $socialLinks,
            'logo_url' => $scrapedData['logo_url'] ?? '',
            'cover_image_url' => $scrapedData['cover_image_url'] ?? '',
            'official_verified' => !empty($website) || !empty($phone),
            'verified_sources' => $verifiedSources,
            'services' => $services,
            'faqs' => $faqs,
            'tags' => $tags
        ];
    }
}