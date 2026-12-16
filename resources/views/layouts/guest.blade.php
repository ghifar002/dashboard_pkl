<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="bg-surface text-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
    <main class="min-h-screen flex items-center justify-center p-gutter-lg">
        <div class="w-full max-w-md flex flex-col gap-gutter-lg">
            @yield('content')
        </div>
    </main>
</body>
</html>
