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
            <input type="text" name="url" required placeholder="Paste Link TikTok..." 
                   class="w-full p-4 border rounded-lg focus:outline-none focus:ring-2 focus:ring-pink-500 bg-gray-50">
            <button type="submit" class="bg-pink-600 text-white py-3 rounded-lg font-bold hover:bg-pink-700 transition">
                DOWNLOAD
            </button>
        </form>
    </div>

    @if(isset($data))
    <div class="mt-8 space-y-6">

        {{-- INFO AUTHOR --}}
        <div class="bg-white p-4 rounded-xl shadow-sm border flex items-start gap-4">
            <img src="{{ $data['cover'] ?: 'https://via.placeholder.com/50' }}" class="w-12 h-12 rounded-full object-cover bg-gray-200">
            <div>
                <h4 class="font-bold text-gray-800">{{ $data['author'] }}</h4>
                <p class="text-sm text-gray-600 mt-1 line-clamp-2">{{ $data['description'] }}</p>
            </div>
        </div>

        {{-- KONDISI 1: JIKA ADA GAMBAR SLIDE (PHOTO MODE) --}}
        @if(!empty($data['media']) && count($data['media']) > 0)
            <div class="bg-white p-4 rounded-xl shadow-sm border">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h3 class="font-bold text-gray-700">Foto Slide</h3>
                    <span class="bg-pink-100 text-pink-600 text-xs px-2 py-1 rounded-full font-bold">{{ count($data['media']) }} Slide</span>
                </div>
                
                <div class="space-y-6">
                    @foreach($data['media'] as $index => $img)
                    <div class="border rounded-lg p-3 bg-gray-50">
                        {{-- Menggunakan Route Proxy agar gambar tidak broken & bisa didownload --}}
                        <img src="{{ route('download.media', ['url' => $img]) }}" 
                             class="w-full rounded-lg mb-3 shadow-sm" 
                             alt="Slide {{ $index + 1 }}"
                             loading="lazy">
                        
                        <a href="{{ route('download.media', ['url' => $img]) }}" 
                           class="block w-full bg-pink-600 text-white text-center py-2 rounded text-sm font-bold hover:bg-pink-700 transition">
                           Download Foto #{{ $index + 1 }}
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>

        {{-- KONDISI 2: JIKA VIDEO BIASA --}}
        @elseif(!empty($data['video']))
            <div class="bg-white p-4 rounded-xl shadow-sm border">
                <h3 class="font-bold text-gray-700 mb-2">Video Result</h3>
                <div class="relative rounded-lg overflow-hidden bg-black aspect-[9/16] max-h-[500px] mx-auto">
                    <video controls class="w-full h-full object-contain">
                        <source src="{{ $data['video'] }}" type="video/mp4">
                        Browser Anda tidak mendukung tag video.
                    </video>
                </div>

                <a href="{{ route('download.media', ['url' => $data['video']]) }}" 
                   class="block w-full bg-gray-900 text-white text-center py-3 rounded-lg mt-4 font-bold hover:bg-black transition">
                    <i class="fas fa-download mr-2"></i> Download Video
                </a>
            </div>

        {{-- KONDISI 3: MEDIA TIDAK DITEMUKAN --}}
        @else
            <div class="p-6 bg-yellow-50 text-yellow-700 rounded-xl text-center border border-yellow-200">
                <p class="font-bold">Media tidak ditemukan.</p>
                <p class="text-sm mt-1">Pastikan akun tidak di-private atau link valid.</p>
            </div>
        @endif

    </div>
    @endif

    {{-- ERROR MESSAGE --}}
    @if(isset($error))
        <div class="mt-6 p-4 bg-red-100 text-red-700 rounded-lg text-center border border-red-200">
            {{ $error }}
        </div>
    @endif
</div>
@endsection