<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — WEMU</title>

    <!-- Open Graph / Social Share Preview -->
    <meta property="og:type" content="music.song">
    <meta property="og:title" content="{{ $title }} — {{ $subtitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:url" content="{{ $shareUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }} — {{ $subtitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: radial-gradient(circle at top, #1f1638 0%, #0d0b14 60%, #07060b 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(18px);
            border-radius: 24px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
        }
        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #c4b5fd;
            background: rgba(139, 92, 246, 0.18);
            border: 1px solid rgba(139, 92, 246, 0.35);
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 20px;
        }
        .cover {
            width: 220px;
            height: 220px;
            object-fit: cover;
            border-radius: 18px;
            margin: 0 auto 22px;
            display: block;
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.5);
        }
        h1 {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 6px;
        }
        .subtitle {
            font-size: 15px;
            color: #b8b5c8;
            margin-bottom: 24px;
        }
        .btn-primary {
            display: block;
            width: 100%;
            padding: 14px 20px;
            border-radius: 999px;
            background: linear-gradient(135deg, #8b5cf6 0%, #ec4899 100%);
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn-primary:hover {
            opacity: 0.94;
            transform: translateY(-1px);
        }
        .hint {
            margin-top: 16px;
            font-size: 12px;
            color: #8b879e;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">WEMU {{ ucfirst($type) }}</span>
        <img src="{{ $image }}" alt="{{ $title }}" class="cover">
        <h1>{{ $title }}</h1>
        <p class="subtitle">{{ $subtitle }}</p>
        <a href="{{ $appDeepLink }}" class="btn-primary" id="open-app-btn">Open in WEMU App</a>
        <p class="hint">
            Have the WEMU app installed? Tap above to open this {{ $type }} directly in the app.
        </p>
    </div>

    <script>
        (function () {
            var isMobile = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
            if (isMobile) {
                setTimeout(function () {
                    window.location.href = @json($appDeepLink);
                }, 300);
            }
        })();
    </script>
</body>
</html>
