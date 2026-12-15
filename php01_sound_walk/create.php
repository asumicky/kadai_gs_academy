<?php

//var_dump($_POST);

// POSTで送信されたデータを取得
$place = $_POST["place"];
$song = $_POST["song"];
$artist = $_POST["artist"];
$rate = $_POST["rate"];
$comment = $_POST["comment"];
$date = date('Y-m-d');

$write_data = "{$date}|{$place}|{$song}|{$artist}|{$rate}|{$comment}\n";

//var_dump($write_data);
//exit();

$file = fopen("data/walk.txt", "a");
flock($file, LOCK_EX);
fwrite($file, $write_data);
flock($file, LOCK_UN);
fclose($file);

header("Location: song-list.php");
exit();