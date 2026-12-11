<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'PPDB - Yayasan Islamiyah Palembang' }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#f2faf4',
                            100: '#e1f4e6',
                            200: '#c3e8cd',
                            300: '#95d5a8',
                            400: '#5fba7d',
                            500: '#3a9d5d',
                            600: '#2a7e49',
                            700: '#23653c',
                            800: '#1f5132',
                            900: '#1a432b',
                            950: '#0f291a',
                        }
                    }
                }
            }
        }
    </script>

    @stack('styles')
    @livewireStyles
</head>

<body class="min-h-screen flex flex-col bg-brand-50/40 font-sans text-slate-700 antialiased selection:bg-brand-500 selection:text-white">

    @include('user.layouts.header')

    <main class="flex-1 w-full">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            {{ $slot ?? '' }}
            @yield('content')
        </div>
    </main>

    @include('user.layouts.footer')

    @stack('scripts')
    @livewireScripts
</body>

</html>