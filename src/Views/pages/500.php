<?php // Standalone error page: does not touch the database so it renders even when MySQL is down. ?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Gabim i perkohshem | Watches Prishtina</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f6f4f0; color: #16181c; }
        main { max-width: 460px; padding: 32px; text-align: center; }
        h1 { font-size: 1.6rem; margin: 0 0 12px; }
        p { color: #5b6068; line-height: 1.6; }
        a { color: #16181c; font-weight: 600; }
    </style>
</head>
<body>
<main>
    <h1>Dicka nuk shkoi si duhet.</h1>
    <p>Faqja nuk mund te hapej per momentin. Provo perseri pas pak minutash.</p>
    <p><a href="<?= htmlspecialchars(url(), ENT_QUOTES, 'UTF-8'); ?>">Kthehu ne balline</a></p>
</main>
</body>
</html>
