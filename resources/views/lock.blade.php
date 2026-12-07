<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/lock.css') }}">
</head>
<body>
    <div class="speech" aria-hidden="true">
        <div class="speech-mic" id="lock-mic">
            <svg viewBox="0 0 24 24" width="44" height="44" fill="currentColor">
                <path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3Zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V21h2v-3.08A7 7 0 0 0 19 11h-2Z"/>
            </svg>
        </div>
        <div class="speech-wave">
            @for ($i = 0; $i < 9; $i++)
                <span style="animation-delay: -{{ ($i * 4 % 9) / 10 }}s"></span>
            @endfor
        </div>
    </div>

    <form class="lock-form" id="lock-form">
        <input type="password" id="lock-input" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="go" tabindex="-1">
    </form>

    <script src="{{ asset('js/lock.js') }}"></script>
</body>
</html>
