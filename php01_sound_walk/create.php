<?php

// 【確認用】フォームから届いたデータを全部表示
// 確かめたいときだけ // を外す
//var_dump($_POST);

// POSTで送信されたデータを取得
// $_POST["〇〇"] の 〇〇 は index.php の入力欄の name と同じ名前にする
$place = $_POST["place"];     // 場所
$song = $_POST["song"];       // 曲名
$artist = $_POST["artist"];   // アーティスト名
$rate = $_POST["rate"];       // レア度(1〜5の数字)
$comment = $_POST["comment"]; // コメント
// 今日の日付を「2026-12-16」の形で作る
// 入力欄はなく保存するときに自動で入れる
$date = date('Y-m-d');

// 保存する1行を作る
// 順番は「日付|場所|曲名|アーティスト|レア度|コメント」
// 曲名にスペースが入ることがあるので | で区切る
// 最後の \n は改行
// これがないと次の記録が同じ行の続きに書かれてしまう
$write_data = "{$date}|{$place}|{$song}|{$artist}|{$rate}|{$comment}\n";

// 【確認用】作った1行を表示してここで止める
// 確かめたいときだけ // を外す
//var_dump($write_data);
//exit();

// 保存先のファイルを開く
// "a" は後ろに書き足すモード(ファイルがなければ作られる)
$file = fopen("data/walk.txt", "a");
// 書き込んでいる間にほかの人が同時に書き込まないように鍵をかける
flock($file, LOCK_EX);
// 作った1行を書き込む
fwrite($file, $write_data);
// 鍵を外してファイルを閉じる
flock($file, LOCK_UN);
fclose($file);

// 保存できたらタイムライン(一覧画面)に移動する
header("Location: song-list.php");
// 移動したあとの処理が動かないようにここで止める
// header とセットで書く
exit();
