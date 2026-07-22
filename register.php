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
$name = '';
$loginId = '';
$role = 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post_string('name');
    $loginId = post_string('login_id');
    $password = post_string('login_password');
    $role = post_string('role') === 'admin' ? 'admin' : 'user';

    if ($name === '' || $loginId === '' || $password === '') {
        $error = 'required';
    } elseif (db_find_user_by_login_id($loginId) !== null) {
        $error = 'duplicate';
    } else {
        $userId = db_create_user($name, $loginId, password_hash($password, PASSWORD_DEFAULT), $role === 'admin');
        $user = db_find_user_by_id($userId);
        if ($user !== null) {
            login_user($user);
        }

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
    <title>ユーザー登録</title>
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
            width: min(640px, calc(100% - 32px));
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
        input[type="text"],
        input[type="password"] {
            width: 100%;
            min-height: 44px;
            border: 1px solid #d9e0d7;
            border-radius: 6px;
            padding: 10px 12px;
            font: inherit;
        }
        .choices {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .choice {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            border: 1px solid #d9e0d7;
            border-radius: 6px;
            padding: 10px;
            font-weight: 500;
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
        @media (max-width: 560px) {
            .choices { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header>
        <h1>ユーザー登録</h1>
    </header>
    <main>
        <section>
            <?php if ($error !== ''): ?>
                <div class="alert">
                    <?php if ($error === 'duplicate'): ?>
                        このlogin idはすでに使われています。
                    <?php else: ?>
                        すべての項目を入力してください。
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="post">
                <label for="name">名前</label>
                <input type="text" name="name" id="name" value="<?php echo h($name); ?>" required>

                <label for="login_id">login id</label>
                <input type="text" name="login_id" id="login_id" value="<?php echo h($loginId); ?>" required>

                <label for="login_password">login password</label>
                <input type="password" name="login_password" id="login_password" required>

                <label>flag</label>
                <div class="choices">
                    <label class="choice"><input type="radio" name="role" value="user" <?php echo $role === 'user' ? 'checked' : ''; ?>> 一般</label>
                    <label class="choice"><input type="radio" name="role" value="admin" <?php echo $role === 'admin' ? 'checked' : ''; ?>> 管理者</label>
                </div>

                <div class="actions">
                    <button class="button" type="submit">登録する</button>
                    <a class="button secondary" href="login.php">ログインページへ</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
