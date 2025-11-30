@extends('layouts.app')

@section('title', 'TikTok')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 text-center">
        <h2 class="text-2xl font-bold mb-6 flex items-center justify-center gap-2">
            <i class="fab fa-tiktok text-pink-600"></i> TikTok Downloader
        </h2>
        
        <form action="{{ route('tiktok.process') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="text" name="url" required placeholder="Tempel link TikTok di sini..." 
                   class="w-full p-4 border rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500 bg-gray-50">
            <button type="submit" class="bg-pink-600 text-white py-3 rounded-lg font-bold hover:bg-pink-700 transition">
                DOWNLOAD
            </button>
        </form>
    </div>

    @if(isset($data))
    <div class="mt-8 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
        @php
            // Normalize cover and video URL to avoid type errors
            $cover = '';
            $videoUrl = '';

            if (!empty($data['cover'])) {
                if (is_string($data['cover'])) {
                    $cover = $data['cover'];
                } elseif (is_array($data['cover'])) {
                    $cover = $data['cover']['url'] ?? ($data['cover'][0] ?? '');
                }
            }

            // video can be string, array of urls, or array of arrays
            if (!empty($data['video'])) {
                $v = $data['video'];
                if (is_string($v)) {
                    $videoUrl = $v;
                } elseif (is_array($v)) {
                    if (isset($v[0]) && is_string($v[0])) {
                        $videoUrl = $v[0];
                    } elseif (isset($v[0]['url'])) {
                        $videoUrl = $v[0]['url'];
                    }
                }
            }

            // fallback to play key
            if (empty($videoUrl) && !empty($data['play']) && is_string($data['play'])) {
                $videoUrl = $data['play'];
            }

            $author = is_array($data['author'] ?? null) ? ($data['author']['nickname'] ?? 'User') : ($data['author'] ?? 'User');
            $description = is_string($data['description'] ?? '') ? $data['description'] : '';
        @endphp

        <div class="flex items-start gap-4 mb-4">
            <img src="{{ $cover ?: 'https://via.placeholder.com/50' }}" class="w-12 h-12 rounded-full object-cover">
            <div>
                <h4 class="font-bold text-gray-800 text-sm">{{ $author }}</h4>
                <p class="text-xs text-gray-500 truncate w-64">{{ $description }}</p>
            </div>
        </div>

        {{-- Image gallery / download links (computed first so we show ONLY images OR video OR message) --}}
        @php
            $images = [];
            foreach ($data['media'] ?? [] as $m) {
                if (!is_string($m)) continue;
                $low = strtolower($m);
                if (preg_match('/\.(jpe?g|png|webp|gif)(\?|$)/i', $m) || strpos($low, '/image/') !== false) {
                    // apply same thumbnail/profile heuristics as controller view expects
                    if (strpos($low, 'avatar') !== false || strpos($low, 'profile') !== false || strpos($low, 'thumbnail') !== false || strpos($low, '/thumb') !== false || strpos($low, 'preview') !== false) continue;
                    $images[] = $m;
                }
            }
            $images = array_values(array_unique($images));
        @endphp

        @if(!empty($images))
            <div class="mt-6 space-y-4">
                <h3 class="font-bold">Gambar</h3>
                <div class="grid grid-cols-1 gap-4">
                    @foreach($images as $img)
                    <div class="bg-white p-4 rounded-lg border">
                        <img src="{{ $img }}" class="w-full rounded-lg mb-2">
                        <a href="{{ route('image.download') }}?url={{ urlencode($img) }}" class="text-sm text-purple-600 font-bold">Download Gambar &darr;</a>
                    </div>
                    @endforeach
                </div>
            </div>
        @else
            @if($videoUrl)
            <div class="relative rounded-lg overflow-hidden bg-black aspect-[9/16] max-h-96 mx-auto">
                <video controls class="w-full h-full object-contain">
                    <source src="{{ $videoUrl }}" type="video/mp4">
                </video>
            </div>

            <a href="{{ $videoUrl }}" download class="block w-full bg-gray-900 text-white text-center py-3 rounded-lg mt-4 font-bold hover:bg-black">
                <i class="fas fa-download mr-2"></i> Simpan ke Galeri
            </a>
            @else
                <p class="text-sm text-gray-500 mt-4">Video tidak tersedia.</p>
            @endif
        @endif
    </div>
    @endif
</div>
@endsection