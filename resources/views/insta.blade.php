@extends('layouts.app')

@section('title', 'Instagram')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 text-center">
        <h2 class="text-2xl font-bold mb-6 flex items-center justify-center gap-2">
            <i class="fab fa-instagram text-purple-600"></i> Instagram Downloader
        </h2>
        
        <form action="{{ route('instagram.process') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="text" name="url" required placeholder="Link Post / Reels..." 
                   class="w-full p-4 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 bg-gray-50">
            <button type="submit" class="bg-gradient-to-r from-purple-600 to-pink-600 text-white py-3 rounded-lg font-bold hover:opacity-90 transition">
                CHECK POST
            </button>
        </form>
    </div>

    @if(isset($data))
    <div class="mt-8 space-y-4">
        {{-- Loop karena IG bisa banyak slide --}}
        @php
            $seen = [];
        @endphp
        @foreach($data['media'] ?? [] as $media)
        @php
            // Normalize media entry to a single URL string when possible
            $mediaUrl = '';
            if (is_string($media)) {
                $mediaUrl = $media;
            } elseif (is_array($media)) {
                $mediaUrl = $media['url'] ?? $media['src'] ?? ($media[0] ?? '');
            }

            // compute base (scheme://host/path) to avoid duplicates that differ only by query params
            $base = '';
            if (!empty($mediaUrl) && is_string($mediaUrl)) {
                $parts = parse_url($mediaUrl);
                if ($parts !== false) {
                    $scheme = $parts['scheme'] ?? '';
                    $host = $parts['host'] ?? '';
                    $path = $parts['path'] ?? '';
                    if ($scheme !== '' && $host !== '') {
                        $base = $scheme . '://' . $host . $path;
                    } else {
                        $base = $host . $path;
                    }
                }
            }

            if ($base !== '' && in_array($base, $seen, true)) {
                // skip duplicate
                continue;
            }
            if ($base !== '') $seen[] = $base;
        @endphp

        <div class="bg-white p-4 rounded-xl shadow-sm border">
            @if($mediaUrl && strpos($mediaUrl, '.mp4') !== false)
                <video controls class="w-full rounded-lg"><source src="{{ $mediaUrl }}" type="video/mp4"></video>
                <a href="{{ $mediaUrl }}" class="block text-right text-purple-600 font-bold mt-2 text-sm">Download Video &darr;</a>
                @elseif($mediaUrl)
                <img src="{{ $mediaUrl }}" class="w-full rounded-lg">
                <a href="{{ route('image.download') }}?url={{ urlencode($mediaUrl) }}" class="block text-right text-purple-600 font-bold mt-2 text-sm">Download Foto &darr;</a>
            @else
                <p class="text-sm text-gray-500">Media tidak tersedia.</p>
            @endif
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection