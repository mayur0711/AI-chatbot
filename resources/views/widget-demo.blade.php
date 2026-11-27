<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Widget Integration Preview — The Vision Tech</title>
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, sans-serif;
            background: #f5f7f8;
            color: #16232a;
            padding: 48px 24px;
        }
        .card {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #d5dfe3;
            border-radius: 14px;
            padding: 32px;
        }
        h1 { margin-top: 0; font-size: 24px; }
        p { line-height: 1.6; color: #364750; }
    </style>
</head>
<body>
    <div class="card">
        <h1>The Vision Tech — Host Site CSS Isolation Demo</h1>
        <p>This page simulates an independent host website embedding <code>widget.js</code> via a single script tag. Notice that host page styles do not leak into the Shadow DOM chat widget, and widget styles do not affect this page.</p>
    </div>

    <script
        src="/widget/widget.js"
        data-chatbot-id="{{ $chatbotId }}"
        data-api-base=""
        async
    ></script>
</body>
</html>
