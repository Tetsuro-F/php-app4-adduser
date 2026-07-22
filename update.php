<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_admin();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function post_string(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function allowed_value(string $value, array $allowed, string $default = ''): string
{
    return in_array($value, $allowed, true) ? $value : $default;
}

function selected(string $current, string $value): string
{
    return $current === $value ? ' selected' : '';
}

function checked(string $current, string $value): string
{
    return $current === $value ? ' checked' : '';
}

function checked_area(array $areas, string $value): string
{
    return in_array($value, $areas, true) ? ' checked' : '';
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

function score_review(array $review): array
{
    $sizeScores = [
        'tennis_under' => 5,
        'tennis_1' => 10,
        'tennis_2' => 16,
        'tennis_more' => 20,
    ];
    $surfaceScores = [
        'grass' => 20,
        'soil' => 14,
        'asphalt' => 8,
        'other' => 4,
    ];

    $areaCount = count($review['dog_areas']);
    $areaScore = $review['area_separated'] === 'yes' ? min(20, 8 + ($areaCount * 4)) : 0;

    return [
        'size' => $sizeScores[$review['size']] ?? 0,
        'surface' => $surfaceScores[$review['surface']] ?? 0,
        'toilet' => $review['toilet'] === 'yes' ? 15 : 0,
        'parking' => $review['parking'] === 'yes' ? 15 : 0,
        'dog_areas' => $areaScore,
        'good_comment' => $review['good_comment'] !== '' ? 2 : 0,
        'bad_comment' => $review['bad_comment'] !== '' ? -1 : 0,
    ];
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

$reviews = $dogrun['reviews'] ?? [];
$latest = $reviews[count($reviews) - 1] ?? [];
$error = '';
$goodComment = '';
$badComment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $placeName = post_string('place_name');
    $address = post_string('address');
    $lat = filter_var(post_string('lat'), FILTER_VALIDATE_FLOAT);
    $lng = filter_var(post_string('lng'), FILTER_VALIDATE_FLOAT);

    $areaSeparated = allowed_value(post_string('area_separated'), ['yes', 'no'], 'no');
    $dogAreas = $_POST['dog_areas'] ?? [];
    $dogAreas = is_array($dogAreas) ? $dogAreas : [];
    $dogAreas = array_values(array_intersect($dogAreas, ['large', 'medium', 'small']));
    if ($areaSeparated === 'no') {
        $dogAreas = [];
    }

    $goodComment = post_string('good_comment');
    $badComment = post_string('bad_comment');
    $review = [
        'id' => uniqid('review_', true),
        'created_at' => date('Y-m-d H:i:s'),
        'size' => allowed_value(post_string('size'), ['tennis_under', 'tennis_1', 'tennis_2', 'tennis_more']),
        'surface' => allowed_value(post_string('surface'), ['grass', 'soil', 'asphalt', 'other']),
        'toilet' => allowed_value(post_string('toilet'), ['yes', 'no']),
        'parking' => allowed_value(post_string('parking'), ['yes', 'no']),
        'area_separated' => $areaSeparated,
        'dog_areas' => $dogAreas,
        'good_comment' => $goodComment,
        'bad_comment' => $badComment,
    ];

    if ($placeName === '' || $address === '' || $lat === false || $lng === false) {
        $error = 'place';
    } elseif ($review['size'] === '' || $review['surface'] === '' || $review['toilet'] === '' || $review['parking'] === '') {
        $error = 'required';
    } elseif ($areaSeparated === 'yes' && count($dogAreas) === 0) {
        $error = 'areas';
    } else {
        $review['scores'] = score_review($review);
        $review['total_score'] = array_sum($review['scores']);

        db_update_dogrun_and_add_review([
            'id' => $id,
            'name' => $placeName,
            'address' => $address,
            'lat' => (float)$lat,
            'lng' => (float)$lng,
            'updated_at' => date('Y-m-d H:i:s'),
        ], $review);

        header('Location: read.php?updated=1&id=' . urlencode($id));
        exit;
    }

    $dogrun = array_merge($dogrun, [
        'name' => $placeName,
        'address' => $address,
        'lat' => $lat === false ? 0 : (float)$lat,
        'lng' => $lng === false ? 0 : (float)$lng,
    ]);
    $latest = $review;
}

$dogAreas = $latest['dog_areas'] ?? [];
if (!is_array($dogAreas)) {
    $dogAreas = [];
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ドッグラン情報の更新</title>
    <style>
        :root {
            --panel: #ffffff;
            --ink: #1f2a24;
            --muted: #637064;
            --line: #d9e0d7;
            --brand: #2f7355;
            --soft: #eef4ea;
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

        nav {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        nav a,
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

        .button.secondary,
        nav a.secondary {
            background: #fff;
            color: #243b30;
        }

        main {
            width: min(920px, calc(100% - 32px));
            margin: 28px auto 56px;
        }

        section {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 22px;
        }

        h2 {
            margin: 0 0 14px;
            font-size: 22px;
        }

        h3 {
            margin: 24px 0 10px;
            font-size: 18px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: 700;
        }

        input[type="text"],
        textarea,
        select {
            width: 100%;
            min-height: 44px;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 10px 12px;
            background: #fff;
            color: var(--ink);
            font: inherit;
        }

        textarea {
            min-height: 96px;
            resize: vertical;
        }

        .search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
        }

        .result-list {
            display: grid;
            gap: 8px;
            margin-top: 12px;
        }

        .result-button {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            padding: 12px;
            text-align: left;
            color: var(--ink);
            cursor: pointer;
            font: inherit;
        }

        .result-button:hover {
            border-color: var(--brand);
            background: var(--soft);
        }

        #map {
            width: 100%;
            height: 320px;
            min-height: 320px;
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
            background: #e3e8dd;
            margin-top: 14px;
        }

        #map iframe,
        .map-frame {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .selected-place {
            margin: 16px 0 0;
            padding: 14px;
            border-radius: 6px;
            background: var(--soft);
            border: 1px solid #cddbc9;
        }

        .note {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .warning {
            color: var(--danger);
            font-weight: 700;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .choice {
            display: flex;
            align-items: center;
            min-height: 44px;
            gap: 8px;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 10px;
            background: #fff;
            font-weight: 500;
        }

        .alert {
            margin: 0 0 18px;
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

        @media (max-width: 760px) {
            .search-row,
            .options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>ドッグラン情報の更新</h1>
        <nav>
            <a href="read.php">一覧へ戻る</a>
            <a class="secondary" href="index.php">新規登録</a>
        </nav>
    </header>

    <main>
        <section>
            <h2><?php echo h((string)$dogrun['name']); ?></h2>
            <?php if ($error !== ''): ?>
                <div class="alert">
                    <?php if ($error === 'areas'): ?>
                        犬サイズエリアが分かれている場合は、該当エリアを1つ以上選択してください。
                    <?php elseif ($error === 'place'): ?>
                        場所を検索して、候補から正しい場所を選択してください。
                    <?php else: ?>
                        必須項目を入力してください。
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="update.php" method="post" id="updateForm">
                <input type="hidden" name="id" value="<?php echo h($id); ?>">
                <input type="hidden" name="place_name" id="placeName" value="<?php echo h((string)$dogrun['name']); ?>">
                <input type="hidden" name="address" id="address" value="<?php echo h((string)$dogrun['address']); ?>">
                <input type="hidden" name="lat" id="lat" value="<?php echo h((string)$dogrun['lat']); ?>">
                <input type="hidden" name="lng" id="lng" value="<?php echo h((string)$dogrun['lng']); ?>">

                <h3>場所情報</h3>
                <label for="placeKeyword">場所名</label>
                <div class="search-row">
                    <input type="text" id="placeKeyword" value="<?php echo h((string)$dogrun['name']); ?>" placeholder="例：代々木公園 ドッグラン">
                    <button class="button" type="button" id="searchButton">検索</button>
                </div>
                <div id="searchResults" class="result-list"></div>

                <div id="map">
                    <iframe
                        id="mapFrame"
                        class="map-frame"
                        title="地図"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        src="<?php echo h(map_embed_url((float)$dogrun['lat'], (float)$dogrun['lng'])); ?>">
                    </iframe>
                </div>
                <div id="selectedPlace" class="selected-place">
                    <strong><?php echo h((string)$dogrun['name']); ?></strong><br>
                    <?php echo h((string)$dogrun['address']); ?>
                </div>

                <h3>レビューを追加</h3>
                <label for="size">ドッグランの広さ</label>
                <select name="size" id="size" required>
                    <option value="">選択してください</option>
                    <option value="tennis_under"<?php echo selected((string)($latest['size'] ?? ''), 'tennis_under'); ?>>テニスコート半面未満</option>
                    <option value="tennis_1"<?php echo selected((string)($latest['size'] ?? ''), 'tennis_1'); ?>>テニスコート半面から1面</option>
                    <option value="tennis_2"<?php echo selected((string)($latest['size'] ?? ''), 'tennis_2'); ?>>テニスコート1面から2面</option>
                    <option value="tennis_more"<?php echo selected((string)($latest['size'] ?? ''), 'tennis_more'); ?>>それ以上</option>
                </select>

                <label for="surface">サーフェス</label>
                <select name="surface" id="surface" required>
                    <option value="">選択してください</option>
                    <option value="grass"<?php echo selected((string)($latest['surface'] ?? ''), 'grass'); ?>>芝生</option>
                    <option value="soil"<?php echo selected((string)($latest['surface'] ?? ''), 'soil'); ?>>土</option>
                    <option value="asphalt"<?php echo selected((string)($latest['surface'] ?? ''), 'asphalt'); ?>>アスファルト</option>
                    <option value="other"<?php echo selected((string)($latest['surface'] ?? ''), 'other'); ?>>その他</option>
                </select>

                <label>100m以内のお手洗い</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="toilet" value="yes"<?php echo checked((string)($latest['toilet'] ?? ''), 'yes'); ?> required> 有</label>
                    <label class="choice"><input type="radio" name="toilet" value="no"<?php echo checked((string)($latest['toilet'] ?? ''), 'no'); ?>> 無</label>
                </div>

                <label>200m以内の駐車場</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="parking" value="yes"<?php echo checked((string)($latest['parking'] ?? ''), 'yes'); ?> required> 有</label>
                    <label class="choice"><input type="radio" name="parking" value="no"<?php echo checked((string)($latest['parking'] ?? ''), 'no'); ?>> 無</label>
                </div>

                <label>犬サイズエリア</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="area_separated" value="no"<?php echo checked((string)($latest['area_separated'] ?? 'no'), 'no'); ?>> 分かれていない</label>
                    <label class="choice"><input type="radio" name="area_separated" value="yes"<?php echo checked((string)($latest['area_separated'] ?? 'no'), 'yes'); ?>> 分かれている</label>
                </div>

                <div id="dogAreaOptions">
                    <label>分かれているエリア</label>
                    <div class="options">
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="large"<?php echo checked_area($dogAreas, 'large'); ?>> 大型犬用</label>
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="medium"<?php echo checked_area($dogAreas, 'medium'); ?>> 中型犬用</label>
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="small"<?php echo checked_area($dogAreas, 'small'); ?>> 小型犬用</label>
                    </div>
                </div>

                <label for="goodComment">goodコメント</label>
                <textarea name="good_comment" id="goodComment"><?php echo h($goodComment); ?></textarea>

                <label for="badComment">badコメント</label>
                <textarea name="bad_comment" id="badComment"><?php echo h($badComment); ?></textarea>

                <div class="inline-actions">
                    <button class="button" type="submit">更新する</button>
                    <a class="button secondary" href="read.php">キャンセル</a>
                </div>
            </form>
        </section>
    </main>

    <script>
        const placeKeyword = document.getElementById('placeKeyword');
        const searchButton = document.getElementById('searchButton');
        const searchResults = document.getElementById('searchResults');
        const selectedPlace = document.getElementById('selectedPlace');
        const dogAreaOptions = document.getElementById('dogAreaOptions');
        const mapFrame = document.getElementById('mapFrame');

        const fields = {
            placeName: document.getElementById('placeName'),
            address: document.getElementById('address'),
            lat: document.getElementById('lat'),
            lng: document.getElementById('lng')
        };

        function mapEmbedUrl(lat, lng) {
            const span = 0.01;
            const bbox = [lng - span, lat - span, lng + span, lat + span].join(',');
            const params = new URLSearchParams({
                bbox,
                layer: 'mapnik',
                marker: `${lat},${lng}`
            });
            return `https://www.openstreetmap.org/export/embed.html?${params.toString()}`;
        }

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        function selectPlace(result) {
            const lat = Number(result.lat);
            const lng = Number(result.lon);
            const name = result.name || result.display_name.split(',')[0];
            const address = result.display_name;

            fields.placeName.value = name;
            fields.address.value = address;
            fields.lat.value = lat;
            fields.lng.value = lng;
            placeKeyword.value = name;
            mapFrame.src = mapEmbedUrl(lat, lng);
            selectedPlace.innerHTML = `<strong>${escapeHtml(name)}</strong><br>${escapeHtml(address)}`;
            searchResults.innerHTML = '';
        }

        searchButton.addEventListener('click', async () => {
            const keyword = placeKeyword.value.trim();
            if (!keyword) {
                searchResults.innerHTML = '<p class="warning">検索キーワードを入力してください。</p>';
                return;
            }

            searchButton.disabled = true;
            searchResults.innerHTML = '<p class="note">検索しています...</p>';

            try {
                const params = new URLSearchParams({ action: 'search', q: keyword });
                const response = await fetch(`index.php?${params.toString()}`);
                if (!response.ok) {
                    throw new Error('search failed');
                }
                const results = await response.json();

                if (!results.length) {
                    searchResults.innerHTML = '<p class="warning">候補が見つかりませんでした。施設名・公園名だけで検索してください。</p>';
                    return;
                }

                searchResults.innerHTML = '';
                results.forEach(result => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'result-button';
                    const queryNote = result.query_was_simplified
                        ? `<br><span class="note">「${escapeHtml(result.source_query)}」で再検索した候補です。</span>`
                        : '';
                    button.innerHTML = `<strong>${escapeHtml(result.name || result.display_name.split(',')[0])}</strong><br>${escapeHtml(result.display_name)}${queryNote}`;
                    button.addEventListener('click', () => selectPlace(result));
                    searchResults.appendChild(button);
                });
            } catch (error) {
                searchResults.innerHTML = '<p class="warning">検索に失敗しました。通信状況を確認してください。</p>';
            } finally {
                searchButton.disabled = false;
            }
        });

        document.querySelectorAll('input[name="area_separated"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const separated = document.querySelector('input[name="area_separated"]:checked').value === 'yes';
                dogAreaOptions.style.opacity = separated ? '1' : '0.48';
                dogAreaOptions.querySelectorAll('input[type="checkbox"]').forEach(input => {
                    input.disabled = !separated;
                    if (!separated) {
                        input.checked = false;
                    }
                });
            });
        });
        document.querySelector('input[name="area_separated"]:checked').dispatchEvent(new Event('change'));
    </script>
</body>
</html>
