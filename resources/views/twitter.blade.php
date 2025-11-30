@extends('layouts.app')

@section('title', 'Twitter')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 text-center">
        <h2 class="text-2xl font-bold mb-6 flex items-center justify-center gap-2">
            <i class="fab fa-twitter text-black"></i> Twitter Downloader
        </h2>
        
        <form action="{{ route('twitter.process') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="text" name="url" required placeholder="Tempel link Tweet..." 
                   class="w-full p-4 border rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-800 bg-gray-50">
            <button type="submit" class="bg-black text-white py-3 rounded-lg font-bold hover:bg-gray-800 transition">
                CHECK TWEET
            </button>
        </form>
    </div>

    @if(isset($data))
    <div class="mt-8 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
        @php
            $description = is_string($data['description'] ?? '') ? $data['description'] : 'Tweet Content';
            $videoUrl = '';
            $video = $data['video'] ?? null;

            if (is_string($video)) {
                $videoUrl = $video;
            } elseif (is_array($video)) {
                if (!empty($video['HD']) && is_string($video['HD'])) {
                    $videoUrl = $video['HD'];
                } elseif (!empty($video['SD']) && is_string($video['SD'])) {
                    $videoUrl = $video['SD'];
                } elseif (isset($video[0]) && is_string($video[0])) {
                    $videoUrl = $video[0];
                } elseif (!empty($video['url']) && is_string($video['url'])) {
                    $videoUrl = $video['url'];
                }
            }
        @endphp

        <p class="text-sm text-gray-600 mb-4">{{ $description }}</p>

        {{-- Compute images first and show ONLY one output (images OR video OR message) --}}
        @php
            $images = [];
            foreach ($data['media'] ?? [] as $m) {
                if (!is_string($m)) continue;
                $low = strtolower($m);
                // require image extension and prefer Twitter CDN hosts
                if (preg_match('/\.(jpe?g|png|webp|gif)(\?|$)/i', $m) || stripos($low, '/image/') !== false) {
                    // basic exclusion heuristics (thumbnail/profile)
                    if (strpos($low, 'avatar') !== false || strpos($low, 'profile') !== false || strpos($low, 'thumbnail') !== false || strpos($low, '/thumb') !== false || strpos($low, 'preview') !== false) continue;
                    // prefer twitter cdn hosts
                    $host = '';
                    $parts = parse_url($m);
                    if ($parts !== false && !empty($parts['host'])) $host = strtolower($parts['host']);
                    if (strpos($host, 'pbs.twimg.com') === false && strpos($host, 'twimg') === false && strpos($host, 'twitter') === false) continue;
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
                        <a href="{{ route('image.download') }}?url={{ urlencode($img) }}" class="text-sm text-black font-bold">Download Gambar &darr;</a>
                    </div>
                @endforeach
            </div>
        </div>
        @else
            @if($videoUrl)
            <div class="rounded-lg overflow-hidden bg-black">
                <video controls class="w-full">
                    <source src="{{ $videoUrl }}" type="video/mp4">
                </video>
            </div>

            <a href="{{ $videoUrl }}" download class="block w-full border-2 border-black text-black text-center py-3 rounded-lg mt-4 font-bold hover:bg-black hover:text-white transition">
                Download MP4
            </a>
            @else
                <p class="text-sm text-gray-500">Video tidak tersedia.</p>
            @endif
        @endif
    </div>
    @endif
</div>
@endsection