<?php
// 画面に表示するHTMLをためておく変数(最初は空)
$str = "";

// 保存した散歩の記録を開く("r" は読むだけのモード)
$file = fopen("data/walk.txt", "r");
// 読んでいる間に、ほかの人が書き込まないように鍵をかける
flock($file, LOCK_EX);

// fgets で1行ずつ読む。読む行がなくなったらくり返しが終わる
while ($line = fgets($file)) {
  // htmlspecialchars で < や > などを文字に変えてから、<li> に入れて $str に足していく
  // (入力された文字がHTMLとして動かないようにするため)
  $str .= "<li>" . htmlspecialchars($line) . "</li>";
}

// 鍵を外して、ファイルを閉じる
flock($file, LOCK_UN);
fclose($file);

?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sound Walk</title>
</head>
<body>
    <h1>Sound Walk</h1>
    <!-- 記録画面(入力フォーム)に戻るリンク -->
    <a href="index.php">記録する</a>

    <!-- 上のPHPで作った <li> の並びを、ここにまとめて表示する -->
    <ul>
        <?php echo $str; ?>
    </ul>
</body>
</html>