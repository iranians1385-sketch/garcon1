<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="{{ current_language()->direction ?? 'ltr' }}">
<head>
    @include($activeTheme.'layouts.includes.head')
    @include($activeTheme.'layouts.includes.styles')
    {!! head_code() !!}
</head>
<body class="{{ current_language()->direction }}" data-bs-spy="scroll" data-bs-target=".nav-menu">

@include($activeTheme.'layouts.includes.header')

@yield('content')

@include($activeTheme.'layouts.includes.addons')
@include($activeTheme.'layouts.includes.scripts')
</body>

</html>
