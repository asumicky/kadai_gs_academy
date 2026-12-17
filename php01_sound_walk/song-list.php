<?php
// 画面に表示するHTMLをためておく変数(最初は空)
$str = "";

// 保存した散歩の記録を開く("r" は読むだけのモード)
$file = fopen("data/walk.txt", "r");
// 読んでいる間にほかの人が書き込まないように鍵をかける
flock($file, LOCK_EX);

// fgets で1行ずつ読む
// 読む行がなくなったらくり返しが終わる
while ($line = fgets($file)) {
  // 1行を | のところで切り分けて配列にする
  // [0]日付 [1]場所 [2]曲名 [3]アーティスト [4]レア度 [5]コメント
  $data = explode("|", $line);
  // 【確認用】切り分けた中身を表示する
  // 6つに分かれているのを確かめたら行の先頭に // を付ける
  //var_dump($data);

  // 1件の記録を1枚のカード(<li>)にする
  // .= で上から順に $str に付け足していく
  // 中身はそれぞれ htmlspecialchars で < や > などを文字に変えてから入れる
  // タグを入力されてもHTMLのタグとして働かないようにするため
  // class はあとでCSSで見た目を整えるための名前
  $str .= "<li>";                                                              // カードの始まり
  $str .= "<p class=\"date\">" . htmlspecialchars($data[0]) . "</p>";          // 日付
  $str .= "<p class=\"place\">" . htmlspecialchars($data[1]) . "</p>";         // 場所
  $str .= "<p class=\"song\">" . htmlspecialchars($data[2]) . "</p>";          // 曲名
  $str .= "<p class=\"artist\">" . htmlspecialchars($data[3]) . "</p>";        // アーティスト
  $str .= "<p class=\"rate\">" . str_repeat("★", $data[4]) . "</p>";          // レア度:str_repeat で ★ をレア度の数だけくり返す(3 → ★★★)
  $str .= "<p class=\"comment\">" . htmlspecialchars($data[5]) . "</p>";       // コメント
  $str .= "</li>";                                                             // カードの終わり
}

// 鍵を外してファイルを閉じる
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

    <!-- 上のPHPで作った <li> の並びをここにまとめて表示する -->
    <ul>
        <?php echo $str; ?>
    </ul>
</body>
</html>