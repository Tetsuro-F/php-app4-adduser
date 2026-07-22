<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_admin();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    header('Location: read.php?error=not_found');
    exit;
}

$dogrun = db_find_dogrun($id);
if ($dogrun === null) {
    header('Location: read.php?error=not_found');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db_delete_dogrun($id);
    header('Location: read.php?deleted=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ドッグラン情報の削除</title>
    <style>
        :root {
            --panel: #ffffff;
            --ink: #1f2a24;
            --line: #d9e0d7;
            --brand: #2f7355;
            --danger: #9a3d2f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: linear-gradient(180deg, #edf5e6 0%, #d2e7c1 48%, #a9d28b 100%);
            color: var(--ink);
            font-family: "Helvetica Neue", Arial, "Hiragino Sans", Meiryo, sans-serif;
            line-height: 1.65;
            min-height: 100vh;
        }

        header {
            background: #243b30;
            color: #fff;
            padding: 28px max(20px, 7vw);
        }

        header h1 {
            margin: 0;
            font-size: clamp(26px, 4vw, 40px);
        }

        main {
            width: min(720px, calc(100% - 32px));
            margin: 28px auto 56px;
        }

        section {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 22px;
        }

        h2 {
            margin: 0 0 12px;
            font-size: 22px;
        }

        .warning {
            border: 1px solid #e0b7ad;
            border-radius: 6px;
            background: #fbefeb;
            color: var(--danger);
            padding: 12px 14px;
            font-weight: 700;
        }

        .inline-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 16px;
            border: 0;
            border-radius: 6px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .button.danger {
            background: var(--danger);
        }

        .button.secondary {
            background: #eef4ea;
            color: #243b30;
        }
    </style>
</head>
<body>
    <header>
        <h1>ドッグラン情報の削除</h1>
    </header>

    <main>
        <section>
            <h2><?php echo h((string)$dogrun['name']); ?></h2>
            <p><?php echo h((string)$dogrun['address']); ?></p>
            <p class="warning">このデータと紐づくレビューを削除します。削除後は元に戻せません。</p>

            <form action="delete.php" method="post">
                <input type="hidden" name="id" value="<?php echo h($id); ?>">
                <div class="inline-actions">
                    <button class="button danger" type="submit">削除する</button>
                    <a class="button secondary" href="read.php">キャンセル</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
