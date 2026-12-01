<?php

use App\Models\Adsense;
use App\Models\Country;
use App\Models\Language;
use App\Models\Notification;
use App\Models\PlanOption;
use App\Models\PostOption;
use App\Models\UserOption;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Jenssegers\Date\Date;

/* Include all the other helpers here */
include 'PluginHelper.php';

/**
 * Set env
 *
 * @param $key
 * @param $value
 * @param  false  $quote
 */
function set_env($key, $value, $quote = false)
{
    $path = app()->environmentFilePath();
    $value = ($quote) ? '"'.$value.'"' : $value;

    if (is_bool(env($key))) {
        $old = env($key) ? 'true' : 'false';
    } elseif (env($key) === null) {
        $old = 'null';
    } else {
        $old = ($quote) ? '"'.env($key).'"' : env($key);
    }

    if (file_exists($path)) {
        $str = file_get_contents($path);
        if (str_contains($str, "$key=".$old)) {
            file_put_contents($path, str_replace(
                "$key=".$old, "$key=".$value, $str
            ));
        } else {
            file_put_contents($path, $str."\n$key=".$value);
        }
    }
}

/**
 * Active theme path
 *
 * @param  false  $asset
 * @return string
 * @throws \Psr\Container\ContainerExceptionInterface
 * @throws \Psr\Container\NotFoundExceptionInterface
 */
function active_theme($asset = false)
{
    $template = config('app.theme_name', 'classic');
    $sess = session()->get('template');
    if (trim((string) $sess)) {
        $template = $sess;
    }
    if ($asset) {
        return 'assets/templates/'.$template.'/';
    }
    return 'templates.'.$template.'.';
}

/**
 * Get active theme name
 *
 * @return mixed|object
 * @throws \Psr\Container\ContainerExceptionInterface
 * @throws \Psr\Container\NotFoundExceptionInterface
 */
function active_theme_name()
{
    $template = config('app.theme_name', 'classic');
    $sess = session()->get('template');
    if (trim($sess)) {
        $template = $sess;
    }
    return $template;
}

/**
 * Get page title
 *
 * @param $env
 * @return string
 */
function page_title($env)
{
    if ($env->yieldContent('title')) {
        $title = $env->yieldContent('title').' - '.config('settings.site_title');
    } else {
        $title = config('settings.site_title');
    }
    return $title;
}

/**
 * Get post options
 *
 * @param $postId
 * @param  null  $key
 * @return false|mixed
 */
function post_options($postId, $key = null, $default = null)
{
    if (!empty($key)) {
        return PostOption::getPostOption($postId, $key, $default);
    }
    $options = PostOption::where('post_id', $postId)->pluck('option_value', 'option_name');
    foreach ($options as $key => $value) {
        $value = Str::isJson($value) ? json_decode($value) : $value;
        $options[$key] = $value;
    }
    return array_to_object($options);
}

/**
 * Default modern-menu palette. Must stay in sync with menu-app.css tokens.
 */
function modern_theme_color_defaults(): array
{
    return [
        'light' => [
            'accent' => '#e32652',
            'bg' => '#ffffff',
            'surface' => '#ffffff',
            'text' => '#141414',
            'muted' => '#6b7280',
        ],
        'dark' => [
            'accent' => '#e32652',
            'bg' => '#1c1c1e',
            'surface' => '#18181b',
            'text' => '#fafafa',
            'muted' => '#a1a1aa',
        ],
    ];
}

/**
 * Normalize a stored modern-theme palette.
 * Returns a custom palette, null when empty or identical to the defaults,
 * or false when the payload is present but invalid.
 *
 * @param mixed $value
 * @return array|null|false
 */
function parse_modern_theme_colors($value)
{
    if ($value === null || $value === '' || $value === false) {
        return null;
    }

    if (is_string($value)) {
        $decoded = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return false;
        }
        $value = $decoded;
    }

    if (is_object($value)) {
        $value = json_decode(json_encode($value), true);
    }

    if (!is_array($value)) {
        return false;
    }

    $defaults = modern_theme_color_defaults();
    $roles = ['accent', 'bg', 'surface', 'text', 'muted'];
    $palette = [];
    $custom = false;

    foreach (['light', 'dark'] as $mode) {
        if (!array_key_exists($mode, $value)) {
            return false;
        }

        $source = $value[$mode];
        if (is_object($source)) {
            $source = (array) $source;
        }
        if (!is_array($source)) {
            return false;
        }

        $palette[$mode] = [];
        foreach ($roles as $role) {
            if (!array_key_exists($role, $source) || !is_string($source[$role])) {
                return false;
            }

            $hex = strtolower(trim($source[$role]));
            if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) {
                return false;
            }

            $palette[$mode][$role] = $hex;
            if ($hex !== $defaults[$mode][$role]) {
                $custom = true;
            }
        }
    }

    return $custom ? $palette : null;
}

/**
 * Stored palette for the public menu. Invalid or default values yield null
 * so the current theme CSS is left untouched.
 *
 * @param mixed $value
 * @return array|null
 */
function sanitize_modern_theme_colors($value): ?array
{
    $parsed = parse_modern_theme_colors($value);

    return is_array($parsed) ? $parsed : null;
}

/**
 * Default locale and currency options for Iranian restaurants.
 */
function iranian_restaurant_defaults(): array
{
    return [
        'currency_code' => 'IRT',
        'currency_sign' => 'ت',
        'currency_pos' => '1',
        'default_language' => 'fa',
        'menu_languages' => json_encode(['fa']),
    ];
}

/**
 * Force Iranian currency and language defaults on a restaurant.
 */
function apply_iranian_restaurant_defaults(int $postId): void
{
    foreach (iranian_restaurant_defaults() as $key => $value) {
        PostOption::updatePostOption($postId, $key, $value);
    }
}

/**
 * Get user options
 *
 * @param $userId
 * @param  null  $key
 * @return false|mixed
 */
function user_options($userId, $key = null)
{
    if (!empty($key)) {
        return UserOption::getUserOption($userId, $key);
    }
    $options = UserOption::where('user_id', $userId)->pluck('option_value', 'option_name');
    foreach ($options as $key => $value) {
        $value = Str::isJson($value) ? json_decode($value) : $value;
        $options[$key] = $value;
    }
    return array_to_object($options);
}

/**
 * Get Plan Options
 *
 * @param $id
 * @return mixed
 */
function plan_option($id)
{
    return PlanOption::find($id);
}

/**
 * Get plan interval text
 *
 * @param $interval
 * @return string
 */
function plan_interval_text($interval)
{
    if ($interval == 'MONTHLY') {
        return ___('Monthly');
    } else {
        if ($interval == 'YEARLY') {
            return ___('Yearly');
        } else {
            if ($interval == 'LIFETIME') {
                return ___('Lifetime');
            } else {
                return '-';
            }
        }
    }
}

/**
 * Price decimal format
 *
 * @param $price
 * @return string
 */
function price_format($price)
{
    return number_format((float) $price, 0);
}

/**
 * Price decimal format with currency symbol
 *
 * @param $price
 * @return string
 */
function price_symbol_format($price)
{
    if (config('settings.currency_pos') == 0) {
        return config('settings.currency_sign').price_format($price);
    } else {
        return price_format($price).config('settings.currency_sign');
    }
}

/**
 * Price decimal format with currency code
 *
 * @param $price
 * @return string
 */
function price_code_format($price)
{
    if (config('settings.currency_pos') == 0) {
        return config('settings.currency_code').' '.price_format($price);
    } else {
        return price_format($price).' '.config('settings.currency_code');
    }
}

/**
 * Get current user's country name
 *
 * @param $country_code
 * @return string|null
 */
function get_country_name($country_code)
{
    $country = Country::where('code', $country_code)->first();

    return $country->name ?? null;
}

/**
 * Get countries list array
 *
 * @return \Illuminate\Database\Eloquent\Collection
 */
function countries()
{
    return Country::all();
}

/**
 * Get admin panel path
 *
 * @return mixed|string
 */
function admin_url()
{
    return env('APP_ADMIN') ?? 'admin';
}

/**
 * Check is this admin path or not
 *
 * @return bool
 */
function is_admin_url()
{
    if (str_contains(request()->path(), admin_url().'/')) {
        return true;
    }
    return false;
}

/**
 * Create Admin notifications
 * @param $title
 * @param $type
 * @param  null  $link
 */
function create_notification($title, $type, $link = null)
{
    $notify = new Notification();
    $notify->title = $title;
    $notify->type = $type;
    $notify->link = $link;
    $notify->save();
}

/**
 * Get notification icons
 *
 * @param $type
 * @return string
 */
function notification_icon($type)
{
    return match ($type) {
        'new_user' => '<span class="avatar-initial rounded bg-label-success"><i class="fas fa-user-plus"></i></span>',
        'new_comment' => '<span class="avatar-initial rounded bg-label-warning"><i class="fas fa-comment"></i></span>',
        'new_payment' => '<span class="avatar-initial rounded bg-label-info"><i class="fas fa-receipt"></i></span>',
        default => ''
    };
}

/**
 * Get Lang URL
 * @param $lang
 * @return string
 */
function lang_url($lang)
{
    if (config('settings.include_language_code')) {
        // false = respect hideDefaultLocaleInURL (home stays / not /fa)
        return LaravelLocalization::getLocalizedURL($lang, null, [], false);
    } else {
        return route('localize', $lang);
    }
}

/**
 * Absolute route URL with language prefix (and app subdirectory) when needed.
 * Use for redirects/invoice links from API or other non-localized requests,
 * where route() alone omits /{locale} and relative paths drop the base path.
 *
 * @param  string  $name
 * @param  mixed  $parameters
 * @return string
 */
function localized_route($name, $parameters = [])
{
    $url = route($name, $parameters);

    if (config('settings.include_language_code')) {
        return LaravelLocalization::localizeUrl($url);
    }

    return $url;
}

/**
 * Get language
 * @return mixed
 */
function get_lang()
{
    return App::getLocale();
}

/**
 * Get current language
 *
 * @return mixed
 */
function current_language()
{
    return Language::where('code', get_lang())->first();
}

/**
 * Get active languages
 *
 * @return array
 */
function get_active_languages()
{
    $langs = [];
    foreach (Language::where('active', 1)->get() as $language) {

        $langs[$language->code] = [
            'name' => $language->name,
        ];
    }
    return $langs;
}

/**
 * Translate the given message
 *
 * @param $key
 * @param  array  $replace
 * @return string|array|null
 */
function ___($key, array $replace = [])
{
    $trans_slug = Str::slug($key, '_');

    if (Lang::has('lang.'.$trans_slug)) {
        return trans('lang.'.$trans_slug, $replace, get_lang());
    }

    /* Add Language key to all files if not exist */
    $allLanguages = File::directories(base_path('lang'));
    foreach ($allLanguages as $language) {
        $filePath = $language.'/'.'lang.php';

        if (File::exists($filePath)) {
            $translations = include $filePath;
        } else {
            $translations = [];
        }

        if (!array_key_exists($trans_slug, $translations)) {
            $translations[$trans_slug] = $key;
            File::put($filePath, "<?php\n\nreturn ".var_export($translations, true).";\n");
        }
    }

    foreach ($replace as $placeholder => $value) {
        $key = str_replace(':' . $placeholder, $value, $key);
    }

    return $key;
}

/**
 * Normalize Iranian mobile numbers to 09xxxxxxxxx format.
 */
function to_english_digits(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    return str_replace($arabic, $english, str_replace($persian, $english, $value));
}

function normalize_iranian_mobile(?string $mobile): ?string
{
    if (empty($mobile)) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', to_english_digits($mobile));

    if (str_starts_with($digits, '0098')) {
        $digits = substr($digits, 4);
    } elseif (str_starts_with($digits, '98')) {
        $digits = substr($digits, 2);
    }

    if (str_starts_with($digits, '9') && strlen($digits) === 10) {
        $digits = '0' . $digits;
    }

    if (!str_starts_with($digits, '09') || strlen($digits) !== 11) {
        return null;
    }

    return $digits;
}

/**
 * Check if a phone number is a valid Iranian mobile.
 */
function is_valid_iranian_mobile(?string $mobile): bool
{
    return normalize_iranian_mobile($mobile) !== null;
}

/**
 * Check demo mode is enabled or disabled
 *
 * @return bool
 */
function demo_mode()
{
    if (Auth::user() && Auth::user()->id == 1) {
        return false;
    }
    if (env('DEMO_MODE')) {
        return true;
    }
    return false;
}

/**
 * Get user location data with ip address
 *
 * @param  null  $ip
 * @return array
 */
function user_ip_lookup($ip = null)
{
    $ip = $ip ?: request()->ip();
    if (Cache::has($ip)) {
        $ipInfo = Cache::get($ip);
    } else {
        $ipInfo = (object) json_decode(curl_get_file_contents("http://ip-api.com/json/{$ip}?fields=status,country,countryCode,city,zip,lat,lon,timezone,query"),
            true);
        Cache::forever($ip, $ipInfo);
    }
    $result['ip'] = $ipInfo->query ?? $ip;
    $result['location']['country'] = $ipInfo->country ?? "Other";
    $result['location']['country_code'] = $ipInfo->countryCode ?? "Other";
    $result['location']['timezone'] = $ipInfo->timezone ?? "Other";
    $result['location']['city'] = $ipInfo->city ?? "Other";
    $result['location']['postal_code'] = $ipInfo->zip ?? "Unknown";
    $result['location']['latitude'] = $ipInfo->lat ?? "Unknown";
    $result['location']['longitude'] = $ipInfo->lon ?? "Unknown";
    return $result;
}


/**
 * Get user location, operating system, web browser details
 *
 * @return mixed
 */
function user_ip_info()
{
    $lookupData = user_ip_lookup();
    $lookupData['system']['os'] = user_os_info();
    $lookupData['system']['browser'] = user_browser_info();
    return array_to_object($lookupData);
}

/**
 * Get user operating system
 *
 * @return string
 */
function user_os_info()
{
    $operating_systems = [
        '/macintosh|mac os x/i' => 'Mac OS X',
        '/mac_powerpc/i' => 'Mac OS 9',
        '/linux/i' => 'Linux',
        '/ubuntu/i' => 'Ubuntu',
        '/iphone/i' => 'iPhone',
        '/ipod/i' => 'iPod',
        '/ipad/i' => 'iPad',
        '/android/i' => 'Android',
        '/blackberry/i' => 'BlackBerry',
        '/webos/i' => 'Mobile',
        '/windows nt 10/i' => 'Windows 10',
        '/windows nt 6.3/i' => 'Windows 8.1',
        '/windows nt 6.2/i' => 'Windows 8',
        '/windows nt 6.1/i' => 'Windows 7',
        '/windows nt 6.0/i' => 'Windows Vista',
        '/windows nt 5.2/i' => 'Windows Server 2003/XP x64',
        '/windows nt 5.1/i' => 'Windows XP',
        '/windows xp/i' => 'Windows XP',
    ];

    $os = "Other";
    foreach ($operating_systems as $key => $value) {
        if (preg_match($key, $_SERVER['HTTP_USER_AGENT'])) {
            $os = $value;
        }
    }
    return $os;
}

/**
 * Get user web browser details
 *
 * @return string
 */
function user_browser_info()
{
    $browsers = [
        '/msie/i' => 'Internet Explorer',
        '/firefox/i' => 'Firefox',
        '/safari/i' => 'Safari',
        '/chrome/i' => 'Chrome',
        '/edge/i' => 'Edge',
        '/opera/i' => 'Opera',
        '/mobile/i' => 'Handheld Browser',
    ];

    $browser = "Other";
    foreach ($browsers as $key => $value) {
        if (preg_match($key, $_SERVER['HTTP_USER_AGENT'])) {
            $browser = $value;
        }
    }
    return $browser;
}


/**
 * @param $URL
 * @return bool|string
 */
function curl_get_file_contents($URL)
{
    $c = curl_init();
    curl_setopt($c, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($c, CURLOPT_URL, $URL);
    $contents = curl_exec($c);
    curl_close($c);
    if ($contents) {
        return $contents;
    } else {
        return false;
    }
}

/**
 * Resolve a public storage path (e.g. storage/logo/) to an absolute path.
 *
 * @param  string  $path
 * @return string
 */
function resolve_storage_path($path)
{
    if (str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[/\\\\]#', $path)) {
        return $path;
    }

    return public_path($path);
}

/**
 * Absolute path for a file under storage/logo/, or null if missing.
 */
function storage_logo_path(?string $filename): ?string
{
    $filename = trim((string) $filename);
    if ($filename === '' || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
        return null;
    }

    $path = public_path('storage/logo/'.$filename);

    return is_file($path) ? $path : null;
}

/**
 * Public URL for a storage/logo file when it exists; otherwise $fallbackUrl.
 */
function storage_logo_url(?string $filename, ?string $fallbackUrl = null): ?string
{
    if (storage_logo_path($filename) === null) {
        return $fallbackUrl;
    }

    return asset('storage/logo/'.$filename);
}

/**
 * Stable square Garçon brand favicon (multiples of 48px for Google Search).
 */
function garcon_brand_favicon_url(int $size = 96): string
{
    $allowed = [48, 96, 192, 512];
    if (!in_array($size, $allowed, true)) {
        $size = 96;
    }

    return asset('landing/garcon/assets/imgs/template/logo/favicon-'.$size.'.png');
}

/**
 * Image Uploading
 * @param $file
 * @param $path
 * @param  null  $size
 * @param  null  $filename
 * @param  null  $oldfilename
 * @param  bool  $fit  When true with WxH size, center-crop to fill (keeps 1:1 for favicons)
 * @return string
 */
function image_upload($file, $path, $size = null, $filename = null, $oldfilename = null, $fit = false)
{
    ini_set('memory_limit', '256M');
    $directory = rtrim(resolve_storage_path($path), '/\\').'/';

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new \RuntimeException('Unable to create upload directory: '.$directory);
    }

    $filename = empty($filename) ? uniqid().time().'.'.$file->getClientOriginalExtension() : $filename.'.'.$file->getClientOriginalExtension();

    if ($oldfilename) {
        remove_file($path.$oldfilename);
    }

    $image = Image::make($file);
    try {
        $image->orientate();
    } catch (\Throwable $e) {
        // EXIF not available; keep original orientation.
    }

    // "max:1600" => fit longest side into 1600px, keep aspect ratio, never upscale.
    if ($size && str_starts_with(strtolower($size), 'max:')) {
        $max = (int) substr($size, 4);
        if ($max > 0) {
            $image->resize($max, $max, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }
        $size = null;
    }

    if ($size) {
        $size = explode('x', strtolower($size));
        if (isset($size[1])) {
            if ($fit) {
                $image->fit((int) $size[0], (int) $size[1]);
            } else {
                $image->resize($size[0], $size[1]);
            }
        } else {
            $image->resize($size[0], null, function ($constraint) {
                $constraint->aspectRatio();
            });
        }

    }
    $image->save($directory.$filename, 85);

    return $filename;
}

/**
 * Remove file
 * @param $path
 * @return bool
 */
function remove_file($path)
{
    $path = resolve_storage_path($path);

    return file_exists($path) && is_file($path) && @unlink($path);
}

/**
 * Date format
 * @param $date
 * @param $format
 * @return string
 */
function date_formating($date, $format = 'd, M Y')
{
    try {
        Date::setLocale(get_lang());

        // Checks if the value is a Unix timestamp (digits only and length 10 characters or more)
        if (ctype_digit($date) && strlen($date) >= 10) {
            $parsedDate = Date::createFromTimestamp($date);
        } else {
            $parsedDate = Date::parse($date);
        }

        return $parsedDate->format($format);
    } catch (\Exception $e) {
        return $date;
    }
}

/**
 * @param $text
 * @param $chars_limit
 * @return string
 */
function text_shorting($text, $chars_limit)
{
    return Str::limit($text, $chars_limit);
}

/**
 * Convert a number into a readable one
 *
 * @param $number
 * @return string
 */
function format_number_count($number)
{
    $suffix = ["", "K", "M", "B"];
    $precision = 1;
    for ($i = 0; $i < count($suffix); $i++) {
        $divide = $number / pow(1000, $i);
        if ($divide < 1000) {
            return round($divide, $precision).$suffix[$i];
        }
    }

    return $number;
}

/**
 * @param $array
 * @return mixed
 */
function array_to_object($array)
{
    return json_decode(json_encode($array));
}

/**
 * @return null
 */
function google_captcha()
{
    $script = null;
    if (config('settings.recaptcha_mode')) {
        $script = NoCaptcha::renderJs(get_lang());
    }
    return $script;
}

/**
 * @return string|null
 */
function display_captcha()
{
    $script = null;
    if (config('settings.recaptcha_mode')) {
        $script = '<div class="margin-bottom-15">'.app('captcha')->display().'</div>';
    }
    return $script;
}

/**
 * Validate captcha requests
 *
 * @return array|string[]
 */
function validate_recaptcha()
{
    if (config('settings.recaptcha_mode')) {
        return ['g-recaptcha-response' => 'required|captcha'];
    }
    return [];
}

/**
 * @param $slug
 * @return null
 */
function ads($slug)
{
    $ad = Adsense::where([['slug', $slug], ['status', 1]])->first();
    if (auth()->check()) {
        if (@auth()->user()->plan()->settings->advertisements) {
            return $ad;
        } else {
            return null;
        }
    } else {
        return $ad;
    }
}

/**
 * Head code for ads
 */
function head_code()
{
    if ($ad = ads('head_code')) {
        return $ad->code;
    }
    return null;
}

/**
 * Home page top ad
 *
 * @return string|void
 */
function ads_on_top()
{
    if ($ad = ads('top')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * Home page bottom ad
 *
 * @return string|void
 */
function ads_on_bottom()
{
    if ($ad = ads('bottom')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * Dashboard page top ad
 *
 * @return string|void
 */
function ads_on_dashboard_top()
{
    if ($ad = ads('dashboard_top')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * Dashboard page bottom ad
 *
 * @return string|void
 */
function ads_on_dashboard_bottom()
{
    if ($ad = ads('dashboard_bottom')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * @return string|void
 */
function ads_on_home_1()
{
    if ($ad = ads('home_page_1')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * @return string|void
 */
function ads_on_home_2()
{
    if ($ad = ads('home_page_2')) {
        return '<center>
           <div class="google-ads-728x90 margin-top-30 margin-bottom-30 my-4">'.$ad->code.'</div>
        </center>';
    }
    return null;
}

/**
 * XOR encrypt/decrypt.
 *
 * @param  string  $str
 * @param  string  $password
 * @return string
 */
function quick_xor($str, $password = '')
{
    $len = strlen($str);
    $gamma = '';
    $n = $len > 100 ? 8 : 2;
    while (strlen($gamma) < $len) {
        $gamma .= substr(pack('H*', sha1($password.$gamma)), 0, $n);
    }

    return $str ^ $gamma;
}

/**
 * XOR encrypt with Base64 encode.
 *
 * @param  string  $str
 * @param  string  $password
 * @return string
 */
function quick_xor_encrypt($str, $password = '')
{
    return base64_encode(quick_xor($str, $password));
}

/**
 * XOR decrypt with Base64 decode.
 *
 * @param  string  $str
 * @param  string  $password
 * @return string
 */
function quick_xor_decrypt($str, $password = '')
{
    return quick_xor(base64_decode($str), $password);
}

/**
 * Print switch button for admin
 *
 * @param $title
 * @param $id
 * @param  false  $checked
 * @param  string  $hint
 * @return string
 */
function quick_switch($title, $id, $checked = false, $hint = '')
{
    $check = ($checked) ? 'checked' : '';

    if (!empty($hint)) {
        $hint = '<small class="form-text">'.$hint.'</small>';
    }

    echo '<div class="form-group">
        <label class="form-label" for="'.$id.'">'.$title.'</label>
        <div class="form-toggle-option">
            <div>
                <label for="'.$id.'">'.___("Enable").'</label>
            </div>
            <div>
                <input type="hidden" name="'.$id.'" value="0">
                <label class="switch switch-sm">
                    <input name="'.$id.'" type="checkbox" id="'.$id.'" value="1" '.$check.'>
                    <span class="switch-state"></span>
                </label>
            </div>
        </div>
        '.$hint.'
    </div>';
    return '';
}

/**
 * Custom Toastr Alert
 *
 * @param $message
 * @param  string  $type
 */
function quick_alert($message, $type = 'success')
{
    session()->flash('quick_alert_message', $message);
    session()->flash('quick_alert_type', $type);
}

/**
 * Success Toastr Alert
 *
 * @param $message
 */
function quick_alert_success($message)
{
    quick_alert($message, 'success');
}

/**
 * Error Toastr Alert
 *
 * @param $message
 */
function quick_alert_error($message)
{
    quick_alert($message, 'error');
}

/**
 * Info Toastr Alert
 *
 * @param $message
 */
function quick_alert_info($message)
{
    quick_alert($message, 'info');
}
