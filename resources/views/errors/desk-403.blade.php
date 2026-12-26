{{-- D512: a desk page that this account may not open says so kindly, with a way back (it was a bare "403 Forbidden").
     Shown only under /desk (bootstrap/app.php); every other address keeps the framework's own page. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'bn' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('এই পাতাটি আপনার জন্য খোলা নেই') }} · {{ __('হাতপাখা ডেস্ক') }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #FFFBF4; color: #13212C; font-family: 'Anek Bangla', system-ui, sans-serif; }
        main { max-width: 34rem; padding: 2rem 1.25rem; text-align: center; }
        img { height: 3rem; width: auto; }
        h1 { font-size: 1.7rem; line-height: 1.3; margin: 1.5rem 0 .5rem; }
        p { font-size: 1.1rem; line-height: 1.6; margin: .5rem 0; }
        .row { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; margin-top: 1.5rem; }
        a.btn { display: inline-flex; align-items: center; min-height: 3rem; padding: 0 1.5rem; border-radius: 999px; font-weight: 700; text-decoration: none; border: 2px solid #13212C; color: #13212C; }
        a.btn.main { background: #13212C; color: #fff; }
        a.btn:focus-visible { outline: 2px solid #CB1B32; outline-offset: 2px; }
        small { display: block; margin-top: 1.5rem; opacity: .75; }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('images/logo-wordmark.png') }}" alt="{{ __('হাতপাখা ডেস্ক') }}">
        <h1>{{ __('এই পাতাটি আপনার জন্য খোলা নেই') }}</h1>
        <p>{{ __('পাতাটি আছে, কিন্তু আপনার অ্যাকাউন্টের ভূমিকায় এটি খোলা যায় না। কিছু ভাঙেনি, আপনার কোনো কাজও হারায়নি।') }}</p>
        <p>{{ __('পাতাটি দরকার হলে পত্রিকার মালিককে বলুন; তিনি "ব্যবহারকারী" পাতা থেকে ভূমিকা বদলাতে পারেন।') }}</p>
        <div class="row">
            <a class="btn main" href="{{ url('/desk') }}">{{ __('আজকের কাজে ফিরুন') }}</a>
            <a class="btn" href="{{ url()->previous(url('/desk')) }}">{{ __('আগের পাতায় ফিরুন') }}</a>
        </div>
        <small>403</small>
    </main>
</body>
</html>
