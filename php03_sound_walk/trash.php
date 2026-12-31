<?php
// ゴミ箱の画面
// 散歩の記録で「削除」を押した記録(deleted_at が入っているもの)を並べる
// ここから「元に戻す」か「完全に削除」を選べる
$cards = [];

// ① DB接続
include("functions.php");
$db = connect_to_db();

// ② ゴミ箱の記録を取り出す
// deleted_at IS NOT NULL は「deleted_at に日時が入っている記録」= ゴミ箱に入れた記録
// ORDER BY deleted_at DESC で、ゴミ箱に入れたのが新しい順に並べる
$sql = 'SELECT * FROM walk_table WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC';
$stmt = $db->prepare($sql);
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ③ 1件ずつカードにする(散歩の記録と同じ見た目を使う)
foreach ($result as $record) {
  $id = (int)$record["id"];
  $photos = json_decode($record["photos"], true);
  if (!is_array($photos)) {
    $photos = [];
  }

  $card = "<li class=\"walk\">";
  // 上の段:左に日付・出発地点・アーティスト、右に距離
  $card .= "<div class=\"walk-head\">";
  $card .= "<div>";
  $card .= "<p class=\"date\">" . htmlspecialchars(date("Y-m-d", strtotime($record["created_at"]))) . "</p>";
  $card .= "<p class=\"place\">" . htmlspecialchars($record["place"]) . " から</p>";
  $card .= "<p class=\"info\">" . htmlspecialchars($record["artist"]) . "</p>";
  $card .= "</div>";
  $card .= "<p class=\"km\">" . round((float)$record["km"], 1) . "<small>km</small></p>";
  $card .= "</div>";

  // ゴミ箱に入れた日時と写真の枚数(完全に削除すると写真も消えることがわかるように)
  $card .= "<p class=\"trash-note\">" . htmlspecialchars(date("Y-m-d H:i", strtotime($record["deleted_at"]))) . " にゴミ箱へ";
  if (count($photos) > 0) {
    $card .= " / 写真 " . count($photos) . "枚";
  }
  $card .= "</p>";

  // 元に戻すと完全に削除のリンク
  // 完全に削除は元に戻せないので confirm で確認する
  $card .= "<p class=\"walk-actions\">";
  $card .= "<a href=\"walk_restore.php?id=" . $id . "\">元に戻す</a>";
  $card .= "<a href=\"walk_destroy.php?id=" . $id . "\" class=\"delete\" onclick=\"return confirm('完全に削除しますか?写真も一緒に消えて、元に戻せません')\">完全に削除</a>";
  $card .= "</p>";
  $card .= "</li>";

  $cards[] = $card;
}

$str = implode("", $cards);

// ゴミ箱が空のとき
if ($str == "") {
  $str = "<li class=\"walk info\">ゴミ箱は空です</li>";
}

?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>ゴミ箱 | Sound Walk</title>
</head>
<body>
    <main>
        <h1>ゴミ箱</h1>
        <p class="help">散歩の記録で削除した記録です。元に戻すと、散歩の記録にまた表示されます。完全に削除すると、写真も一緒に消えて元に戻せません</p>

        <ul class="walk-list">
            <?php echo $str; ?>
        </ul>

        <a class="sub-link" href="song-list.php">散歩の記録に戻る</a>
    </main>
</body>
</html>
