<?php
// 1回の散歩を1枚のカードにして、ここにためていく
$cards = [];

// ① DB に接続する
// 接続に必要な情報($dbn・$user・$pwd)は config.php に書いてあるので読み込む
include("config.php");
try {
  $pdo = new PDO($dbn, $user, $pwd);
} catch (PDOException $e) {
  echo json_encode(["db error" => "{$e->getMessage()}"]);
  exit();
}

// ② 散歩の記録を取り出す SQL を作る
// WHERE deleted_at IS NULL で、ゴミ箱に入れた記録を出さない
// ORDER BY created_at DESC で保存した日時の新しい順に並べる(DESC は大きい順)
$sql = 'SELECT * FROM walk_table WHERE deleted_at IS NULL ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);

// ③ SQL を実行する
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ④ 取り出した記録を配列にする
// PDO::FETCH_ASSOC で、$record["place"] のようにカラム名で値を取り出せる形になる
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
// 【確認用】取り出した中身を表示する
//var_dump($result);

// ⑤ 1件ずつカードにする
foreach ($result as $record) {
  // 曲のプランの JSON を配列に戻す
  $plan = json_decode($record["plan"], true);
  if (!is_array($plan)) {
    $plan = [];
  }

  // 1回の散歩を1つの <li> にする
  // 中身はそれぞれ htmlspecialchars で < や > などを文字に変えてから入れる
  $card = "<li class=\"walk\">";
  // 上の段:左に日付・出発地点・アーティスト、右に距離
  $card .= "<div class=\"walk-head\">";
  $card .= "<div>";
  $card .= "<p class=\"date\">" . htmlspecialchars(date("Y-m-d", strtotime($record["created_at"]))) . "</p>";
  // 出発地点
  // $record["place"] で出発地点を取り出し、htmlspecialchars で < や > を文字に変えてから入れる
  // (<script> のような文字が入っていてもプログラムとして動かないようにするため)
  // \" は文字の中で " を使うための書き方 / $card .= は $card の後ろに足す
  $card .= "<p class=\"place\">" . htmlspecialchars($record["place"]) . " から</p>";

  // アーティストとカロリー(カロリーは計算できたときだけ)
  // すぐ $card に足さずに $info に入れておき、カロリーがあれば後ろにつなげる
  $info = htmlspecialchars($record["artist"]);
  // (int) で整数にする(DB からは "120" のような文字で届くので、数として比べるため)
  // 体重を入れずにカロリーを計算できなかったときは 0 なので出さない
  if ((int)$record["kcal"] > 0) {
    $info .= " ・約" . (int)$record["kcal"] . "kcal";
  }
  $card .= "<p class=\"info\">" . $info . "</p>";
  $card .= "</div>";

  // 距離
  // (float) で小数の数にして、round(数, 1) で小数第1位までに丸める(2.65 → 2.7)
  // 数にしてあるので < などが入る心配がなく、htmlspecialchars はいらない
  $card .= "<p class=\"km\">" . round((float)$record["km"], 1) . "<small>km</small></p>";
  $card .= "</div>";

  // ===== 思い出の表示 =====
  // 写真の上に半透明の黒を重ね、その上に歩いた道の形を白い線で描く
  // ▶ を押すと、その日に流れた曲が順番に流れ、写真が切りかわり、道の今の区間が光る(下の JavaScript)
  // 道・距離・曲を data-〇〇 に入れておき JavaScript で読む
  $songs = [];
  foreach ($plan as $item) {
    $songs[] = [
      "song" => $item["song"],
      "preview" => $item["preview"],
      "start_km" => $item["start_km"],
      "end_km" => $item["end_km"],
    ];
  }
  // data-〇〇 は HTML の部品に好きなデータをしまっておける属性
  // data-route には道の点の並び(JSON の文字)を入れる
  // JSON の中の " で属性が途中で切れないように、htmlspecialchars で &quot; に変える
  $card .= "<div class=\"memory\" data-route=\"" . htmlspecialchars($record["route"]) . "\" data-km=\"" . (float)$record["km"] . "\" data-songs=\"" . htmlspecialchars(json_encode($songs, JSON_UNESCAPED_UNICODE)) . "\">";

  // 写真(重ねて置き、表示する1枚にだけ is-shown を付ける)
  // $record["photos"] には ["a1b2c3.jpg","d4e5f6.jpg"] のような写真のファイル名の並びが JSON の文字で入っている
  // json_decode で PHP の配列に戻すと、下の foreach で1枚ずつ <img> にできる
  $photos = json_decode($record["photos"], true);
  if (is_array($photos)) {
    foreach ($photos as $n => $photo) {
      // basename でファイル名だけにする(フォルダをさかのぼる ../ などを入れられても安全にする)
      // loading="lazy" は画面に近づいてから写真を読み込む(ページを早く出すため)
      $shown = "";
      if ($n == 0) {
        $shown = " is-shown";
      }
      $card .= "<img class=\"memory-photo" . $shown . "\" src=\"data/photos/" . htmlspecialchars(basename($photo)) . "\" alt=\"\" loading=\"lazy\">";
    }
  }
  // 半透明の黒
  $card .= "<div class=\"memory-shade\"></div>";
  // 道の形を描く場所(svg は線や図形を描ける部品)
  $card .= "<svg class=\"memory-route\" viewBox=\"0 0 300 200\"></svg>";
  // 今流れている曲名と再生ボタン
  $card .= "<p class=\"memory-now\"></p>";
  // ▶ の文字はスマホで絵文字になるので、散歩中の画面と同じ svg の絵を使う
  // 再生と一時停止の2つの絵を入れておき、使わない方に is-hidden を付けて隠す
  $card .= "<button type=\"button\" class=\"memory-play\" aria-label=\"思い出を再生\">";
  $card .= "<svg viewBox=\"0 0 24 24\" width=\"18\" height=\"18\" class=\"icon-play\"><path d=\"M8 5v14l11-7z\" fill=\"currentColor\"/></svg>";
  $card .= "<svg viewBox=\"0 0 24 24\" width=\"18\" height=\"18\" class=\"icon-pause is-hidden\"><path d=\"M7 5h4v14H7zM13 5h4v14h-4z\" fill=\"currentColor\"/></svg>";
  $card .= "</button>";
  $card .= "</div>";

  // コメントは書いてあるときだけ出す
  // nl2br は改行を <br> に変える(htmlspecialchars の外側に書く。逆だと <br> が文字として出てしまう)
  if ($record["comment"] != "") {
    $card .= "<p class=\"comment\">" . nl2br(htmlspecialchars($record["comment"])) . "</p>";
  }

  // 区間ごとの曲の一覧
  // 記録が増えると縦に長くなるので、details で最初はたたんでおく(押すと開く)
  $card .= "<details>";
  $card .= "<summary>流れた曲 " . count($plan) . "曲</summary>";
  $card .= "<ol class=\"list\">";
  foreach ($plan as $item) {
    $rarity = (int)$item["rarity"];
    $card .= "<li>";
    $card .= "<div class=\"body\">";
    $card .= "<p class=\"title\">" . htmlspecialchars($item["song"]) . "</p>";
    // レア度:str_repeat で ★ をレア度の数だけくり返す(3 → ★★★)
    // 残りは薄い★にする
    $card .= "<p class=\"meta\">" . htmlspecialchars($item["start_km"]) . "km〜 ";
    $card .= "<span class=\"rate\">" . str_repeat("★", $rarity) . "<span class=\"off\">" . str_repeat("★", 5 - $rarity) . "</span></span></p>";
    $card .= "</div>";
    $card .= "</li>";
  }
  $card .= "</ol>";
  $card .= "</details>";

  // 編集と削除のリンク
  // ?id= のあとに記録の id を付けて、どの記録かを次のページに伝える(GET)
  // (int) で数字にしてから入れる
  $card .= "<p class=\"walk-actions\">";
  $card .= "<a href=\"walk_edit.php?id=" . (int)$record["id"] . "\">編集</a>";
  // 削除はゴミ箱に入れるだけ(ゴミ箱の画面から元に戻せる)
  // 押し間違いに気づけるよう confirm で確認する(「キャンセル」なら false になり、移動しない)
  $card .= "<a href=\"walk_delete.php?id=" . (int)$record["id"] . "\" class=\"delete\" onclick=\"return confirm('この散歩の記録をゴミ箱に入れますか?ゴミ箱から元に戻せます')\">削除</a>";
  $card .= "</p>";

  $card .= "</li>";

  $cards[] = $card;
}

// implode で配列をつないで1つの文字列にする
// 新しい順は SQL の ORDER BY で並べてあるので、array_reverse はいらない
$str = implode("", $cards);

// まだ記録がないとき
if ($str == "") {
  $str = "<li class=\"walk info\">まだ散歩の記録がありません</li>";
}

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
    <title>散歩の記録 | Sound Walk</title>
</head>
<body>
    <main>
        <h1>散歩の記録</h1>
        <!-- 新しく散歩を始めるリンク -->
        <a class="button" href="start.php">散歩に出かける</a>
        <h2>これまでの散歩</h2>

        <!-- 上のPHPで作った記録の並びをここにまとめて表示する -->
        <ul class="walk-list">
            <?php echo $str; ?>
        </ul>

        <a class="sub-link" href="trash.php">ゴミ箱を見る</a>
        <a class="sub-link" href="index.php">使い方を見る</a>
    </main>

    <!-- 思い出の曲を鳴らす audio(画面には出さない / ページで1つだけ使う) -->
    <audio id="audio"></audio>

    <script>
        const audio = document.querySelector("#audio");
        let playing = null;   // 今再生している思い出(なければ null)

        // 2つの地点の間の距離(km)を緯度と経度から計算する
        function distance(a, b) {
            const toRad = (d) => d * Math.PI / 180;
            const dLat = toRad(b[0] - a[0]);
            const dLng = toRad(b[1] - a[1]);
            const h = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(a[0])) * Math.cos(toRad(b[0])) * Math.sin(dLng / 2) ** 2;
            return 2 * 6371 * Math.asin(Math.sqrt(h));
        }

        // svg の中に線を1本作る
        // createElementNS は svg 用の部品を作る書き方
        function makeLine(svg, className) {
            const line = document.createElementNS("http://www.w3.org/2000/svg", "polyline");
            line.setAttribute("class", className);
            svg.appendChild(line);
            return line;
        }

        // ===== 思い出ごとの準備 =====
        // memories に、思い出ごとの部品と情報をためておく
        const memories = [];
        document.querySelectorAll(".memory").forEach((box) => {
            const points = JSON.parse(box.dataset.route);
            const songs = JSON.parse(box.dataset.songs);
            const totalKm = Number(box.dataset.km);
            const svg = box.querySelector(".memory-route");

            // 道の点を svg の中の位置(横300 × 縦200)に直す
            // 一番北・南・東・西の点を探して、道全体が枠に収まるように拡大する
            const lats = points.map((p) => p[0]);
            const lngs = points.map((p) => p[1]);
            const minLat = Math.min(...lats), maxLat = Math.max(...lats);
            const minLng = Math.min(...lngs), maxLng = Math.max(...lngs);
            // 経度1度の長さは緯度によって短くなるので、その分を縮める
            const shrink = Math.cos((minLat + maxLat) / 2 * Math.PI / 180);
            const w = (maxLng - minLng) * shrink || 0.0001;
            const h = (maxLat - minLat) || 0.0001;
            const scale = Math.min(260 / w, 160 / h);  // 上下左右に20pxずつ余白を残す
            const xy = points.map((p) => {
                const x = 150 + ((p[1] - minLng) * shrink - w / 2) * scale;
                const y = 100 - ((p[0] - minLat) - h / 2) * scale;  // 北が上なので引く
                return x.toFixed(1) + "," + y.toFixed(1);
            });

            // 道全体(薄い白)と今の曲の区間(白)の2本の線を描く
            makeLine(svg, "route-all").setAttribute("points", xy.join(" "));
            const part = makeLine(svg, "route-part");

            // 出発地点から各点までの距離をためておく(曲の区間を線にするため)
            const cum = [0];
            for (let k = 1; k < points.length; k++) {
                cum.push(cum[k - 1] + distance(points[k - 1], points[k]));
            }
            const ratio = totalKm / (cum[cum.length - 1] || 1);

            memories.push({
                box, songs, xy, part,
                cum: cum.map((c) => c * ratio),
                photos: box.querySelectorAll(".memory-photo"),
                now: box.querySelector(".memory-now"),
                button: box.querySelector(".memory-play"),
                song: 0, photo: 0, timer: null,
            });
        });

        // ===== 再生 =====
        // 思い出 m の n 曲目を流す
        function playSong(m, n) {
            m.song = n;
            const song = m.songs[n];
            audio.src = song.preview;
            audio.play();
            m.now.textContent = "♪ " + song.song;
            // その曲の区間だけを白い線にする
            const xy = m.xy.filter((p, k) => m.cum[k] >= song.start_km && m.cum[k] <= song.end_km);
            m.part.setAttribute("points", xy.join(" "));
        }

        // 流れているときは ❚❚、止まっているときは ▶ の絵にする
        // classList.toggle(クラス名, true なら付ける / false なら外す)
        function showPlaying(m, play) {
            m.button.querySelector(".icon-play").classList.toggle("is-hidden", play);
            m.button.querySelector(".icon-pause").classList.toggle("is-hidden", !play);
            m.button.setAttribute("aria-label", play ? "一時停止" : "思い出を再生");
        }

        // 思い出を止める
        function stop(m) {
            audio.pause();
            clearInterval(m.timer);   // 写真の切りかえを止める
            m.box.classList.remove("is-playing");
            showPlaying(m, false);
            playing = null;
        }

        // 思い出を流し始める
        function start(m) {
            // ほかの思い出が流れていたら止める
            if (playing) {
                stop(playing);
            }
            playing = m;
            m.box.classList.add("is-playing");
            showPlaying(m, true);
            playSong(m, m.song);
            // 写真が2枚以上あれば4秒ごとに次の写真にする
            if (m.photos.length > 1) {
                m.timer = setInterval(() => {
                    m.photos[m.photo].classList.remove("is-shown");
                    m.photo = (m.photo + 1) % m.photos.length;
                    m.photos[m.photo].classList.add("is-shown");
                }, 4000);
            }
        }

        // ▶ を押したら流す / 流れているときに押したら止める
        memories.forEach((m) => {
            m.button.addEventListener("click", () => {
                if (playing == m) {
                    stop(m);
                } else {
                    start(m);
                }
            });
        });

        // 1曲終わったら次の曲へ / 最後の曲が終わったら最初に戻して止める
        audio.addEventListener("ended", () => {
            if (!playing) {
                return;
            }
            const m = playing;
            if (m.song < m.songs.length - 1) {
                playSong(m, m.song + 1);
            } else {
                m.song = 0;
                m.part.setAttribute("points", "");
                m.now.textContent = "";
                stop(m);
            }
        });
    </script>
</body>
</html>
