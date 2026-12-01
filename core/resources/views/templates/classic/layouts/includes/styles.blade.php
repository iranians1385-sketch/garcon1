<style>
    :root {
    @php
            $themecolor = $settings->theme_color;
            list($r, $g, $b) = sscanf($themecolor, "#%02x%02x%02x");

            $i = 0.01;
            while($i <= 1){
                echo "--theme-color-".str_replace('.','_',$i).": rgba($r,$g,$b,$i);";
                $i += 0.01;
            }
            echo "--theme-color-1: rgba($r,$g,$b,1);";
            @endphp
    }
</style>



@stack('styles_vendor')


<link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

<link rel="stylesheet" href="{{ asset('assets/global/css/style-index.css') }}">


@if(current_language()->direction == 'rtl')
{{--    <link rel="stylesheet" href="{{ asset('assets/global/css/rtl.css') }}">--}}

@endif
<script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
@if (!empty(@$settings->external_code))
    {!! trim($settings->external_code) !!}
@endif
