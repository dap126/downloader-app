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
    <div class="mt-8 space-y-6">
        
        {{-- Info Author --}}
        <div class="bg-white p-4 rounded-xl shadow-sm border">
            <h3 class="font-bold text-gray-800">{{ $data['author'] }}</h3>
            <p class="text-sm text-gray-600 mt-1 line-clamp-3">{{ $data['description'] }}</p>
        </div>

        {{-- VIDEO SECTION --}}
        @if(!empty($data['video']))
            <a href="{{ route('download.media', ['url' => $data['video']]) }}" 
               class="block w-full bg-purple-600 text-white text-center py-2 rounded mt-3 font-bold hover:bg-purple-700">
               Download Video
            </a>
        @endif

        {{-- IMAGES SECTION (Hanya muncul jika array media tidak kosong) --}}
        @if(!empty($data['media']) && count($data['media']) > 0)
            @foreach($data['media'] as $index => $imgUrl)
            <div class="bg-white p-4 rounded-xl shadow-sm border">
                <h3 class="font-bold text-gray-700 mb-2">Slide {{ $index + 1 }}</h3>
                <img src="{{ route('download.media', ['url' => $imgUrl]) }}" 
                     alt="Slide {{ $index + 1 }}" 
                     class="w-full rounded-lg"
                     loading="lazy">
                <a href="{{ route('download.media', ['url' => $imgUrl]) }}" 
                   class="block w-full bg-pink-600 text-white text-center py-2 rounded mt-3 font-bold hover:bg-pink-700">
                   Download Foto
                </a>
            </div>
            @endforeach
        @endif
        
        @if(empty($data['video']) && empty($data['media']))
            <div class="p-4 bg-red-100 text-red-600 rounded-lg text-center">
                Media tidak ditemukan.
            </div>
        @endif

    </div>
    @endif
</div>
@endsection