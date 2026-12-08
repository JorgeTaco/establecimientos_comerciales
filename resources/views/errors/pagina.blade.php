<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · Establecimientos comerciales</title>
    <style>
        :root { --fondo:#fbf7ef; --superficie:#fff; --tinta:#12271f; --suave:#5c6b62; --borde:#e7e0cf; --verde:#1f6f4a; --verde-osc:#145034; --mantequilla:#e9a93a; }
        @media (prefers-color-scheme: dark) {
            :root { --fondo:#0f1a16; --superficie:#17241f; --tinta:#eaf2ec; --suave:#a2b3a9; --borde:#2a3b32; --verde:#4ecb8f; --verde-osc:#2f9c6b; --mantequilla:#f0bd5f; }
        }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; padding:1.25rem; background:var(--fondo); color:var(--tinta);
               font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; line-height:1.5; }
        .caja { width:100%; max-width:30rem; text-align:center; background:var(--superficie); border:1px solid var(--borde); border-radius:20px;
                padding:2.5rem 1.75rem; box-shadow:0 1px 2px rgba(18,39,31,.05), 0 24px 60px -30px rgba(18,39,31,.45); }
        .gota { width:3.25rem; height:3.25rem; margin:0 auto 1.25rem; display:grid; place-items:center; border-radius:14px; color:#fff;
                background:linear-gradient(150deg,var(--verde),var(--verde-osc)); }
        .codigo { margin:0 0 .25rem; font:700 .85rem/1 system-ui,sans-serif; letter-spacing:.14em; text-transform:uppercase; color:var(--mantequilla); }
        h1 { margin:0 0 .6rem; font:700 1.6rem/1.2 Georgia,"Merriweather",serif; letter-spacing:-.01em; }
        p { margin:0 0 1.5rem; color:var(--suave); }
        .acciones { display:flex; gap:.6rem; justify-content:center; flex-wrap:wrap; }
        a.boton { display:inline-flex; padding:.7rem 1.3rem; border-radius:10px; font-weight:600; text-decoration:none; color:#fff; background:var(--verde); border:1px solid transparent; }
        a.boton:hover { background:var(--verde-osc); }
        a.boton.sec { color:var(--tinta); background:transparent; border-color:var(--borde); }
    </style>
</head>
<body>
    <main class="caja" role="main">
        <div class="gota" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5s6.5 6.9 6.5 11.7A6.5 6.5 0 0 1 12 20.7a6.5 6.5 0 0 1-6.5-6.5C5.5 9.4 12 2.5 12 2.5z"/></svg>
        </div>
        <p class="codigo">Error {{ $codigo }}</p>
        <h1>{{ $titulo }}</h1>
        <p>{{ $mensaje }}</p>
        <div class="acciones">
            <a class="boton" href="/establecimientos">Ir al directorio</a>
            <a class="boton sec" href="javascript:history.back()">Volver</a>
        </div>
    </main>
</body>
</html>