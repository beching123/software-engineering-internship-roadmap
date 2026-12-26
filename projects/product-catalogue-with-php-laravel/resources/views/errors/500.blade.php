<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong</title>
    {{-- Inline styles on purpose: if the error is in the build or the database, this page must still look fine. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; text-align: center; padding: 1.5rem;
               font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #1d1636; background: #f6f3ff; }
        h1 { font-size: 2rem; margin: 0 0 .5rem; }
        p { color: #6b6685; max-width: 24rem; margin: 0 auto 1.5rem; }
        a { display: inline-block; background: #6a4bd6; color: #fff; padding: .8rem 1.5rem; border-radius: 999px; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div>
        <h1>Something went wrong</h1>
        <p>An unexpected error happened on our side. Please try again in a moment.</p>
        <a href="/">Back to the home page</a>
    </div>
</body>
</html>
