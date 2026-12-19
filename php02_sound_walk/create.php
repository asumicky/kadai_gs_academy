<?php

// 【確認用】フォームから届いたデータを全部表示
// 確かめたいときだけ // を外す
//var_dump($_POST);

// ① summary.php から届いた値を受け取る
// $_POST["〇〇"] の 〇〇 は summary.php の入力欄の name と同じ名前にする
// DB はカラムごとに分けて保存するので、| や改行が入っていても崩れない(walk.txt のときの clean() はいらない)
$place = $_POST["place"];        // 出発地点
$km = (float)$_POST["km"];       // 歩いた距離(数字にする)
$kcal = (int)$_POST["kcal"];     // 消費カロリー(数字にする)
$artist = $_POST["artist"];      // アーティスト
$comment = $_POST["comment"];    // コメント(空でもよい)
$plan_json = $_POST["plan"];     // 区間ごとの曲(JSONの文字列)
$route_json = $_POST["route"];   // 歩いた道の形(JSONの文字列)

// プランと道が正しい JSON でなければ保存しないで入力画面に戻す
// 中身が空のとき(曲や道が1つもないとき)も保存しない
$plan_check = json_decode($plan_json, true);
$route_check = json_decode($route_json, true);
if (!is_array($plan_check) || !is_array($route_check) || count($plan_check) == 0 || count($route_check) == 0) {
  header("Location: start.php");
  exit();
}

// ② 写真を保存する
// 送られてきた写真は $_FILES["photos"] に入っている(name="photos[]" なので何枚分も配列で届く)
// 写真は data/photos フォルダに保存し、記録にはファイル名だけを書く
$photos = [];
if (isset($_FILES["photos"]["name"]) && is_array($_FILES["photos"]["name"])) {
  // 保存先のフォルダがなければ作る
  // chmod 0777 は、Apache 以外(自分の Mac のユーザーなど)からも写真を消したり入れかえたりできるようにする設定
  if (!is_dir("data/photos")) {
    mkdir("data/photos");
    chmod("data/photos", 0777);
  }
  // 写真として受け付ける種類と、ファイル名の最後に付ける拡張子
  $types = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp", "image/gif" => "gif"];

  foreach ($_FILES["photos"]["tmp_name"] as $n => $tmp) {
    // 6枚まで
    if (count($photos) >= 6) {
      break;
    }
    // うまく届かなかったファイルは飛ばす(UPLOAD_ERR_OK は「問題なし」という意味)
    if ($_FILES["photos"]["error"][$n] != UPLOAD_ERR_OK) {
      continue;
    }
    // 10MB より大きいファイルは飛ばす
    if ($_FILES["photos"]["size"][$n] > 10 * 1024 * 1024) {
      continue;
    }
    // ファイルの中身を調べて、本当に写真かどうかを確かめる
    // (ファイル名の .jpg などはいくらでも偽れるので中身で見る)
    $type = mime_content_type($tmp);
    if (!isset($types[$type])) {
      continue;
    }
    // ほかの写真と名前がかぶらないように、ランダムな文字でファイル名を作る
    // random_bytes(8) はランダムな8バイト / bin2hex はそれを 0〜9 と a〜f の文字にする
    $file_name = bin2hex(random_bytes(8)) . "." . $types[$type];
    // move_uploaded_file は、届いたファイルを一時置き場から保存先に移す
    if (move_uploaded_file($tmp, "data/photos/" . $file_name)) {
      $photos[] = $file_name;
    }
  }
}
$photos_json = json_encode($photos);

// ③ DB に接続する
// 接続に必要な情報($dbn・$user・$pwd)は config.php に書いてあるので読み込む
// config.php は GitHub に上げないファイル(見本は config.sample.php)
include("config.php");
try {
  $pdo = new PDO($dbn, $user, $pwd);
} catch (PDOException $e) {
  echo json_encode(["db error" => "{$e->getMessage()}"]);
  exit();
}

// ④ 保存する SQL を作る
// カラムの並びと VALUES の並びをそろえる
// id は自動で番号が付くので NULL、日時は now() で今の日時を入れる
// 入力された値は直接書かずに :place のようなバインド変数にする(SQL インジェクション対策)
$sql = 'INSERT INTO walk_table(id, place, km, kcal, artist, comment, route, photos, plan, created_at, updated_at)
        VALUES(NULL, :place, :km, :kcal, :artist, :comment, :route, :photos, :plan, now(), now())';

$stmt = $pdo->prepare($sql);

// バインド変数に値を入れる
// 文字は PDO::PARAM_STR、整数は PDO::PARAM_INT
// km は小数なので文字として渡す(MySQL が数に直してくれる)
// 道・写真・曲のプランは JSON の文字列なので PDO::PARAM_STR
$stmt->bindValue(':place', $place, PDO::PARAM_STR);
$stmt->bindValue(':km', $km, PDO::PARAM_STR);
$stmt->bindValue(':kcal', $kcal, PDO::PARAM_INT);
$stmt->bindValue(':artist', $artist, PDO::PARAM_STR);
$stmt->bindValue(':comment', $comment, PDO::PARAM_STR);
$stmt->bindValue(':route', $route_json, PDO::PARAM_STR);
$stmt->bindValue(':photos', $photos_json, PDO::PARAM_STR);
$stmt->bindValue(':plan', $plan_json, PDO::PARAM_STR);

// ⑤ SQL を実行して DB に保存する
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// 保存できたら散歩の記録(一覧画面)に移動する
header("Location: song-list.php");
// 移動したあとの処理が動かないようにここで止める
// header とセットで書く
exit();
