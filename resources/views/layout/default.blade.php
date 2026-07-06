<?php
$theme  =   ns()->option->get( 'ns_default_theme', 'light' );
?>
<!DOCTYPE html>
<html lang="id" class="{{ $theme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{!! $title ?? __( 'Unamed Page' ) !!}</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    @vite([
        'resources/scss/line-awesome/1.3.0/scss/line-awesome.scss',
        'resources/scss/grid.scss',
        'resources/scss/fonts.scss',
        'resources/scss/animations.scss',
        'resources/scss/typography.scss',
        'resources/scss/app.scss',
        'resources/scss/' . $theme . '.scss'
    ])
    @yield( 'layout.base.header' )
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo.png') }}">
      <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
    @yield( 'layout.default.body' )
</body>
</html>
