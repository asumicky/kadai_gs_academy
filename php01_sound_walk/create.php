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
if (!is_array(json_decode($plan_json, true)) || !is_array(json_decode($route_json, true))) {
  header("Location: start.php");
  exit();
}

// 今日の日付を「2026-12-18」の形で作る
$date = date('Y-m-d');

// ② 保存する1行を作る
// 順番は「日付|出発地点|距離|kcal|アーティスト|コメント|道(JSON)|曲のプラン(JSON)」
// 道は数字だけなので | は入らない
// 曲名に | が入っていても崩れないように曲のプランは一番最後に置く
// (読むときに explode の3つ目の引数で「8つまでに分ける」と決めると最後の列は切られない)
$write_data = "{$date}|{$place}|{$km}|{$kcal}|{$artist}|{$comment}|{$route_json}|{$plan_json}\n";

// 【確認用】作った1行を表示してここで止める
// 確かめたいときだけ // を外す
//var_dump($write_data);
//exit();

// ③ 保存先のファイルを開く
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
