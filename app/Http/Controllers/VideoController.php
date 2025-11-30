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

        $apiKey = config('services.tiktok.key');
        $apiUrl = config('services.tiktok.url');
        $apiHost = config('services.tiktok.host');

        if (empty($apiUrl) || empty($apiKey)) {
            return view('tiktok', ['error' => 'TikTok API belum dikonfigurasi.']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost
            ])->get($apiUrl, ['url' => $request->url]);

            if ($response->successful()) {
                $data = $this->normalizeApiResponse($response->json());
                return view('tiktok', ['data' => $data]);
            }

            Log::error('TikTok API request failed', ['status' => $response->status()]);
            return view('tiktok', ['error' => 'Gagal mengambil data dari API.']);

        } catch (\Throwable $e) {
            return view('tiktok', ['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    public function processInsta(Request $request) {
        $request->validate([
            'url' => 'required|url'
        ]);

        $apiKey = config('services.insta.key');
        $apiUrl = config('services.insta.url');
        $apiHost = config('services.insta.host');

        if (empty($apiUrl) || empty($apiKey)) {
            return view('insta', ['error' => 'Instagram API belum dikonfigurasi.']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost
            ])->get($apiUrl, ['url' => $request->url]);

            if ($response->successful()) {
                $data = $this->normalizeApiResponse($response->json());
                return view('insta', ['data' => $data]);
            }

            Log::error('Insta API request failed', ['status' => $response->status()]);
            return view('insta', ['error' => 'Gagal mengambil data dari API.']);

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
        $apiHost = config('services.twitter.host') ?? config('services.twitter.host'); // Fallback

        if (empty($apiUrl) || empty($apiKey)) {
            return view('twitter', ['error' => 'Twitter API belum dikonfigurasi.']);
        }

        try {
            $response = Http::withHeaders([
                'X-RapidAPI-Key' => $apiKey,
                'X-RapidAPI-Host' => $apiHost
            ])->get($apiUrl, ['url' => $request->url]);

            if ($response->successful()) {
                $data = $this->normalizeApiResponse($response->json());
                return view('twitter', ['data' => $data]);
            }

            Log::error('Twitter API request failed', ['status' => $response->status()]);
            return view('twitter', ['error' => 'Gagal mengambil data dari API.']);

        } catch (\Throwable $e) {
            return view('twitter', ['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    public function downloadMedia(Request $request)
    {
        $url = $request->query('url');
        
        if (empty($url)) {
            return back()->with('error', 'URL tidak valid.');
        }

        try {
            // Setup Stream agar server tidak kehabisan RAM saat download video besar
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
                'Referer' => 'https://www.google.com/'
            ])
            ->withOptions(['verify' => false, 'stream' => true]) // Aktifkan Stream
            ->get($url);

            if (!$response->successful()) {
                return back()->with('error', 'Gagal mengambil file.');
            }

            $contentType = $response->header('Content-Type');
            
            // Tentukan nama file yang rapi
            $path = parse_url($url, PHP_URL_PATH);
            $filename = basename($path);
            
            // Bersihkan query params dari nama file
            if (strpos($filename, '?') !== false) {
                $filename = substr($filename, 0, strpos($filename, '?'));
            }

            // Fallback ekstensi jika nama file tidak punya ekstensi
            if (empty($filename) || strpos($filename, '.') === false) {
                $ext = 'jpg';
                if (strpos($contentType, 'video') !== false) $ext = 'mp4';
                elseif (strpos($contentType, 'png') !== false) $ext = 'png';
                elseif (strpos($contentType, 'webp') !== false) $ext = 'webp';
                $filename = 'media_' . time() . '.' . $ext;
            }

            // PENTING: Gunakan streamDownload + Header Content-Disposition: attachment
            return response()->streamDownload(function () use ($response) {
                echo $response->getBody();
            }, $filename, [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);

        } catch (\Throwable $e) {
            Log::error('Download Error: ' . $e->getMessage());
            // Fallback: Jika server gagal proxy, redirect user ke URL asli
            return redirect($url);
        }
    }

    /**
     * Method ini sama dengan sebelumnya, tapi pastikan tidak menghapus query params (?sig=...) 
     * karena itu berisi token akses gambar.
     */
    private function normalizeApiResponse($response)
    {
        if (!is_array($response)) {
            return ['media' => [], 'cover' => '', 'author' => '', 'description' => '', 'video' => ''];
        }

        $mediaImages = [];
        $videoUrl = '';
        $cover = '';

        // --- STEP 1: CARI GAMBAR (Prioritas Utama - TikTok Slide) ---
        $candidates = [];
        $this->recursiveFindImages($response, $candidates);

        if (!empty($candidates)) {
            $uniqueMap = [];
            foreach ($candidates as $img) {
                if (!is_string($img) || !preg_match('#^https?://#i', $img)) continue;
                $low = strtolower($img);
                
                // Filter Sampah
                if (strpos($low, 'avatar') !== false || strpos($low, 'profile') !== false || 
                    strpos($low, 'music') !== false || strpos($low, 'cover') !== false || 
                    strpos($low, 'thumb') !== false || strpos($low, 'icon') !== false ||
                    strpos($low, 'min.') !== false) {
                    continue;
                }

                $path = strtok($img, '?'); 
                if (!in_array($path, $uniqueMap)) {
                    $uniqueMap[] = $path;
                    $mediaImages[] = $img;
                }
            }
        }

        // --- STEP 2: CARI VIDEO NO-WATERMARK (Hanya jika gambar kosong) ---
        if (empty($mediaImages)) {
            
            // A. CEK PRIORITAS TINGGI (Key yang pasti No-Watermark di banyak API)
            // Cek langsung path umum RapidAPI TikTok
            $priorityKeys = ['hdplay', 'nwm_video_url', 'nwm_video_url_HQ', 'video_no_watermark', 'hd_play', 'play'];
            
            // Fungsi helper kecil untuk cek key di root data
            $checkPriority = function($dataset) use ($priorityKeys) {
                if(!is_array($dataset)) return null;
                foreach($priorityKeys as $pk) {
                    if(!empty($dataset[$pk]) && is_string($dataset[$pk])) return $dataset[$pk];
                }
                return null;
            };

            // Cek di root level dan level 'data'
            $videoUrl = $checkPriority($response);
            if(empty($videoUrl)) $videoUrl = $checkPriority($response['data'] ?? []);

            // B. Jika tidak ketemu di key prioritas, LAKUKAN DEEP SEARCH PINTAR
            if (empty($videoUrl)) {
                
                // Cek Twitter Variant dulu (kualitas HD)
                $variants = $response['extended_entities']['media'][0]['video_info']['variants'] ?? 
                            $response['data']['extended_entities']['media'][0]['video_info']['variants'] ?? 
                            $response['variants'] ?? [];
                
                if (!empty($variants)) {
                    $bestBitrate = -1;
                    foreach ($variants as $v) {
                        if (($v['content_type'] ?? '') == 'video/mp4' && isset($v['bitrate']) && $v['bitrate'] > $bestBitrate) {
                            $bestBitrate = $v['bitrate'];
                            $videoUrl = $v['url'];
                        }
                    }
                }

                // Cek Recursive Video (Dengan Blacklist Watermark)
                if (empty($videoUrl)) {
                    $videoCandidates = [];
                    $this->recursiveFindVideos($response, $videoCandidates);
                    if (!empty($videoCandidates)) {
                        // Ambil yang terakhir ditemukan (kadang yang HD ditaruh di bawah)
                        // atau ambil yang pertama jika array cuma 1
                        $videoUrl = $videoCandidates[0]; 
                    }
                }
            }
        }

        // --- STEP 3: METADATA ---
        $author = $response['author']['nickname'] ?? $response['author']['unique_id'] ?? $response['author']['name'] ?? 'User';
        $description = $response['description'] ?? $response['desc'] ?? $response['title'] ?? $response['text'] ?? '';
        
        $cover = $response['cover'] ?? $response['origin_cover'] ?? ($response['data']['cover'] ?? '');
        if (empty($cover) && !empty($mediaImages)) {
            $cover = $mediaImages[0];
        }

        return [
            'media' => array_values($mediaImages),
            'video' => $videoUrl,
            'cover' => $cover,
            'author' => $author,
            'description' => $description
        ];
    }
    
    // Helper untuk membandingkan URL tanpa query params
    private function cleanUrlBase($url) {
        return strtok($url, '?');
    }

    private function extractMediaUrls($data, $limit = 30)
    {
        // (Tetap sama seperti kode sebelumnya)
        $found = [];
        $count = 0;
        $walker = function ($node) use (&$walker, &$found, &$count, $limit) {
            if ($count >= $limit) return;
            if (is_string($node)) {
                if (preg_match('#^https?://.*(jpg|jpeg|png|webp|mp4)#i', $node)) {
                    $found[] = $node;
                    $count++;
                }
                return;
            }
            if (is_array($node)) {
                foreach ($node as $v) {
                    if ($count >= $limit) break;
                    $walker($v);
                }
            }
        };
        $walker($data);
        return array_values(array_unique($found));
    }

    /**
     * Helper: Mencari URL GAMBAR (jpg, png, webp) di kedalaman JSON berapapun
     */
    private function recursiveFindImages($data, &$results) {
        if (is_array($data)) {
            // Jika ada key 'images', prioritas ambil isinya
            if (isset($data['images']) && is_array($data['images'])) {
                foreach ($data['images'] as $img) {
                     if (is_string($img)) $results[] = $img;
                     elseif (isset($img['url_list'][0])) $results[] = $img['url_list'][0];
                     elseif (isset($img['url'])) $results[] = $img['url'];
                }
            }

            foreach ($data as $key => $value) {
                // Skip key yang berisi metadata user/music agar tidak salah ambil avatar/cover lagu
                if ($key === 'author' || $key === 'music' || $key === 'music_info' || $key === 'owner' || $key === 'u_info') continue;
                $this->recursiveFindImages($value, $results);
            }
        } elseif (is_string($data)) {
            // Regex mencari ekstensi gambar
            if (preg_match('/\.(jpe?g|webp|png)(\?|$)/i', $data)) {
                $results[] = $data;
            }
        }
    }

    /**
     * Helper: Mencari URL VIDEO (mp4) di kedalaman JSON berapapun
     */
/**
     * Helper: Mencari URL VIDEO (mp4) tapi MENGHINDARI key watermark
     */
    private function recursiveFindVideos($data, &$results) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                // --- BLACKLIST KEYS ---
                // Skip key yang mengandung indikator Audio atau Watermark
                // 'wm' = watermark, 'sound' = audio, 'music' = audio
                if (strpos($key, 'music') !== false || 
                    strpos($key, 'sound') !== false || 
                    strpos($key, 'wm') !== false ||         // Blokir 'wmplay', 'wm_video'
                    strpos($key, 'watermark') !== false) {  // Blokir 'video_watermark'
                    continue; 
                }

                $this->recursiveFindVideos($value, $results);
            }
        } elseif (is_string($data)) {
            // Regex link mp4
            if (preg_match('#^https?://.*\.mp4(\?|$)#i', $data)) {
                // Double check: jangan ambil jika URL sendiri mengandung kata watermark
                if (strpos($data, 'music') === false && 
                    strpos($data, '.mp3') === false &&
                    strpos($data, 'watermark') === false) {
                    $results[] = $data;
                }
            }
        }
    }
}