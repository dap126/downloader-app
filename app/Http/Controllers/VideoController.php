<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VideoController extends Controller
{
    public function indexTiktok()
    {
        return view('tiktok');
    }

    public function indexInsta()
    {
        return view('insta');
    }

    public function indexTwitter()
    {
        return view('twitter');
    }

    public function processTiktok(Request $request) {
        $request->validate([
            'url' => 'required|url'
        ]);

        // Ambil data dari config
        $apiKey = config('services.tiktok.key');
        $apiUrl = config('services.tiktok.url');
        $apiHost = config('services.tiktok.host');

        if (empty($apiUrl) || empty($apiKey)) {
            return view('tiktok', ['error' => 'TikTok API belum dikonfigurasi. Periksa .env dan config/services.php']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost
            ])->get($apiUrl, [
                'url' => $request->url
            ]);

            if ($response->successful()) {
                $json = $response->json();
                // API response received
                $data = $this->normalizeApiResponse($json);
                return view('tiktok', ['data' => $data]);
            }

            // Log non-success response
            Log::error('TikTok API request failed', ['status' => $response->status()]);
            return view('tiktok', ['error' => 'Gagal mengambil data dari API (status ' . $response->status() . ')']);

        } catch (\Throwable $e) {
            return view('tiktok', ['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    public function processInsta(Request $request) {
        // Validasi input URL
        $request->validate([
            'url' => 'required|url'
        ]);

        // Ambil data dari config
        $apiKey = config('services.insta.key');
        $apiUrl = config('services.insta.url');
        $apiHost = config('services.insta.host');

        if (empty($apiUrl) || empty($apiKey)) {
            return view('insta', ['error' => 'Instagram API belum dikonfigurasi. Periksa .env dan config/services.php']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost
            ])->get($apiUrl, [
                'url' => $request->url
            ]);

            if ($response->successful()) {
                $json = $response->json();
                // API response received
                $data = $this->normalizeApiResponse($json);
                return view('insta', ['data' => $data]);
            }

            // Log non-success response
            Log::error('Insta API request failed', ['status' => $response->status()]);
            return view('insta', ['error' => 'Gagal mengambil data dari API (status ' . $response->status() . ')']);

        } catch (\Throwable $e) {
            return view('insta', ['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    public function processTwitter(Request $request)
    {

        $request->validate([
            'url' => 'required|url'
        ]);

        $apiUrl = config('services.twitter.url');
        $apiKey = config('services.twitter.key');

        if (empty($apiUrl) || empty($apiKey)) {
            return view('twitter', ['error' => 'Twitter API belum dikonfigurasi.']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost ?? config('services.twitter.host')
            ])->get($apiUrl, [
                'url' => $request->url
            ]);

            if ($response->successful()) {
                $json = $response->json();
                        // API response received
                $data = $this->normalizeApiResponse($json);
                return view('twitter', ['data' => $data]);
            }

            // Log non-success response
            Log::error('Twitter API request failed', ['status' => $response->status()]);
            return view('twitter', ['error' => 'Gagal mengambil data dari API (status ' . $response->status() . ')']);

        } catch (\Throwable $e) {
            return view('twitter', ['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    /**
     * Proxy a single image URL and return it as a download.
     * GET param: url (encoded image url)
     */
    public function downloadImage(Request $request)
    {
        $url = $request->query('url');
        if (empty($url) || !is_string($url) || !preg_match('#^https?://#i', $url)) {
            return back()->with('error', 'URL gambar tidak valid.');
        }

        try {
            $resp = Http::withOptions(['verify' => true])->timeout(30)->get($url);
            if (!$resp->successful()) {
                return back()->with('error', 'Gagal mengambil gambar (status ' . $resp->status() . ').');
            }

            $body = $resp->body();
            $contentType = $resp->header('Content-Type') ?? 'application/octet-stream';

            // Determine filename from URL path or fallback
            $path = parse_url($url, PHP_URL_PATH) ?: '';
            $name = basename($path);
            if (empty($name) || strpos($name, '.') === false) {
                // try to infer extension from content-type
                $ext = '';
                if (strpos($contentType, 'jpeg') !== false) $ext = 'jpg';
                elseif (strpos($contentType, 'png') !== false) $ext = 'png';
                elseif (strpos($contentType, 'gif') !== false) $ext = 'gif';
                elseif (strpos($contentType, 'webp') !== false) $ext = 'webp';
                $name = 'image_' . time() . ($ext ? '.' . $ext : '');
            }

            return response()->streamDownload(function() use ($body) {
                echo $body;
            }, $name, [
                'Content-Type' => $contentType,
            ]);

        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan saat mengambil gambar: ' . $e->getMessage());
        }
    }



    /**
     * Normalize various API responses into a consistent shape for views.
     * Returns array with keys: media (array of urls), cover, author, description, video
     */
    private function normalizeApiResponse($response)
    {
        if (!is_array($response)) {
            return ['media' => [], 'cover' => '', 'author' => '', 'description' => '', 'video' => ''];
        }

        // Prefer explicit `images` field from provider response (these are the post's photos)
        if (!empty($response['images']) && is_array($response['images'])) {
            // Normalize `images` entries to URL strings and apply strict exclusion heuristics.
            // We compare base paths (without query) to exclude avatar/cover variants that only differ by query params.
            $rawImages = $response['images'];
            $media = [];

            // build exclude base paths
            $excludeBases = [];
            if (!empty($response['author']['avatar'])) $excludeBases[] = $this->urlBase($response['author']['avatar']);
            if (!empty($response['music_info']['cover'])) $excludeBases[] = $this->urlBase($response['music_info']['cover']);
            if (!empty($response['cover'])) $excludeBases[] = $this->urlBase($response['cover']);
            // Twitter / X shapes: profile image located under user.profile or user.profile_image
            if (!empty($response['user']['profile'])) $excludeBases[] = $this->urlBase($response['user']['profile']);
            if (!empty($response['user']['profile_image'])) $excludeBases[] = $this->urlBase($response['user']['profile_image']);
            if (!empty($response['user']['profile_image_url_https'])) $excludeBases[] = $this->urlBase($response['user']['profile_image_url_https']);

            foreach ($rawImages as $img) {
                $url = '';
                if (is_string($img)) {
                    $url = $img;
                } elseif (is_array($img)) {
                    foreach (['url', 'src', 'image', 'link', 'original', 'path'] as $k) {
                        if (!empty($img[$k]) && is_string($img[$k])) {
                            $url = $img[$k];
                            break;
                        }
                    }
                }
                if (empty($url)) continue;

                $base = $this->urlBase($url);
                // skip if base matches any known exclude base (avatar/cover)
                $skip = false;
                foreach ($excludeBases as $eb) {
                    if (!empty($eb) && $eb === $base) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) continue;

                $lu = strtolower($url);
                // additional heuristic exclusions
                if (strpos($lu, 'avatar') !== false || strpos($lu, 'profile') !== false || strpos($lu, 'thumbnail') !== false || strpos($lu, '/thumb') !== false || strpos($lu, 'preview') !== false || strpos($lu, 'poster') !== false || strpos($lu, '/icon') !== false) continue;
                if (preg_match('/(_thumb|-thumb|_thumbnail|-thumbnail)\./i', $url)) continue;
                if (strpos($lu, 'thumb=') !== false || strpos($lu, 'preview=') !== false) continue;
                if (preg_match('/(size|s)=\d{1,3}(&|$)/i', $url)) continue;

                $media[] = $url;
            }
            $media = array_values(array_unique($media));
        } else {
            // Fall back to scanning the response for media-like URLs
            $media = $this->extractMediaUrls($response);

                // If nothing found, try common top-level keys used by various providers
            if (empty($media)) {
                $candidateKeys = ['data', 'result', 'download', 'downloads', 'video', 'media', 'items', 'post', 'response'];
                foreach ($candidateKeys as $key) {
                    if (!empty($response[$key])) {
                        $candidate = $response[$key];
                        $found = $this->extractMediaUrls($candidate);
                        if (!empty($found)) {
                            $media = array_merge($media, $found);
                            break;
                        }
                    }
                }
            }

            // Also check nested objects that sometimes contain download urls
            if (empty($media)) {
                foreach ($response as $k => $v) {
                    if (is_array($v) && count($v) > 0) {
                        $found = $this->extractMediaUrls($v);
                        if (!empty($found)) {
                            $media = array_merge($media, $found);
                            break;
                        }
                    }
                }
            }
        
        // Twitter-specific: prefer images listed under `extended_entities.media` or `entities.media`
        $twitterMedia = [];
        if (!empty($response['extended_entities']['media']) && is_array($response['extended_entities']['media'])) {
            foreach ($response['extended_entities']['media'] as $m) {
                if (!empty($m['media_url_https'])) $twitterMedia[] = $m['media_url_https'];
                elseif (!empty($m['media_url'])) $twitterMedia[] = $m['media_url'];
                elseif (!empty($m['url'])) $twitterMedia[] = $m['url'];
            }
        } elseif (!empty($response['entities']['media']) && is_array($response['entities']['media'])) {
            foreach ($response['entities']['media'] as $m) {
                if (!empty($m['media_url_https'])) $twitterMedia[] = $m['media_url_https'];
                elseif (!empty($m['media_url'])) $twitterMedia[] = $m['media_url'];
                elseif (!empty($m['url'])) $twitterMedia[] = $m['url'];
            }
        }

        // RapidAPI / other shapes: media_list, or media.photo array
        if (empty($twitterMedia)) {
            if (!empty($response['media_list']) && is_array($response['media_list'])) {
                foreach ($response['media_list'] as $m) {
                    if (!empty($m['src']) && is_string($m['src'])) $twitterMedia[] = $m['src'];
                    elseif (!empty($m['media_url']) && is_string($m['media_url'])) $twitterMedia[] = $m['media_url'];
                }
            }

            if (empty($twitterMedia) && !empty($response['media']['photo']) && is_array($response['media']['photo'])) {
                foreach ($response['media']['photo'] as $p) {
                    if (!empty($p['url'])) $twitterMedia[] = $p['url'];
                    elseif (!empty($p['src'])) $twitterMedia[] = $p['src'];
                    elseif (!empty($p['expandedUrl'])) $twitterMedia[] = $p['expandedUrl'];
                }
            }
        }

        if (!empty($twitterMedia)) {
            // whitelist Twitter CDN hosts (pbs.twimg.com / twimg)
            $twitterFiltered = array_values(array_filter(array_unique($twitterMedia), function ($u) {
                $host = '';
                $p = parse_url($u);
                if ($p !== false && !empty($p['host'])) $host = strtolower($p['host']);
                return (strpos($host, 'twimg') !== false || strpos($host, 'pbs.twimg.com') !== false || strpos($host, 'twitter') !== false);
            }));
            if (!empty($twitterFiltered)) {
                $media = $twitterFiltered;
            }
        }
        }

        // If we got a mixture of images and other URLs, filter to image-like URLs for the `media` list
        $imagesOnly = [];
        foreach ($media as $m) {
            if (!is_string($m)) continue;
            if (preg_match('/\.(jpe?g|png|webp|gif)(\?|$)/i', $m) || stripos($m, '/image/') !== false) {
                $imagesOnly[] = $m;
            }
        }

        // Build an exclude list from common non-post locations (author avatar, music cover, comments, replies)
        $excludeUrls = [];
        if (!empty($response['author'])) {
            $excludeUrls = array_merge($excludeUrls, $this->extractMediaUrls($response['author']));
            if (!empty($response['author']['avatar'])) $excludeUrls[] = $response['author']['avatar'];
        }
        if (!empty($response['music_info'])) {
            $excludeUrls = array_merge($excludeUrls, $this->extractMediaUrls($response['music_info']));
            if (!empty($response['music_info']['cover'])) $excludeUrls[] = $response['music_info']['cover'];
        }
        if (!empty($response['cover'])) $excludeUrls[] = $response['cover'];
        if (!empty($response['user'])) {
            $excludeUrls = array_merge($excludeUrls, $this->extractMediaUrls($response['user']));
        }
        // comments/replies often contain avatars or screenshots; exclude their images
        if (!empty($response['comments'])) $excludeUrls = array_merge($excludeUrls, $this->extractMediaUrls($response['comments']));
        if (!empty($response['replies'])) $excludeUrls = array_merge($excludeUrls, $this->extractMediaUrls($response['replies']));

        // Normalize excludes and add heuristic patterns (avatar/profile/thumb/icon/thumbnail)
        $excludeUrls = array_values(array_unique(array_filter(array_map('strval', $excludeUrls))));

        $media = [];
        if (!empty($imagesOnly)) {
            foreach (array_values(array_unique($imagesOnly)) as $u) {
                $lu = strtolower($u);
                // skip if exactly matches an excluded URL
                if (in_array($u, $excludeUrls, true)) continue;
                // skip if URL contains avatar/profile/thumb/icon/emoji indicators
                if (strpos($lu, 'avatar') !== false || strpos($lu, 'profile') !== false || strpos($lu, '/icon') !== false || strpos($lu, 'emoji') !== false) continue;

                // skip common thumbnail/preview indicators (path or filename)
                if (strpos($lu, 'thumbnail') !== false || strpos($lu, '/thumb') !== false || strpos($lu, '/thumbnails') !== false || strpos($lu, '/thumbs') !== false || strpos($lu, 'preview') !== false || strpos($lu, 'poster') !== false) continue;
                if (strpos($lu, 'profile_image') !== false || strpos($lu, 'profile_pic') !== false) continue;
                if (strpos($lu, 'thumb=') !== false || strpos($lu, 'preview=') !== false) continue;
                if (preg_match('/(_thumb|-thumb|_thumbnail|-thumbnail)\./i', $u)) continue;

                // skip very small thumbnail patterns or query params indicating tiny sizes
                if (preg_match('/(size|s)=\d{1,3}(&|$)/i', $u)) continue;

                $media[] = $u;
            }
            $media = array_values($media);
        } else {
            // Keep whatever media we found (e.g., video URLs) if no images found
            $media = array_values(array_unique($media));
        }

        // pick cover: first non-mp4 image
        $cover = '';
        foreach ($media as $m) {
            if (is_string($m) && strpos($m, '.mp4') === false) {
                $cover = $m;
                break;
            }
        }

        // pick video: first mp4
        $video = '';
        foreach ($media as $m) {
            if (is_string($m) && strpos($m, '.mp4') !== false) {
                $video = $m;
                break;
            }
        }

        // If still no video found, try to look for known video keys directly
        if (empty($video)) {
            $videoKeys = ['videoUrl', 'video_url', 'downloadUrl', 'download_url', 'play', 'playAddr', 'play_url'];
            foreach ($videoKeys as $vk) {
                if (!empty($response[$vk]) && is_string($response[$vk]) && preg_match('#^https?://#i', $response[$vk])) {
                    $video = $response[$vk];
                    break;
                }
            }
        }

        // Filter out obvious audio-only URLs (e.g. mime_type=audio, hosts containing 'music')
        if (!empty($media)) {
            $videoCandidates = array_values(array_filter($media, function ($u) {
                if (!is_string($u)) return false;
                $low = strtolower($u);
                if (strpos($low, 'mime_type=audio') !== false) return false;
                if (preg_match('#//[^/]*music#i', $u)) return false;
                if (preg_match('#\.mp4($|[\?])#i', $u)) return true;
                if (strpos($low, '/video/') !== false) return true;
                return false;
            }));

                if (!empty($videoCandidates)) {
                $video = $videoCandidates[0];
            }
        }

        // author & description heuristics
        $author = $response['author']['nickname'] ?? $response['author']['name'] ?? $response['author'] ?? '';
        if (is_array($author)) {
            $author = $author[0] ?? '';
        }
        $description = $response['description'] ?? $response['desc'] ?? $response['title'] ?? '';

        return [
            'media' => array_values(array_filter($media)),
            'cover' => $cover,
            'author' => $author,
            'description' => $description,
            'video' => $video,
        ];
    }

    /**
     * Recursively extract URL-like strings from response arrays.
     */
    private function extractMediaUrls($data, $limit = 20)
    {
        $found = [];
        $count = 0;

        $walker = function ($node) use (&$walker, &$found, &$count, $limit) {
            if ($count >= $limit) return;

            if (is_string($node)) {
                if (preg_match('#^https?://#i', $node)) {
                    $found[] = $node;
                    $count++;
                }
                return;
            }

            if (is_array($node)) {
                foreach ($node as $k => $v) {
                    if ($count >= $limit) break;
                    $walker($v);
                }
            }
        };

        $walker($data);

        // dedupe preserving order
        $unique = array_values(array_unique($found));
        return $unique;
    }

    /**
     * Return scheme://host/path (no query or fragment) for a URL string.
     */
    private function urlBase($url)
    {
        if (!is_string($url) || $url === '') return '';
        $parts = parse_url($url);
        if ($parts === false) return '';
        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';
        if ($scheme === '' || $host === '') return $host . $path;
        return $scheme . '://' . $host . $path;
    }
}
