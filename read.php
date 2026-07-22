<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_login();

$currentUser = current_user();
$dogruns = db_fetch_dogruns();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function label_for(string $type, string $value): string
{
    $labels = [
        'size' => [
            'tennis_under' => 'テニスコート約1面以下',
            'tennis_1' => 'テニスコート約1面分',
            'tennis_2' => 'テニスコート約2面分',
            'tennis_more' => 'それ以上',
        ],
        'surface' => [
            'grass' => '芝生',
            'soil' => '土',
            'asphalt' => 'アスファルト',
            'other' => 'その他',
        ],
        'yesno' => [
            'yes' => '有',
            'no' => '無',
        ],
        'area' => [
            'large' => '大型犬用',
            'medium' => '中型犬用',
            'small' => '小型犬用',
        ],
    ];

    return $labels[$type][$value] ?? $value;
}

function aggregate_score(array $dogrun): array
{
    $reviews = $dogrun['reviews'] ?? [];
    $count = count($reviews);
    if ($count === 0) {
        return ['score' => 0, 'stars' => 0, 'good_count' => 0, 'bad_count' => 0];
    }

    $baseTotal = 0;
    $goodCount = 0;
    $badCount = 0;

    foreach ($reviews as $review) {
        $scores = $review['scores'] ?? [];
        $baseTotal += ($scores['size'] ?? 0)
            + ($scores['surface'] ?? 0)
            + ($scores['toilet'] ?? 0)
            + ($scores['parking'] ?? 0)
            + ($scores['dog_areas'] ?? 0);
        if (($review['good_comment'] ?? '') !== '') {
            $goodCount++;
        }
        if (($review['bad_comment'] ?? '') !== '') {
            $badCount++;
        }
    }

    $score = ($baseTotal / $count) + min(10, $goodCount * 2) - min(5, $badCount);
    $score = max(0, min(100, round($score, 1)));
    $stars = round($score / 20, 1);

    return [
        'score' => $score,
        'stars' => $stars,
        'good_count' => $goodCount,
        'bad_count' => $badCount,
    ];
}

function star_text(float $stars): string
{
    $full = (int)floor($stars);
    $empty = 5 - $full;
    return str_repeat('★', $full) . str_repeat('☆', $empty);
}

function map_embed_url(float $lat, float $lng): string
{
    $span = 0.01;
    return 'https://www.openstreetmap.org/export/embed.html?' . http_build_query([
        'bbox' => implode(',', [$lng - $span, $lat - $span, $lng + $span, $lat + $span]),
        'layer' => 'mapnik',
        'marker' => "{$lat},{$lng}",
    ]);
}

function display_dogrun_name(string $name): string
{
    return str_contains($name, 'ドッグラン') ? $name : $name . ' ドッグラン';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ドッグラン評価アプリ | 一覧</title>
    <style>
        :root {
            --bg: #f7f8f4;
            --panel: #ffffff;
            --ink: #1f2a24;
            --muted: #637064;
            --line: #d9e0d7;
            --brand: #2f7355;
            --accent: #d78a35;
            --soft: #eef4ea;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background:
                linear-gradient(90deg, rgba(116, 78, 42, 0.26) 0 10px, rgba(163, 119, 72, 0.18) 10px 14px, transparent 14px 64px),
                linear-gradient(180deg, transparent 0 78px, rgba(116, 78, 42, 0.28) 78px 94px, transparent 94px 146px, rgba(116, 78, 42, 0.22) 146px 160px, transparent 160px),
                linear-gradient(90deg, transparent 0 7px, rgba(255, 244, 220, 0.16) 7px 9px, transparent 9px 64px),
                radial-gradient(ellipse at bottom, rgba(80, 142, 76, 0.30), transparent 58%),
                linear-gradient(180deg, #edf5e6 0%, #d2e7c1 48%, #a9d28b 100%);
            background-size: 64px 100%, 100% 240px, 64px 100%, auto, auto;
            color: var(--ink);
            font-family: "Helvetica Neue", Arial, "Hiragino Sans", Meiryo, sans-serif;
            line-height: 1.65;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background:
                radial-gradient(ellipse 13px 10px at 39px 56px, rgba(47, 83, 55, 0.14) 0 68%, transparent 72%),
                radial-gradient(circle 5px at 23px 36px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 34px 28px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 46px 28px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 57px 36px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(ellipse 12px 9px at 105px 100px, rgba(47, 83, 55, 0.10) 0 68%, transparent 72%),
                radial-gradient(circle 4px at 90px 82px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 100px 74px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 111px 74px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 121px 82px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%);
            background-size: 150px 130px;
            opacity: 0.9;
        }

        header,
        main {
            position: relative;
            z-index: 1;
        }

        header {
            background: #243b30;
            color: #fff;
            padding: 28px max(20px, 7vw);
        }

        header h1 {
            margin: 0;
            font-size: clamp(26px, 4vw, 42px);
            letter-spacing: 0;
        }

        header p {
            max-width: 760px;
            margin: 8px 0 0;
            color: #dbe7dd;
        }

        nav {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        nav a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 16px;
            border-radius: 6px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            text-decoration: none;
        }

        nav a.secondary {
            background: #fff;
            color: #243b30;
        }

        .auth-status {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            margin-top: 16px;
            padding: 0 14px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-weight: 700;
        }

        main {
            width: min(1180px, calc(100% - 32px));
            margin: 28px auto 56px;
        }

        .notice {
            margin-bottom: 18px;
            border: 1px solid #cddbc9;
            border-radius: 8px;
            background: var(--soft);
            padding: 14px 16px;
            font-weight: 700;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
            gap: 18px;
        }

        .card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
        }

        .map {
            width: 100%;
            height: 220px;
            min-height: 220px;
            background: #e3e8dd;
        }

        .map iframe,
        .map-frame {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .body {
            padding: 18px;
        }

        h2 {
            margin: 0;
            font-size: 21px;
        }

        .address {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .rating {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-top: 14px;
        }

        .stars {
            color: var(--accent);
            font-size: 24px;
            letter-spacing: 0;
            white-space: nowrap;
        }

        .score {
            color: var(--muted);
            font-weight: 700;
        }

        dl {
            display: grid;
            grid-template-columns: 118px minmax(0, 1fr);
            gap: 8px 12px;
            margin: 16px 0;
        }

        dt {
            color: var(--muted);
            font-weight: 700;
        }

        dd {
            margin: 0;
        }

        .comments {
            display: grid;
            gap: 8px;
            margin-top: 14px;
        }

        .comment {
            border-left: 4px solid var(--brand);
            background: var(--soft);
            padding: 9px 11px;
            font-size: 14px;
        }

        .comment.bad {
            border-left-color: #a64b36;
            background: #fbefeb;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 16px;
        }

        .action-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 14px;
            border-radius: 6px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            text-decoration: none;
        }

        .action-link.danger {
            background: #9a3d2f;
        }

        .empty {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 28px;
        }

        @media (max-width: 720px) {
            dl {
                grid-template-columns: 1fr;
                gap: 2px;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>あなたにぴったりなドッグランを探そう</h1>
        <p>場所ごとの投稿履歴を集計し、星5つ評価で表示します。</p>
        <nav>
            <a href="index.php">新しく登録</a>
            <a class="secondary" href="logout.php">ログアウト</a>
        </nav>
        <?php if ($currentUser !== null && ((int)$currentUser['is_admin']) === 1): ?>
            <div class="auth-status">管理者_<?php echo h((string)$currentUser['name']); ?>さん、こんにちは。</div>
        <?php elseif ($currentUser !== null): ?>
            <div class="auth-status"><?php echo h((string)$currentUser['name']); ?>さん、こんにちは。</div>
        <?php endif; ?>
    </header>

    <main>
        <?php if (($_GET['error'] ?? '') === 'permission'): ?>
            <div class="notice">更新・削除は管理者ユーザーだけ利用できます。</div>
        <?php endif; ?>
        <?php if (isset($_GET['saved'])): ?>
            <div class="notice">登録しました。場所情報は固定し、今回の回答を履歴として追加しています。</div>
        <?php endif; ?>
        <?php if (isset($_GET['updated'])): ?>
            <div class="notice">更新しました。</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="notice">削除しました。</div>
        <?php endif; ?>
        <?php if (($_GET['error'] ?? '') === 'not_found'): ?>
            <div class="notice">対象データが見つかりませんでした。</div>
        <?php endif; ?>

        <?php if (count($dogruns) === 0): ?>
            <div class="empty">
                <h2>まだ登録がありません</h2>
                <p>登録画面からドッグランを検索し、アンケートを入力してください。</p>
            </div>
        <?php else: ?>
            <div class="cards">
                <?php foreach ($dogruns as $dogrun): ?>
                    <?php
                    $reviews = $dogrun['reviews'] ?? [];
                    $latest = $reviews[count($reviews) - 1] ?? [];
                    $aggregate = aggregate_score($dogrun);
                    $areaLabels = array_map(fn($area) => label_for('area', (string)$area), $latest['dog_areas'] ?? []);
                    ?>
                    <article class="card" id="<?php echo h((string)$dogrun['id']); ?>">
                        <div class="map">
                            <iframe
                                class="map-frame"
                                title="地図"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                src="<?php echo h(map_embed_url((float)$dogrun['lat'], (float)$dogrun['lng'])); ?>">
                            </iframe>
                        </div>
                        <div class="body">
                            <h2><?php echo h(display_dogrun_name((string)$dogrun['name'])); ?></h2>
                            <p class="address"><?php echo h((string)$dogrun['address']); ?></p>

                            <div class="rating">
                                <span class="stars"><?php echo h(star_text((float)$aggregate['stars'])); ?></span>
                                <span class="score"><?php echo h((string)$aggregate['stars']); ?>/5・<?php echo h((string)$aggregate['score']); ?>点</span>
                            </div>

                            <dl>
                                <dt>投稿数</dt>
                                <dd><?php echo count($reviews); ?>件</dd>
                                <dt>広さ</dt>
                                <dd><?php echo h(label_for('size', (string)($latest['size'] ?? ''))); ?></dd>
                                <dt>サーフェス</dt>
                                <dd><?php echo h(label_for('surface', (string)($latest['surface'] ?? ''))); ?></dd>
                                <dt>トイレ</dt>
                                <dd><?php echo h(label_for('yesno', (string)($latest['toilet'] ?? ''))); ?></dd>
                                <dt>駐車場</dt>
                                <dd><?php echo h(label_for('yesno', (string)($latest['parking'] ?? ''))); ?></dd>
                                <dt>犬サイズエリア</dt>
                                <dd>
                                    <?php if (($latest['area_separated'] ?? 'no') === 'yes'): ?>
                                        <?php echo h($areaLabels ? implode('、', $areaLabels) : '分かれている'); ?>
                                    <?php else: ?>
                                        分かれていない
                                    <?php endif; ?>
                                </dd>
                                <dt>コメント</dt>
                                <dd>good <?php echo h((string)$aggregate['good_count']); ?>件 / bad <?php echo h((string)$aggregate['bad_count']); ?>件</dd>
                            </dl>

                            <div class="comments">
                                <?php foreach (array_reverse($reviews) as $review): ?>
                                    <?php if (($review['good_comment'] ?? '') !== ''): ?>
                                        <div class="comment">good：<?php echo h((string)$review['good_comment']); ?></div>
                                    <?php endif; ?>
                                    <?php if (($review['bad_comment'] ?? '') !== ''): ?>
                                        <div class="comment bad">bad：<?php echo h((string)$review['bad_comment']); ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php if (is_admin()): ?>
                                <div class="actions">
                                    <a class="action-link" href="update.php?id=<?php echo urlencode((string)$dogrun['id']); ?>">更新</a>
                                    <a class="action-link danger" href="delete.php?id=<?php echo urlencode((string)$dogrun['id']); ?>">削除</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
