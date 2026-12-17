<?php

// ① start.php から届いた値を受け取る
// ?? "" は「届いていなければ空にする」という意味
$place = $_POST["place"] ?? "";
$lat = $_POST["lat"] ?? "";         // 現在地の緯度(段階2で使う)
$lng = $_POST["lng"] ?? "";         // 現在地の経度(段階2で使う)
$mode = $_POST["mode"] ?? "km";     // km:距離で決める / kcal:カロリーで決める
$km_input = $_POST["km"] ?? "";
$kcal_input = $_POST["kcal"] ?? "";
$weight = $_POST["weight"] ?? "";
$artist_input = $_POST["artist"] ?? "";
// 画面に出すアーティスト名(あとで iTunes での正式な名前に置きかえる)
$artist = $artist_input;

// 計算に使う決まった数字
$speed = 4;   // 歩く速さ(時速4km)
$mets = 3.5;  // 時速4kmで歩くときの運動の強さ(METs)

// うまくいかなかったときに画面に出すメッセージ(最初は空)
$error = "";

// ② 歩く距離を決める
// 消費kcal = 1.05 × METs × 時間 × 体重 の式を使う
$km = 0;
$kcal = 0;
if ($mode == "kcal") {
  // カロリーで決めるときは式を逆にして時間を出し、時間 × 速さで距離にする
  if ($kcal_input == "" || $weight == "") {
    $error = "消費したいカロリーと体重を入力してください";
  } else {
    $kcal = (float)$kcal_input;
    $hours = $kcal / (1.05 * $mets * (float)$weight);
    $km = $hours * $speed;
  }
} else {
  // 距離で決めるときは入力された距離をそのまま使う
  if ($km_input == "") {
    $error = "歩きたい距離を入力してください";
  } else {
    $km = (float)$km_input;
  }
}

// 距離が長すぎるときは止める
if ($error == "" && ($km <= 0 || $km > 20)) {
  $error = "今の条件だと約" . round($km, 1) . "kmになります。20km以内になるように入力し直してください";
}

// 歩く時間(分)
$minutes = 0;
if ($error == "") {
  $minutes = $km / $speed * 60;
}

// ③ iTunes でアーティストの曲を探す
// attribute=artistTerm:アーティスト名で探す / limit=50:最大50曲
$plan = [];
if ($error == "") {
  $url = "https://itunes.apple.com/search?term=" . urlencode($artist_input) . "&media=music&entity=song&attribute=artistTerm&limit=50&country=JP";
  // @ を付けるとつながらなかったときの警告を画面に出さない(下で false かどうかを調べる)
  $json = @file_get_contents($url);
  if ($json === false) {
    $error = "曲の情報を読み込めませんでした。少し待ってから、もう一度試してください";
  }
}

if ($error == "") {
  $itunes = json_decode($json, true);

  // ④ どのアーティストの曲にするかを決める
  // 日本の iTunes では「Taylor Swift」が「テイラー・スウィフト」になるなど
  // 入力した名前と iTunes の名前がちがうことがある
  // なので検索結果に一番多く出てくるアーティスト(artistId)をそのアーティストとする
  $ids = [];
  foreach ($itunes["results"] as $track) {
    $ids[] = $track["artistId"];
  }
  $main_id = 0;
  if (count($ids) > 0) {
    // array_count_values は「どの値が何回出てきたか」を数える
    $counts = array_count_values($ids);
    // arsort は回数の多い順に並べかえる / array_key_first は先頭のキー(一番多い artistId)を取り出す
    arsort($counts);
    $main_id = array_key_first($counts);
  }

  // ⑤ 使える曲だけを集める
  // そのアーティストの曲で、試聴URLと曲の長さがあるものだけにする
  // $rank は iTunes の検索結果の順位(人気順なので後ろほどレア)
  $tracks = [];
  foreach ($itunes["results"] as $i => $track) {
    if ($track["artistId"] != $main_id) {
      continue;
    }
    if (!isset($track["previewUrl"]) || !isset($track["trackTimeMillis"])) {
      continue;
    }
    // 画面と保存には iTunes での正式な名前を使う(例:藤井 風)
    $artist = $track["artistName"];
    $rank = $i + 1;
    $tracks[] = [
      "song" => $track["trackName"],
      "artist" => $track["artistName"],
      "minutes" => $track["trackTimeMillis"] / 60000,  // ミリ秒を分に直す
      "preview" => $track["previewUrl"],
      "artwork" => $track["artworkUrl100"],
      // 1〜10位は★1つ、11〜20位は★2つ … 41位以下は★5つ
      "rarity" => min(5, (int)ceil($rank / 10)),
    ];
  }

  if (count($tracks) == 0) {
    $error = "「" . $artist_input . "」の曲が見つかりませんでした。別のアーティスト名で試してください";
  }
}

// ⑥ 道の区間ごとに曲を並べる
// 曲の長さ(分)× 歩く速さで、1曲のあいだに何km進むかを出す
// 歩く距離に届くまで曲を足していく
if ($error == "") {
  // shuffle は配列の順番をばらばらにする(毎回ちがう曲順になる)
  shuffle($tracks);

  $start_km = 0;
  $n = 0;
  while ($start_km < $km) {
    // 曲が足りないときは最初の曲に戻ってくり返す(% は割り算の余り)
    $track = $tracks[$n % count($tracks)];
    $end_km = $start_km + $track["minutes"] / 60 * $speed;
    // 最後の曲はゴールの距離で止める
    if ($end_km > $km) {
      $end_km = $km;
    }
    $plan[] = [
      "song" => $track["song"],
      "artist" => $track["artist"],
      "start_km" => round($start_km, 2),
      "end_km" => round($end_km, 2),
      "preview" => $track["preview"],
      "artwork" => $track["artwork"],
      "rarity" => $track["rarity"],
    ];
    $start_km = $end_km;
    $n++;
  }
}

// ⑦ 次の画面(summary.php)に送るため、プランの配列を1つの文字列(JSON)にする
// json_decode の反対の働きで JSON_UNESCAPED_UNICODE を付けると日本語がそのまま残る
$plan_json = json_encode($plan, JSON_UNESCAPED_UNICODE);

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
    <title>散歩プラン | Sound Walk</title>
</head>
<body>
    <main>
        <p class="app-name">Sound Walk</p>
        <h1>今日の散歩プラン</h1>

        <?php if ($error != "") { ?>
            <!-- うまくいかなかったときはメッセージと戻るボタンだけを出す -->
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php } else { ?>

            <!-- プランの概要(濃いカードで距離を大きく見せる) -->
            <div class="hero">
                <p class="label"><?php echo htmlspecialchars($place); ?> から</p>
                <div>
                    <p class="big"><?php echo round($km, 1); ?><small>km</small></p>
                    <p class="caption">
                        約<?php echo round($minutes); ?>分
                        <?php if ($kcal > 0) { ?>
                            ・約<?php echo round($kcal); ?>kcal
                        <?php } ?>
                        ・<?php echo count($plan); ?>曲
                    </p>
                </div>
            </div>

            <!-- 区間ごとの曲 -->
            <!-- iTunes から来た文字も外から来た文字なので htmlspecialchars を通す -->
            <h2><?php echo htmlspecialchars($artist); ?> の曲が流れます</h2>
            <ol class="list">
                <?php foreach ($plan as $item) { ?>
                    <li>
                        <img src="<?php echo htmlspecialchars($item["artwork"]); ?>" alt="">
                        <div class="body">
                            <p class="title"><?php echo htmlspecialchars($item["song"]); ?></p>
                            <p class="meta">
                                <?php echo $item["start_km"]; ?>〜<?php echo $item["end_km"]; ?>km
                                <!-- レア度:★の数 + 残りを薄い★で出す(★★☆☆☆ のような見た目) -->
                                <span class="rate"><?php echo str_repeat("★", $item["rarity"]); ?><span class="off"><?php echo str_repeat("★", 5 - $item["rarity"]); ?></span></span>
                            </p>
                        </div>
                        <!-- 30秒の試聴 -->
                        <!-- audio は画面に出さずに丸いボタンで再生と停止をする(下の JavaScript) -->
                        <!-- preload="none" は再生ボタンを押すまで音を読み込まない -->
                        <!-- type="button" はフォームを送信しない普通のボタン -->
                        <!-- aria-label は読み上げソフトに伝えるボタンの名前 -->
                        <button type="button" class="play" aria-label="試聴">▶</button>
                        <audio preload="none" src="<?php echo htmlspecialchars($item["preview"]); ?>"></audio>
                    </li>
                <?php } ?>
            </ol>
        <?php } ?>

        <div class="button-row">
            <!-- 「条件を変える」:入力した値を hidden で start.php に送り返す -->
            <!-- start.php はその値を入力欄に入れておくので入力が残ったまま戻れる -->
            <form action="start.php" method="post">
                <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
                <input type="hidden" name="lat" value="<?php echo htmlspecialchars($lat); ?>">
                <input type="hidden" name="lng" value="<?php echo htmlspecialchars($lng); ?>">
                <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode); ?>">
                <input type="hidden" name="km" value="<?php echo htmlspecialchars($km_input); ?>">
                <input type="hidden" name="kcal" value="<?php echo htmlspecialchars($kcal_input); ?>">
                <input type="hidden" name="weight" value="<?php echo htmlspecialchars($weight); ?>">
                <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist_input); ?>">
                <button type="submit" class="button-sub">条件を変える</button>
            </form>

            <?php if ($error == "") { ?>
                <!-- 歩き終わったらまとめ画面へ -->
                <!-- 入力内容とプランを hidden で一緒に送る -->
                <form action="summary.php" method="post">
                    <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
                    <input type="hidden" name="km" value="<?php echo round($km, 2); ?>">
                    <input type="hidden" name="kcal" value="<?php echo round($kcal); ?>">
                    <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist); ?>">
                    <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan_json); ?>">
                    <button type="submit">歩き終わった</button>
                </form>
            <?php } ?>
        </div>
    </main>

    <script>
        // 試聴ボタン
        // 押すとその曲を再生し、ほかの曲は止める
        // もう一度押すと止める
        const buttons = document.querySelectorAll(".play");
        buttons.forEach((button) => {
            // ボタンのすぐ後ろにある audio がその曲の音
            const audio = button.nextElementSibling;

            button.addEventListener("click", () => {
                if (audio.paused) {
                    // ほかに鳴っている曲を止める
                    document.querySelectorAll("audio").forEach((other) => other.pause());
                    audio.play();
                } else {
                    audio.pause();
                }
            });

            // 再生中は ❚❚ で黒いボタン、止まったら ▶ で薄いグレーのボタンにする
            // classList.add / remove はクラスを付けたり外したりする
            audio.addEventListener("play", () => {
                button.textContent = "❚❚";
                button.classList.add("is-playing");
            });
            const stop = () => {
                button.textContent = "▶";
                button.classList.remove("is-playing");
            };
            audio.addEventListener("pause", stop);
            audio.addEventListener("ended", stop);
        });
    </script>
</body>
</html>
