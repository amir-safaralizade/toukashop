@php
    $pages = [
        401 => ['برای ادامه وارد حساب شوید', 'پس از ورود به حساب توکاشاپ می‌توانید این بخش را ببینید.'],
        402 => ['پرداخت لازم است', 'برای ادامه، وضعیت پرداخت را در حساب کاربری‌تان بررسی کنید.'],
        403 => ['به این بخش دسترسی ندارید', 'اگر با حساب دیگری خرید کرده‌اید، با همان حساب وارد شوید.'],
        404 => ['این صفحه پیدا نشد', 'شاید نشانی تغییر کرده باشد. می‌توانید محصول موردنظرتان را در فروشگاه پیدا کنید.'],
        405 => ['این درخواست پذیرفته نشد', 'از طریق صفحه اصلی فروشگاه دوباره وارد بخش موردنظر شوید.'],
        410 => ['این صفحه دیگر در دسترس نیست', 'برای دیدن کالاهای موجود به فهرست محصولات سر بزنید.'],
        419 => ['مهلت این فرم تمام شده', 'صفحه‌ای را که فرم را در آن باز کردید تازه کنید و دوباره ادامه دهید.'],
        429 => ['کمی صبر کنید', 'چند درخواست پشت سر هم دریافت کردیم. کمی بعد دوباره تلاش کنید.'],
        500 => ['در نمایش صفحه مشکلی پیش آمد', 'لطفاً کمی بعد به فروشگاه سر بزنید. اگر در حال پرداخت بودید، ابتدا وضعیت سفارش را بررسی کنید.'],
        503 => ['فروشگاه موقتاً در دسترس نیست', 'لطفاً چند دقیقه دیگر دوباره به توکاشاپ سر بزنید.'],
    ];
    [$title, $message] = $pages[$code] ?? ($code >= 500 ? $pages[500] : ['درخواست انجام نشد', 'از صفحه اصلی فروشگاه دوباره ادامه دهید.']);
    [$route, $action] = match ($code) {
        401, 403 => ['auth.login-view', 'ورود به حساب کاربری'],
        404, 410 => ['products.index', 'دیدن محصولات'],
        402, 500 => ['account.index', 'بررسی سفارش‌ها'],
        default => ['page.home', 'بازگشت به فروشگاه'],
    };
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | توکاشاپ</title>
    <link rel="icon" href="{{ asset('favicons/favicon.ico') }}">
    <style>
        @font-face { font-family:Morabba; src:url("{{ asset('site/font/woff/Morabba-Regular.woff') }}") format('woff'); font-display:swap }
        * { box-sizing:border-box }
        body { margin:0; color:#1b242e; background:#f7fff7; font:1rem/1.85 Morabba,Tahoma,sans-serif }
        .shell { max-width:67rem; padding:0 clamp(1.2rem,5vw,4rem); margin:auto }
        header { padding:1.4rem 0; border-bottom:1px solid #d5e5dd }
        .brand { display:inline-flex; align-items:center; gap:.7rem; color:inherit; font-size:1.35rem; text-decoration:none }
        .brand img { width:3rem; height:3rem; object-fit:contain; border-radius:50% }
        main { display:grid; grid-template-columns:1fr auto; align-items:center; gap:3rem; padding:clamp(3rem,13vh,8rem) 0 }
        h1 { margin:0; font-size:clamp(1.8rem,4vw,3rem); line-height:1.45 }
        p { max-width:35rem; color:#45545b; margin:1rem 0 1.65rem }
        nav { display:flex; flex-wrap:wrap; gap:.8rem }
        nav a { padding:.55rem 1.15rem; border-radius:.8rem; color:#1b242e; text-decoration:none; border:1px solid #b2c9c1 }
        nav a:first-child { background:#4ecdc4; border-color:#4ecdc4 }
        a:hover { text-decoration:underline } a:focus-visible { outline:3px solid #1b242e; outline-offset:4px }
        .code { direction:ltr; font:bold clamp(4rem,11vw,9rem)/1 Tahoma,sans-serif; letter-spacing:-.07em; color:#24464b; border-bottom:.38rem solid #ff6b6b; padding:0 .12em .12em }
        @media(max-width:640px) { main { grid-template-columns:1fr; gap:1.5rem } .code { grid-row:1; justify-self:start } }
    </style>
</head>
<body><div class="shell">
    <header><a class="brand" href="{{ route('page.home') }}"><img src="{{ asset('images/touka-logo.jpg') }}" alt="">توکاشاپ</a></header>
    <main>
        <section><h1>{{ $title }}</h1><p>{{ $message }}</p>
            <nav aria-label="ادامه در فروشگاه">
                <a href="{{ route($route) }}">{{ $action }}</a>
                @if($route !== 'page.home')<a href="{{ route('page.home') }}">صفحه اصلی</a>@endif
            </nav>
        </section>
        <span class="code" aria-label="کد خطا {{ $code }}">{{ $code }}</span>
    </main>
</div></body></html>
