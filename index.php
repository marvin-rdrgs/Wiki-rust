<?php require __DIR__ . "/auth.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Rust Wiki : items, builds et dernières mises à jour du jeu Rust">
    <title>Rust Wiki</title>

    <link rel="stylesheet" href="style/main.css">
    <script src="js/script.js" defer></script>
</head>

<body>
    <header class="header">
        <img src="img/page-web/logo.png" alt="Logo du jeu Rust" class="logo">
        <h1>RUST WIKI</h1>

        <nav class="nav">
            <a href="items.php" class="nav-link">Items</a>
            <a href="build.php" class="nav-link">Builds</a>
            <?= auth_link() ?>
        </nav>
    </header>
    <main class="layout">
        <div class="top-row">

            <div class="col-left">
                <a href="items.php" class="tile tile-new">
                    <p>New Items</p>
                </a>
            </div>

            <div class="col-right">
                <div class="row">
                    <a href="#" class="tile tile-update">
                        <p>Latest Update</p>
                    </a>
                </div>

                <div class="row">
                    <a href="item-detail.php?id=6" class="tile tile-item tile-jackhammer">
                        <p>Top Item</p>
                    </a>
                    <a href="item-detail.php?id=8" class="tile tile-item tile-plan">
                        <p>Top Item</p>
                    </a>
                    <a href="item-detail.php?id=20" class="tile tile-item tile-t3">
                        <p>Top Item</p>
                    </a>
                </div>
            </div>

        </div>
        <div class="bottom-row">
            <a href="build.php" class="tile tile-today">
                <p>Today's build</p>
            </a>
        </div>

    </main>
    <footer class="footer">

    </footer>
</body>
</html>
