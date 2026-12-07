<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Regardez vos vidéos préférées avec vos amis, où que vous soyez.">
    
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta name="theme-color" content="#111116">

    <title>@yield('title', 'VirtualShow')</title>

    @vite(['resources/js/app.js', 'resources/css/app.css'])

</head>
