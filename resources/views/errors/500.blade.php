{{-- Stands alone on purpose: it must still show when the database or the layout is what failed --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Something went wrong') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #1e293b; font-family: system-ui, sans-serif; line-height: 1.5; }
        main { max-width: 440px; margin: 16px; padding: 32px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; text-align: center; }
        h1 { margin: 0 0 12px; font-size: 22px; }
        p { margin: 0 0 24px; }
        a { display: inline-block; padding: 10px 20px; border-radius: 8px; background: #047857; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <h1>{{ __('Something went wrong') }}</h1>
        <p>{{ \App\Support\FriendlyError::text() }}</p>
        <a href="{{ url('/') }}" target="_top">{{ __('Go to the home page') }}</a>
    </main>
</body>
</html>
