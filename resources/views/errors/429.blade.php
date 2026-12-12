@php
    $retryAfterSeconds = max(1, (int) ($retryAfter ?? 60));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Too many attempts') }} | {{ config('app.name', 'LivWork') }}</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: ui-sans-serif, system-ui, sans-serif; background: #f6faf8; color: #14251e; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
            main { max-width: 28rem; width: 100%; background: #fff; border: 1px solid #dde8e2; border-radius: 1rem; padding: 2rem; box-shadow: 0 12px 32px -16px rgb(6 78 59 / 0.16); text-align: center; }
            .code { font-size: .875rem; font-weight: 700; color: #047857; letter-spacing: .08em; }
            h1 { font-size: 1.5rem; margin-top: .75rem; }
            p { margin-top: .75rem; line-height: 1.6; color: #5f736a; font-size: .95rem; }
            .wait { margin-top: 1.25rem; padding: .875rem; border-radius: .75rem; background: #ecfdf5; color: #065f46; font-weight: 600; }
            a.button { display: inline-block; margin-top: 1.5rem; margin-right: .5rem; padding: .625rem 1.25rem; border-radius: .75rem; background: #059669; color: #fff; text-decoration: none; font-weight: 600; font-size: .9rem; }
            a.link { display: inline-block; margin-top: 1.5rem; color: #047857; font-weight: 600; font-size: .9rem; text-decoration: none; }
            a:hover { text-decoration: underline; }
        </style>
    </head>
    <body>
        <main>
            <p class="code">429</p>
            <h1>{{ __('Too many attempts') }}</h1>
            <p>{{ __('LivWork is a little busy right now, so we need to pause this for a moment. Please wait before trying again — repeatedly refreshing makes it slower for everyone. This page will retry once automatically.') }}</p>
            <p class="wait">{{ __('Please wait :seconds seconds…', ['seconds' => $retryAfterSeconds]) }}</p>
            <a class="button" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">{{ __('Try again') }}</a>
            <a class="link" href="{{ url('/') }}">{{ __('Go to home') }}</a>
        </main>
        <script>
            setTimeout(function () { window.location.reload(); }, {{ $retryAfterSeconds * 1000 }});
        </script>
    </body>
</html>
