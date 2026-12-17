<?php

// 【確認用】フォームから届いたデータを全部表示
// 確かめたいときだけ // を外す
//var_dump($_POST);

// 保存する1行が崩れないように | と改行をスペースに変える関数
// str_replace(探す文字, 置きかえる文字, 元の文字列)
function clean($text) {
  return str_replace(["|", "\r\n", "\r", "\n"], " ", $text);
}

// ① summary.php から届いた値を受け取る
// $_POST["〇〇"] の 〇〇 は summary.php の入力欄の name と同じ名前にする
$place = clean($_POST["place"]);     // 出発地点
$km = (float)$_POST["km"];           // 歩いた距離(数字にする)
$kcal = (int)$_POST["kcal"];         // 消費カロリー(数字にする)
$artist = clean($_POST["artist"]);   // アーティスト
$comment = clean($_POST["comment"]); // コメント(空でもよい)
$plan_json = $_POST["plan"];         // 区間ごとの曲(JSONの文字列)
$route_json = clean($_POST["route"]); // 歩いた道の形(JSONの文字列)

// プランと道が正しい JSON でなければ保存しないで入力画面に戻す
// 中身が空のとき(曲や道が1つもないとき)も保存しない
$plan_check = json_decode($plan_json, true);
$route_check = json_decode($route_json, true);
if (!is_array($plan_check) || !is_array($route_check) || count($plan_check) == 0 || count($route_check) == 0) {
  header("Location: start.php");
  exit();
}

// 今日の日付を「2026-12-18」の形で作る
$date = date('Y-m-d');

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

// ③ 保存する1行を作る
// 順番は「日付|出発地点|距離|kcal|アーティスト|コメント|道(JSON)|写真(JSON)|曲のプラン(JSON)」
// 道と写真のファイル名には | は入らない
// 曲名に | が入っていても崩れないように曲のプランは一番最後に置く
// (読むときに explode の3つ目の引数で「9つまでに分ける」と決めると最後の列は切られない)
$write_data = "{$date}|{$place}|{$km}|{$kcal}|{$artist}|{$comment}|{$route_json}|{$photos_json}|{$plan_json}\n";

// 【確認用】作った1行を表示してここで止める
// 確かめたいときだけ // を外す
//var_dump($write_data);
//exit();

// ④ 保存先のファイルを開く
// "a" は後ろに書き足すモード(ファイルがなければ作られる)
$file = fopen("data/walk.txt", "a");
// 書き込んでいる間にほかの人が同時に書き込まないように鍵をかける
flock($file, LOCK_EX);
// 作った1行を書き込む
fwrite($file, $write_data);
// 鍵を外してファイルを閉じる
flock($file, LOCK_UN);
fclose($file);

// 保存できたら散歩の記録(一覧画面)に移動する
header("Location: song-list.php");
// 移動したあとの処理が動かないようにここで止める
// header とセットで書く
exit();
