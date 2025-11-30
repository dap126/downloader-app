@extends('layouts.app')

@section('title', 'Twitter')

@section('content')
<div class="max-w-xl mx-auto">
    {{-- FORM INPUT --}}
    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 text-center">
        <h2 class="text-2xl font-bold mb-6 flex items-center justify-center gap-2">
            {{-- Icon Twitter --}}
            <svg class="w-6 h-6 text-black" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></svg>
            Twitter Downloader
        </h2>
        
        <form action="{{ route('twitter.process') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="text" name="url" required placeholder="Paste Tweet URL here..." 
                   class="w-full p-4 border rounded-lg focus:outline-none focus:ring-2 focus:ring-black bg-gray-50">
            <button type="submit" class="bg-black text-white py-3 rounded-lg font-bold hover:bg-gray-800 transition">
                CHECK TWEET
            </button>
        </form>
    </div>

    @if(isset($data))
    <div class="mt-8 space-y-6">

        {{-- BAGIAN 1: INFO TWEET --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
            @if(!empty($data['author']) && $data['author'] !== 'Unknown')
                <div class="font-bold text-lg mb-2 text-gray-900">{{ $data['author'] }}</div>
            @endif
            <p class="text-gray-700 whitespace-pre-wrap">{{ $data['description'] }}</p>
        </div>

        {{-- BAGIAN 2: VIDEO PLAYER (Jika ada) --}}
        @if(!empty($data['video']))
            <a href="{{ route('download.media', ['url' => $data['video']]) }}" 
               class="block w-full bg-black text-white text-center py-3 rounded-lg font-bold hover:bg-gray-800 transition">
                Download Video (MP4)
            </a>
        @endif

        {{-- BAGIAN 3: GAMBAR (Jika ada) --}}
        @if(!empty($data['media']) && count($data['media']) > 0)
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
            <h3 class="font-bold text-gray-800 mb-4 border-b pb-2">Media Gambar</h3>
            <div class="grid grid-cols-1 gap-6">
                @foreach($data['media'] as $img)
                    <div class="border rounded-lg p-2 bg-gray-50">
                        {{-- Menggunakan Route Proxy agar gambar tidak broken & bisa didownload --}}
                        <img src="{{ route('download.media', ['url' => $img]) }}" 
                             class="w-full rounded-lg mb-3 shadow-sm" 
                             alt="Tweet Media"
                             loading="lazy">
                        
                        <a href="{{ route('download.media', ['url' => $img]) }}" 
                           class="block w-full border-2 border-black text-black text-center py-2 rounded font-bold hover:bg-black hover:text-white transition">
                            Download Gambar &darr;
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ERROR HANDLING --}}
        @if(empty($data['video']) && empty($data['media']))
            <div class="p-4 bg-gray-100 text-gray-600 rounded-lg text-center border border-gray-300">
                Tidak ada media (Video/Gambar) yang ditemukan di Tweet ini.
            </div>
        @endif
        
    </div>
    @endif

    {{-- PESAN ERROR --}}
    @if(isset($error))
    <div class="mt-6 p-4 bg-red-100 text-red-700 rounded-lg text-center border border-red-200">
        {{ $error }}
    </div>
    @endif
</div>
@endsection