<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error {{ $code ?? '500' }} - ZefoCrew</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background:
                radial-gradient(ellipse 70% 50% at 50% 30%, rgba(0, 68, 255, 0.28) 0%, rgba(16, 17, 19, 0) 70%),
                #101113;
            color: #FFFFFF;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            max-width: 480px;
            width: 100%;
            background: #181A1F;
            border: 1px solid #2E3136;
            border-radius: 24px;
            padding: 36px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.07);
        }
        .badge {
            display: inline-block;
            border-radius: 9999px;
            background: #232529;
            border: 1px solid #2E3136;
            padding: 4px 12px;
            font-family: ui-monospace, monospace;
            font-size: 11px;
            letter-spacing: 0.12em;
            color: #9EB2FF;
            margin-bottom: 16px;
        }
        h1 { font-size: 26px; font-weight: 700; margin-bottom: 10px; letter-spacing: -0.02em; }
        p { font-size: 14px; line-height: 1.65; color: #B4B8C2; margin-bottom: 24px; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; }
        .btn-primary {
            border-radius: 9999px;
            background: #3B5BFF;
            color: #FFFFFF;
            text-decoration: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 500;
        }
        .btn-secondary {
            border-radius: 9999px;
            background: #232529;
            border: 1px solid #2E3136;
            color: #FFFFFF;
            text-decoration: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">ERROR {{ $code ?? '500' }}</span>
        <h1>{{ $title ?? 'Terjadi Gangguan' }}</h1>
        <p>{{ $message ?? 'Sistem sedang mengalami kendala sementara. Silakan coba kembali beberapa saat lagi.' }}</p>
        <div class="actions">
            <a href="/" class="btn-primary">Kembali ke Beranda</a>
            <a href="/console" class="btn-secondary">ZEFOTON Console</a>
        </div>
    </div>
</body>
</html>
