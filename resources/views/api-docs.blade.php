<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>API — THE NON</title>
    <link rel="icon" href="{{ asset('images/brand/logo.jpg') }}">
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
    <style>
        body { margin: 0; background: #fafafa; }
    </style>
</head>
<body>
    <div id="swagger-ui"></div>
    <noscript>
        <p style="padding: 24px; font-family: sans-serif;">
            <a href="{{ $specUrl }}">OpenAPI: {{ $specUrl }}</a>
        </p>
    </noscript>

    <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
    <script>
        window.addEventListener('load', () => {
            window.ui = SwaggerUIBundle({
                url: @json($specUrl),
                dom_id: '#swagger-ui',
                deepLinking: true,
                persistAuthorization: false,
                defaultModelsExpandDepth: 0,
            })
        })
    </script>
</body>
</html>
