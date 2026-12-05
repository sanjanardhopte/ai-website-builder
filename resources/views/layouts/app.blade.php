<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'AI Builds My Website')</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f6f7f9; color: #222; margin: 0; }
        main { max-width: 640px; margin: 40px auto; background: #fff; padding: 28px; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        h1 { margin-top: 0; }
        label { display: block; margin: 18px 0 6px; font-weight: bold; }
        input[type=text], input[type=url], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; box-sizing: border-box; }
        textarea { min-height: 90px; }
        button { margin-top: 22px; padding: 12px 24px; background: #2563eb; color: #fff; border: 0; border-radius: 6px; font-weight: bold; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .muted { color: #666; font-size: 14px; }
        .error { color: #b91c1c; font-size: 13px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; table-layout: fixed; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #eee; font-size: 14px; overflow-wrap: anywhere; vertical-align: top; }
        .preview { max-height: 220px; overflow: auto; white-space: pre-wrap; margin-top: 6px; }
                fieldset { border: 1px solid #ddd; border-radius: 8px; margin: 18px 0; padding: 12px 16px; }
        legend { font-weight: bold; padding: 0 6px; }
        .choice { font-weight: normal; margin: 8px 0; }
        .choice input[type=text] { width: 65%; margin-left: 6px; }
        .btn { display: inline-block; margin-top: 22px; padding: 12px 24px; background: #2563eb; color: #fff; border-radius: 6px; font-weight: bold; text-decoration: none; }
                main.wide { max-width: 860px; }
        .sec { border: 1px solid #ddd; border-radius: 8px; padding: 14px 18px; margin: 18px 0; }
        .sec h3 { margin: 0 0 6px; }
        .row { display: flex; gap: 8px; margin: 6px 0; }
        .row input[type=text] { flex: 1; min-width: 0; }
        .row input.price { flex: 0 0 90px; }
        button.small { margin-top: 10px; padding: 8px 16px; font-size: 13px; }
        button.grey { background: #6b7280; }
        .ok { background: #ecfdf5; color: #065f46; padding: 10px 14px; border-radius: 6px; margin: 10px 0; }
        .warn { background: #fffbeb; color: #92400e; padding: 10px 14px; border-radius: 6px; margin: 10px 0; }
        .bad { background: #fef2f2; color: #b91c1c; padding: 10px 14px; border-radius: 6px; margin: 10px 0; }
                main.editor { max-width: 1400px; display: grid; grid-template-columns: minmax(0, 560px) minmax(0, 1fr); gap: 28px; align-items: start; }
        .editor-left { min-width: 0; }
        .editor-right { position: sticky; top: 16px; }
        .editor-right iframe { width: 100%; height: calc(100vh - 90px); border: 1px solid #ddd; border-radius: 8px; background: #fff; }
        @media (max-width: 1000px) {
            main.editor { grid-template-columns: 1fr; }
            .editor-right { position: static; }
            .editor-right iframe { height: 520px; }
        }
        button:disabled { opacity: .6; cursor: wait; }
        .dirty { display: none; color: #b45309; font-size: 13px; margin-left: 10px; }
    </style>
</head>
<body>
    <main class="@yield('main_class')">
        @yield('content')
    </main>
</body>
</html>