<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>API Service — Endpoint Active</title>
  <style>
    :root {
      --bg: #0f172a;
      --card: #1e293b;
      --border: #334155;
      --text: #f8fafc;
      --muted: #94a3b8;
      --accent: #10b981;
      --code-bg: #020617;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }

    .card {
      background-color: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      max-width: 480px;
      width: 100%;
      padding: 2rem;
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
    }

    .status-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background-color: rgba(16, 185, 129, 0.12);
      color: var(--accent);
      border: 1px solid rgba(16, 185, 129, 0.3);
      padding: 0.35rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
      margin-bottom: 1.25rem;
    }

    .dot {
      width: 8px;
      height: 8px;
      background-color: var(--accent);
      border-radius: 50%;
      box-shadow: 0 0 8px var(--accent);
    }

    h1 {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      letter-spacing: -0.02em;
    }

    p {
      color: var(--muted);
      font-size: 0.925rem;
      line-height: 1.6;
      margin-bottom: 1.5rem;
    }

    .info-box {
      background-color: var(--code-bg);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 1rem;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 0.825rem;
      color: #cbd5e1;
      margin-bottom: 1.5rem;
    }

    .info-row {
      display: flex;
      justify-content: space-between;
      padding: 0.3rem 0;
      border-bottom: 1px solid #1e293b;
    }

    .info-row:last-child {
      border-bottom: none;
    }

    .label {
      color: var(--muted);
    }

    .links {
      display: flex;
      gap: 1rem;
      font-size: 0.875rem;
    }

    a {
      color: #38bdf8;
      text-decoration: none;
      font-weight: 500;
    }

    a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

  <main class="card">
    <div class="status-badge">
      <span class="dot"></span>
      <span>API SERVICE ONLINE</span>
    </div>

    <h1>REST API Gateway</h1>
    <p>
      URL ini adalah endpoint khusus layanan API dan tidak menyediakan antarmuka web publik. Gunakan HTTP client (cURL, Postman, atau SDK) untuk mengakses resource.
    </p>

    <div class="info-box">
      <div class="info-row">
        <span class="label">Service</span>
        <span>Core API v1.0</span>
      </div>
      <div class="info-row">
        <span class="label">Format</span>
        <span>application/json</span>
      </div>
      <div class="info-row">
        <span class="label">Auth</span>
        <span>Bearer Token</span>
      </div>
    </div>

    <div class="links">
      <a href="/docs">Dokumentasi API &rarr;</a>
      <a href="/health">Cek Status (/health)</a>
    </div>
  </main>

</body>
</html>
