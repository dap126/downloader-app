<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Super Downloader</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800 font-sans min-h-screen flex flex-col">

    <nav class="bg-white shadow-sm border-b">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <a href="{{ route('home') }}" class="font-bold text-xl tracking-tight text-blue-600">
                <i class="fas fa-bolt mr-2"></i>MyDownloader
            </a>
            <div class="space-x-4 text-sm font-medium">
                <a href="{{ route('tiktok.index') }}" class="hover:text-pink-500 {{ Request::is('tiktok') ? 'text-pink-600' : '' }}">TikTok</a>
                <a href="{{ route('instagram.index') }}" class="hover:text-purple-500 {{ Request::is('instagram') ? 'text-purple-600' : '' }}">IG</a>
                <a href="{{ route('twitter.index') }}" class="hover:text-black {{ Request::is('x') ? 'text-black' : '' }}">Twitter</a>
            </div>
        </div>
    </nav>

    <main class="flex-grow container mx-auto px-4 py-8">
        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p>{{ session('error') }}</p>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t mt-8 py-6 text-center text-sm text-gray-500">
        &copy; {{ date('Y') }} MyDownloader. Built with Laravel.
    </footer>

</body>
</html>