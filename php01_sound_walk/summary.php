<?php

// ① plan.php から届いた値を受け取る
$place = $_POST["place"];
$km = (float)$_POST["km"];
$kcal = (int)$_POST["kcal"];
$artist = $_POST["artist"];
$plan_json = $_POST["plan"];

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
            <button type="submit">記録する</button>
        </form>
    </main>
</body>
</html>
