<?php

// ① plan.php から届いた値を受け取る
// plan.php からは道3本分のデータが届くので、選んだコースの番号(route)の分だけを使う
// (int) は数字にする書き方 / ?? は「届いていなければ右を使う」という意味
$i = (int)($_POST["route"] ?? 0);
$place = $_POST["place"] ?? "";
$artist = $_POST["artist"] ?? "";
$km = (float)($_POST["kms"][$i] ?? 0);
$kcal = (int)($_POST["kcals"][$i] ?? 0);
$plan_json = $_POST["plans"][$i] ?? "[]";
$route_json = $_POST["routes"][$i] ?? "[]";  // 道の形(地図に描く点の並び)

// ② JSON の文字列を配列に戻す(plan.php の json_encode の反対)
$plan = json_decode($plan_json, true);
// 正しく戻せなかったときは空の配列にする
if (!is_array($plan)) {
  $plan = [];
}

// 歩いた時間(分)
// 時速4kmで計算する
$minutes = $km / 4 * 60;

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <!-- 文字コードを UTF-8 にする(日本語が文字化けしないように) -->
    <meta charset="UTF-8">
    <!-- スマホで見たときに画面の幅に合わせて表示する -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <!-- 地図を表示する Leaflet の見た目 -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="css/style.css">
    <!-- ブラウザのタブに出る名前 -->
    <title>今日のまとめ | Sound Walk</title>
</head>
<body>
    <main>
        <p class="app-name">Sound Walk</p>
        <h1>今日の散歩</h1>

        <!-- 今日の散歩の概要(濃いカードで距離を大きく見せる) -->
        <div class="hero">
            <p class="label"><?php echo date('Y.m.d'); ?> ・ <?php echo htmlspecialchars($place); ?> から</p>
            <div>
                <p class="big"><?php echo round($km, 1); ?><small>km</small></p>
                <p class="caption">
                    約<?php echo round($minutes); ?>分
                    <?php if ($kcal > 0) { ?>
                        ・約<?php echo $kcal; ?>kcal
                    <?php } ?>
                    ・<?php echo htmlspecialchars($artist); ?>
                </p>
            </div>
        </div>

        <!-- 歩いた道 -->
        <h2>歩いた道</h2>
        <div id="map" class="map"></div>

        <!-- どこでどの曲が流れたか -->
        <h2>流れた曲</h2>
        <ol class="list">
            <?php foreach ($plan as $item) { ?>
                <?php $rarity = (int)$item["rarity"]; ?>
                <li>
                    <img src="<?php echo htmlspecialchars($item["artwork"]); ?>" alt="">
                    <div class="body">
                        <p class="title"><?php echo htmlspecialchars($item["song"]); ?></p>
                        <p class="meta">
                            <?php echo htmlspecialchars($item["start_km"]); ?>〜<?php echo htmlspecialchars($item["end_km"]); ?>km
                            <span class="rate"><?php echo str_repeat("★", $rarity); ?><span class="off"><?php echo str_repeat("★", 5 - $rarity); ?></span></span>
                        </p>
                    </div>
                    <!-- Spotify の検索結果を開くリンク(APIは使わない) -->
                    <!-- target="_blank" は新しいタブで開く / rel="noopener" は開いた先からこのページを操作させない安全のための設定 -->
                    <a class="spotify" href="https://open.spotify.com/search/<?php echo rawurlencode($item["song"] . " " . $item["artist"]); ?>" target="_blank" rel="noopener">Spotify</a>
                </li>
            <?php } ?>
        </ol>

        <!-- コメントを付けて保存する -->
        <!-- コメントは書きたい人だけなので required は付けない -->
        <form action="create.php" method="post">
            <label for="comment">ひとこと(書かなくても大丈夫です)</label>
            <textarea name="comment" id="comment" placeholder="例:夕焼けと夜に駆けるがぴったりだった"></textarea>

            <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
            <input type="hidden" name="km" value="<?php echo $km; ?>">
            <input type="hidden" name="kcal" value="<?php echo $kcal; ?>">
            <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist); ?>">
            <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan_json); ?>">
            <input type="hidden" name="route" value="<?php echo htmlspecialchars($route_json); ?>">
            <button type="submit">記録する</button>
        </form>
    </main>

    <!-- 地図を表示する Leaflet の本体 -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // 歩いた道を地図に描く
        // json_decode と json_encode を通して、正しい形のデータだけを JavaScript に渡す
        const points = <?php echo json_encode(json_decode($route_json, true) ?? []); ?>;
        const map = L.map("map");
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap",
        }).addTo(map);
        if (points.length > 0) {
            const line = L.polyline(points, { color: "#121214", weight: 5 }).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [24, 24] });
        } else {
            // 道のデータがないときは日本全体を出す
            map.setView([36, 138], 4);
        }
    </script>
</body>
</html>
