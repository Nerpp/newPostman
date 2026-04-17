<?php

declare(strict_types=1);

$phpVersion = PHP_VERSION;
$timestamp = (new DateTimeImmutable())->format(DateTimeInterface::ATOM);

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PHP 8.4 + Node.js</title>
    <style>
        :root {
            color-scheme: light;
            font-family: "Segoe UI", sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #f5f7fa, #dfe7f5);
            color: #172033;
        }

        main {
            width: min(680px, calc(100vw - 32px));
            padding: 32px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 24px 60px rgba(23, 32, 51, 0.12);
        }

        h1 {
            margin-top: 0;
            font-size: clamp(2rem, 5vw, 3rem);
        }

        code {
            padding: 0.15rem 0.4rem;
            border-radius: 0.4rem;
            background: #e9eef7;
        }
    </style>
</head>
<body>
<main>
    <h1>Environnement Docker prêt</h1>
    <p>PHP détecté : <code><?= htmlspecialchars($phpVersion, ENT_QUOTES, 'UTF-8') ?></code></p>
    <p>Node.js est disponible dans le service Docker <code>node</code>.</p>
    <p>Horodatage du conteneur : <code><?= htmlspecialchars($timestamp, ENT_QUOTES, 'UTF-8') ?></code></p>
</main>
</body>
</html>
