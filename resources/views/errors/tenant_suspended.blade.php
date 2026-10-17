<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layanan Ditangguhkan - {{ $tenant->name ?? 'Smart Laundry' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,600,800,900&display=swap" rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; color: #fff; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .card { max-width: 440px; width: 100%; background: #1e293b; border: 1px solid #334155; border-radius: 24px; padding: 2.5rem 2rem; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .icon-box { width: 64px; height: 64px; margin: 0 auto 1.25rem; background: rgba(245, 158, 11, 0.15); color: #f59e0b; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 900; }
        h1 { font-size: 1.5rem; font-weight: 900; margin: 0 0 0.5rem; letter-spacing: -0.025em; }
        p { font-size: 0.875rem; color: #94a3b8; line-height: 1.6; margin: 0; }
        .badge { display: inline-block; margin-top: 1.5rem; padding: 0.5rem 1rem; border-radius: 9999px; background: rgba(239, 68, 68, 0.15); color: #ef4444; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-box">!</div>
        <h1>{{ $tenant->name ?? 'Brand Laundry' }}</h1>
        <p>Layanan operasional untuk brand laundry ini sedang ditangguhkan sementara waktu. Silakan hubungi pengelola SaaS Smart Laundry untuk perpanjangan masa aktif langganan.</p>
        <span class="badge">Status: Ditangguhkan (Suspended)</span>
    </div>
</body>
</html>