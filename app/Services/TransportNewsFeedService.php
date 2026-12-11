<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TransportNewsFeedService
{
    public const CACHE_KEY = 'transport_news_feed:v3';

    public const CACHE_TTL_SECONDS = 600;

    /**
     * Curated Indonesian aviation, airport, and maritime/port search streams.
     * Combines Bing News ID RSS (with thumbnails & summaries) and Google News ID RSS fallback.
     *
     * @var array<string, array{category: string, label: string, query: string, google_query: string}>
     */
    public const FEEDS = [
        'pesawat' => [
            'category' => 'udara',
            'label' => 'Pesawat & Bandara',
            'query' => 'pesawat maskapai penerbangan indonesia',
            'google_query' => '(pesawat OR maskapai OR penerbangan) indonesia when:7d',
        ],
        'bandara' => [
            'category' => 'udara',
            'label' => 'Pesawat & Bandara',
            'query' => 'bandara kertajati husein soekarno hatta indonesia',
            'google_query' => '(bandara OR "Bandara Kertajati" OR "Bandara Husein" OR "Soekarno-Hatta" OR "InJourney Airports") when:7d',
        ],
        'kapal' => [
            'category' => 'kapal',
            'label' => 'Kapal & Pelabuhan',
            'query' => 'kapal pelabuhan pelindo patimban cirebon indonesia',
            'google_query' => '("kapal laut" OR pelabuhan OR Pelindo OR Patimban OR "Pelabuhan Cirebon" OR pelayaran) indonesia when:7d',
        ],
    ];

    /**
     * Fetch, parse, deduplicate, and cache transport news feed items.
     *
     * @return array<string, mixed>
     */
    public function getFeed(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            return $this->fetchFromSources();
        });
    }

    /**
     * Query Bing News ID RSS (primary with thumbnails) + Google News ID RSS in parallel.
     *
     * @return array<string, mixed>
     */
    protected function fetchFromSources(): array
    {
        $items = [];
        $failedRequests = 0;
        $totalRequests = count(self::FEEDS) * 2;

        try {
            $responses = Http::pool(function (Pool $pool) {
                $calls = [];
                foreach (self::FEEDS as $key => $cfg) {
                    $bingUrl = 'https://www.bing.com/news/search?q='
                        .urlencode($cfg['query'])
                        .'&format=rss&mkt=id-ID';

                    $calls["bing_{$key}"] = $pool->as("bing_{$key}")
                        ->timeout(7)
                        ->connectTimeout(4)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (compatible; SADAYA-BKK/1.0; +https://sadaya.bkkbandung.net)',
                            'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9',
                        ])
                        ->get($bingUrl);

                    $googleUrl = 'https://news.google.com/rss/search?q='
                        .urlencode($cfg['google_query'])
                        .'&hl=id&gl=ID&ceid=ID:id';

                    $calls["google_{$key}"] = $pool->as("google_{$key}")
                        ->timeout(7)
                        ->connectTimeout(4)
                        ->withHeaders([
                            'User-Agent' => 'SADAYA-BKK-Bandung/1.0 (+https://sadaya.bkkbandung.net)',
                            'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9',
                        ])
                        ->get($googleUrl);
                }

                return $calls;
            });

            foreach (self::FEEDS as $key => $cfg) {
                foreach (['bing', 'google'] as $sourceKey) {
                    $response = $responses["{$sourceKey}_{$key}"] ?? null;
                    if ($response instanceof Response && $response->successful()) {
                        $parsed = $this->parseRssXml($response->body(), $cfg['category'], $cfg['label']);
                        foreach ($parsed as $article) {
                            $items[] = $article;
                        }
                    } else {
                        $failedRequests++;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('TransportNewsFeedService fetch failed: '.$e->getMessage());

            return $this->emptyPayload('Gagal mengambil feed berita transportasi saat ini.');
        }

        $deduped = $this->deduplicateAndSort($items);
        $counts = [
            'all' => count($deduped),
            'udara' => count(array_filter($deduped, fn ($i) => $i['category'] === 'udara')),
            'kapal' => count(array_filter($deduped, fn ($i) => $i['category'] === 'kapal')),
        ];

        $error = null;
        if (empty($deduped) && $failedRequests === $totalRequests) {
            $error = 'Sumber berita sedang tidak merespons. Silakan coba segarkan kembali.';
        }

        return [
            'items' => $deduped,
            'counts' => $counts,
            'fetched_at' => now('Asia/Jakarta')->format('H:i').' WIB',
            'provider' => 'Bing & Google News ID (RSS)',
            'error' => $error,
        ];
    }

    /**
     * Parse an RSS 2.0 XML document safely into normalized article records with thumbnails.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseRssXml(string $xmlBody, string $category, string $categoryLabel): array
    {
        if (trim($xmlBody) === '') {
            return [];
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlBody, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if ($xml === false || ! isset($xml->channel->item)) {
            return [];
        }

        $namespaces = $xml->getNamespaces(true);
        $newsNs = $namespaces['News'] ?? null;
        $mediaNs = $namespaces['media'] ?? null;

        Carbon::setLocale('id');
        $articles = [];

        foreach ($xml->channel->item as $item) {
            $rawTitle = html_entity_decode(trim((string) ($item->title ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $rawLink = trim((string) ($item->link ?? ''));
            $source = trim((string) ($item->source ?? ''));
            $pubRaw = trim((string) ($item->pubDate ?? ''));
            $rawDescription = (string) ($item->description ?? '');

            if ($rawTitle === '' || ! preg_match('#^https?://#i', $rawLink)) {
                continue;
            }

            $link = $this->resolveArticleUrl($rawLink);
            $newsChildren = $newsNs ? $item->children($newsNs) : null;
            $mediaChildren = $mediaNs ? $item->children($mediaNs) : null;

            if ($source === '' && $newsChildren && isset($newsChildren->Source)) {
                $source = trim((string) $newsChildren->Source);
            }

            // Google News appends " - Media Name" to item titles; split cleanly when present
            $title = $rawTitle;
            if ($source !== '' && str_ends_with($rawTitle, ' - '.$source)) {
                $title = trim(substr($rawTitle, 0, -strlen(' - '.$source)));
            } elseif (preg_match('/^(.*)\s+-\s+([^-]{2,50})$/u', $rawTitle, $m)) {
                $title = trim($m[1]);
                if ($source === '') {
                    $source = trim($m[2]);
                }
            }

            $imageUrl = $this->extractImageUrl($item, $newsChildren, $mediaChildren, $rawDescription);
            $summary = $this->extractSummary($rawDescription, $title);

            $timestamp = 0;
            $publishedLabel = '-';
            $publishedHuman = '-';
            if ($pubRaw !== '') {
                try {
                    $dt = Carbon::parse($pubRaw)->timezone('Asia/Jakarta');
                    $timestamp = $dt->timestamp;
                    $publishedLabel = $dt->translatedFormat('d M Y, H:i').' WIB';
                    $publishedHuman = $dt->diffForHumans();
                } catch (\Throwable) {
                    // keep fallback display
                }
            }

            $articles[] = [
                'id' => sha1($link.'|'.$category),
                'title' => $title,
                'summary' => $summary,
                'link' => $link,
                'image_url' => $imageUrl,
                'source' => $source !== '' ? $source : 'Berita Transportasi',
                'category' => $category,
                'category_label' => $categoryLabel,
                'timestamp' => $timestamp,
                'published_label' => $publishedLabel,
                'published_human' => $publishedHuman,
            ];

            if (count($articles) >= 12) {
                break;
            }
        }

        return $articles;
    }

    protected function resolveArticleUrl(string $rawUrl): string
    {
        if (str_contains($rawUrl, 'bing.com/news/apiclick.aspx')) {
            $queryStr = (string) parse_url($rawUrl, PHP_URL_QUERY);
            parse_str($queryStr, $params);
            if (! empty($params['url']) && is_string($params['url']) && preg_match('#^https?://#i', $params['url'])) {
                return $params['url'];
            }
        }

        return $rawUrl;
    }

    protected function extractImageUrl(
        \SimpleXMLElement $item,
        ?\SimpleXMLElement $newsChildren,
        ?\SimpleXMLElement $mediaChildren,
        string $rawDescription
    ): ?string {
        $candidate = '';

        if ($newsChildren && isset($newsChildren->Image)) {
            $candidate = trim((string) $newsChildren->Image);
        }

        if ($candidate === '' && $mediaChildren) {
            if (isset($mediaChildren->content)) {
                $attrs = $mediaChildren->content->attributes();
                $candidate = trim((string) ($attrs['url'] ?? ''));
            }
            if ($candidate === '' && isset($mediaChildren->thumbnail)) {
                $attrs = $mediaChildren->thumbnail->attributes();
                $candidate = trim((string) ($attrs['url'] ?? ''));
            }
        }

        if ($candidate === '' && isset($item->enclosure)) {
            $attrs = $item->enclosure->attributes();
            $encType = (string) ($attrs['type'] ?? '');
            if ($encType === '' || str_starts_with($encType, 'image/')) {
                $candidate = trim((string) ($attrs['url'] ?? ''));
            }
        }

        if ($candidate === '' && preg_match('/<img[^>]+src=["\'](https?:\/\/[^"\']+)["\']/i', $rawDescription, $m)) {
            $candidate = trim($m[1]);
        }

        if ($candidate === '' || ! preg_match('#^https?://#i', $candidate)) {
            return null;
        }

        // Upgrade Bing thumbnail to HTTPS 16:9 HD crop for mixed-content safety and sharp preview cards
        if (preg_match('#^https?://www\.bing\.com/th\?#i', $candidate)) {
            $candidate = preg_replace('#^http://#i', 'https://', $candidate);
            if (! str_contains($candidate, '&w=')) {
                $candidate .= '&w=480&h=270&c=7';
            }
        }

        return $candidate;
    }

    protected function extractSummary(string $rawDescription, string $title): string
    {
        $decoded = html_entity_decode($rawDescription, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($decoded)) ?? '');

        if ($plain === '' || mb_strtolower($plain) === mb_strtolower($title) || str_starts_with($plain, $title)) {
            return '';
        }

        if (mb_strlen($plain) > 135) {
            return mb_substr($plain, 0, 132).'...';
        }

        return $plain;
    }

    /**
     * Deduplicate headlines across categories/sources, preferring items with thumbnails, then sort newest first.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function deduplicateAndSort(array $items): array
    {
        usort($items, static function (array $a, array $b): int {
            $timeCmp = ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
            if ($timeCmp !== 0) {
                return $timeCmp;
            }

            return ! empty($b['image_url']) <=> ! empty($a['image_url']);
        });

        $byKey = [];
        foreach ($items as $item) {
            $normTitle = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) ($item['title'] ?? ''))));
            if ($normTitle === '') {
                continue;
            }
            if (! isset($byKey[$normTitle])) {
                $byKey[$normTitle] = $item;
            } elseif (empty($byKey[$normTitle]['image_url']) && ! empty($item['image_url'])) {
                $byKey[$normTitle] = $item;
            }
        }

        $unique = array_values($byKey);
        usort($unique, static function (array $a, array $b): int {
            $hasImgCmp = ! empty($b['image_url']) <=> ! empty($a['image_url']);
            if ($hasImgCmp !== 0) {
                return $hasImgCmp;
            }

            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });

        return array_slice($unique, 0, 30);
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyPayload(string $error): array
    {
        return [
            'items' => [],
            'counts' => ['all' => 0, 'udara' => 0, 'kapal' => 0],
            'fetched_at' => now('Asia/Jakarta')->format('H:i').' WIB',
            'provider' => 'Bing & Google News ID (RSS)',
            'error' => $error,
        ];
    }
}
