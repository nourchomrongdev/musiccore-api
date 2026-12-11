<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

       <title>{{ $title ? $title . ' | Music ' : 'Msic' }}</title>

 <link rel="icon" type="image/png" href="{{ app(\App\Services\Setting::class)->logoUrl() }}"> 
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')

        @livewireStyles
    </head>
<body class="h-screen bg-gray-100 text-gray-900 flex justify-center items-center">
        {{ $slot }}
        @livewireScripts
        @stack('scripts')
    </body>
</html>
