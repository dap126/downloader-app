@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="text-center py-12">
    <h1 class="text-4xl font-bold mb-4 text-gray-800">Photo & Video Downloader</h1>
    <p class="text-gray-600 mb-10">Unduh video tanpa watermark dari platform favoritmu.</p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
        <a href="{{ route('tiktok.index') }}" class="group block bg-white p-8 rounded-xl shadow-sm hover:shadow-md transition border border-gray-100 hover:border-pink-200">
            <div class="w-16 h-16 bg-pink-100 text-pink-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fab fa-tiktok"></i>
            </div>
            <h3 class="font-bold text-lg mb-2">TikTok</h3>
            <p class="text-sm text-gray-500">Video jernih tanpa logo watermark.</p>
        </a>

        <a href="{{ route('instagram.index') }}" class="group block bg-white p-8 rounded-xl shadow-sm hover:shadow-md transition border border-gray-100 hover:border-purple-200">
            <div class="w-16 h-16 bg-purple-100 text-purple-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fab fa-instagram"></i>
            </div>
            <h3 class="font-bold text-lg mb-2">Instagram</h3>
            <p class="text-sm text-gray-500">Simpan Reels, Stories, dan Carousel.</p>
        </a>

        <a href="{{ route('twitter.index') }}" class="group block bg-white p-8 rounded-xl shadow-sm hover:shadow-md transition border border-gray-100 hover:border-gray-300">
            <div class="w-16 h-16 bg-gray-100 text-black rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fab fa-twitter"></i>
            </div>
            <h3 class="font-bold text-lg mb-2">Twitter</h3>
            <p class="text-sm text-gray-500">Download video berita & meme viral.</p>
        </a>
    </div>
</div>
@endsection