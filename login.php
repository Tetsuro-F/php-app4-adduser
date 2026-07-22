<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function post_string(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

if (current_user() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$loginId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginId = post_string('login_id');
    $password = post_string('login_password');
    $user = $loginId === '' ? null : db_find_user_by_login_id($loginId);

    if ($user === null || !password_verify($password, (string)$user['password_hash'])) {
        $error = 'login';
    } else {
        login_user($user);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログイン</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(180deg, #edf5e6 0%, #d2e7c1 100%);
            color: #1f2a24;
            font-family: "Helvetica Neue", Arial, "Hiragino Sans", Meiryo, sans-serif;
            line-height: 1.65;
        }
        header {
            background: #243b30;
            color: #fff;
            padding: 28px max(20px, 7vw);
        }
        main {
            width: min(560px, calc(100% - 32px));
            margin: 32px auto;
        }
        section {
            background: #fff;
            border: 1px solid #d9e0d7;
            border-radius: 8px;
            padding: 24px;
        }
        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: 700;
        }
        input {
            width: 100%;
            min-height: 44px;
            border: 1px solid #d9e0d7;
            border-radius: 6px;
            padding: 10px 12px;
            font: inherit;
        }
        .alert {
            border: 1px solid #e0b7ad;
            border-radius: 6px;
            background: #fbefeb;
            color: #9a3d2f;
            padding: 12px 14px;
            font-weight: 700;
        }
        .actions {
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
            background: #2f7355;
            color: #fff;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .button.secondary {
            background: #eef4ea;
            color: #243b30;
        }
    </style>
</head>
<body>
    <header>
        <h1>ログイン</h1>
    </header>
    <main>
        <section>
            <?php if ($error !== ''): ?>
                <div class="alert">login id または login password が違います。</div>
            <?php endif; ?>

            <form action="login.php" method="post">
                <label for="login_id">login id</label>
                <input type="text" name="login_id" id="login_id" value="<?php echo h($loginId); ?>" required>

                <label for="login_password">login password</label>
                <input type="password" name="login_password" id="login_password" required>

                <div class="actions">
                    <button class="button" type="submit">ログインする</button>
                    <a class="button secondary" href="register.php">ユーザー登録へ</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
