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
    public const CACHE_KEY = 'transport_news_feed:v2';

    public const CACHE_TTL_SECONDS = 600;

    /**
     * Curated Indonesian aviation, airport, and maritime/port RSS search streams.
     *
     * @var array<string, array{category: string, label: string, query: string}>
     */
    public const FEEDS = [
        'pesawat' => [
            'category' => 'udara',
            'label' => 'Pesawat & Bandara',
            'query' => '(pesawat OR maskapai OR penerbangan) indonesia when:7d',
        ],
        'bandara' => [
            'category' => 'udara',
            'label' => 'Pesawat & Bandara',
            'query' => '(bandara OR "Bandara Kertajati" OR "Bandara Husein" OR "Soekarno-Hatta" OR "InJourney Airports") when:7d',
        ],
        'kapal' => [
            'category' => 'kapal',
            'label' => 'Kapal & Pelabuhan',
            'query' => '("kapal laut" OR pelabuhan OR Pelindo OR Patimban OR "Pelabuhan Cirebon" OR pelayaran) indonesia when:7d',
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
     * Query Google News RSS in parallel for pesawat, bandara, and kapal topics.
     *
     * @return array<string, mixed>
     */
    protected function fetchFromSources(): array
    {
        $items = [];
        $failedCategories = [];

        try {
            $responses = Http::pool(function (Pool $pool) {
                $calls = [];
                foreach (self::FEEDS as $key => $cfg) {
                    $url = 'https://news.google.com/rss/search?q='
                        .urlencode($cfg['query'])
                        .'&hl=id&gl=ID&ceid=ID:id';

                    $calls[$key] = $pool->as($key)
                        ->timeout(7)
                        ->connectTimeout(4)
                        ->withHeaders([
                            'User-Agent' => 'SADAYA-BKK-Bandung/1.0 (+https://sadaya.bkkbandung.net)',
                            'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9',
                        ])
                        ->get($url);
                }

                return $calls;
            });

            foreach (self::FEEDS as $key => $cfg) {
                $response = $responses[$key] ?? null;
                if ($response instanceof Response && $response->successful()) {
                    $parsed = $this->parseRssXml($response->body(), $cfg['category'], $cfg['label']);
                    foreach ($parsed as $article) {
                        $items[] = $article;
                    }
                } else {
                    $failedCategories[] = $key;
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
        if (empty($deduped) && count($failedCategories) === count(self::FEEDS)) {
            $error = 'Sumber berita sedang tidak merespons. Silakan coba segarkan kembali.';
        }

        return [
            'items' => $deduped,
            'counts' => $counts,
            'fetched_at' => now('Asia/Jakarta')->format('H:i').' WIB',
            'provider' => 'Google News ID (RSS)',
            'error' => $error,
        ];
    }

    /**
     * Parse an RSS 2.0 XML document safely into normalized article records.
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

        Carbon::setLocale('id');
        $articles = [];

        foreach ($xml->channel->item as $item) {
            $rawTitle = html_entity_decode(trim((string) ($item->title ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $link = trim((string) ($item->link ?? ''));
            $source = trim((string) ($item->source ?? ''));
            $pubRaw = trim((string) ($item->pubDate ?? ''));

            if ($rawTitle === '' || ! preg_match('#^https?://#i', $link)) {
                continue;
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
                'link' => $link,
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

    /**
     * Deduplicate headlines across categories and sort newest first.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function deduplicateAndSort(array $items): array
    {
        usort($items, static fn (array $a, array $b): int => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));

        $seen = [];
        $unique = [];
        foreach ($items as $item) {
            $normTitle = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) ($item['title'] ?? ''))));
            if ($normTitle === '' || isset($seen[$normTitle])) {
                continue;
            }
            $seen[$normTitle] = true;
            $unique[] = $item;
            if (count($unique) >= 30) {
                break;
            }
        }

        return $unique;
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
            'provider' => 'Google News ID (RSS)',
            'error' => $error,
        ];
    }
}
