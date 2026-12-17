<?php

// ① index.php から届いた値を受け取る
// $_POST["〇〇"] の 〇〇 は index.php の入力欄の name と同じ名前にする
$place = $_POST["place"];     // 場所(ステップ4で選んだ曲と一緒に create.php へ送る)
$keyword = $_POST["keyword"]; // 検索ワード(曲名でもアーティスト名でもよい)
$comment = $_POST["comment"]; // コメント(ステップ4で選んだ曲と一緒に create.php へ送る)

// ② 検索ワードをURLに入れられる形に変える
// 日本語やスペースはそのままURLに入れられないので、urlencode で「%E5%A4%9C…」のような形にする
// B-Sides で使った encodeURIComponent(JavaScript)の PHP 版
$keyword_url = urlencode($keyword);

// ③ iTunes の検索URLを作る
// entity=song:曲だけを探す
// limit=25:最大25曲(5曲ごとに★を1つ増やしてレア度を決めるため)
// country=JP:日本の iTunes で探す
$url = "https://itunes.apple.com/search?term={$keyword_url}&entity=song&limit=25&country=JP";

// ④ iTunes にアクセスして結果を受け取る
// file_get_contents はURLを渡すとそのページの中身を読んでくる
// ここではまだ、ただの長い文字列
$json = file_get_contents($url);

// ⑤ 受け取った文字列(JSON)を PHP の配列に変える
// 2つ目の true を付けると $itunes["results"] のように [" "] で取り出せる配列になる
$itunes = json_decode($json, true);

// ⑥ 【確認用】中身を見る
// 確かめたいときだけ // を外す
// 見つかった曲の数
// int(25) のように数字が出れば iTunes とつながっている
//var_dump($itunes["resultCount"]);
// 1曲目の中身
// trackName:曲名 / artistName:アーティスト / artworkUrl100:ジャケ写 / previewUrl:試聴
//var_dump($itunes["results"][0]);

// ⑦ 画面に表示するHTMLをためておく変数(最初は空)
$str = "";

// ⑧ 25曲を1曲ずつ取り出して <li> にして $str に足していく
// foreach は配列の中身を1つずつ取り出してくり返す命令
// while と fgets でファイルを1行ずつ読むのと同じ考え方
// $itunes["results"](25曲分の配列)から1曲ずつ取り出して $track に入れる
foreach ($itunes["results"] as $track) {
  // $track["trackName"]:曲名 / $track["artistName"]:アーティスト名
  // iTunes から来た文字も「外から来た文字」なので htmlspecialchars を通してから表示する
  $str .= "<li>" . htmlspecialchars($track["trackName"]) . " / " . htmlspecialchars($track["artistName"]) . "</li>";
}

// ⑨ 見つからなかったとき(0曲)はリストの代わりにお知らせを出す
if ($itunes["resultCount"] == 0) {
  $str = "<li>曲が見つかりませんでした。別の言葉で探してみてください。</li>";
}

?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <link rel="stylesheet" href="css/style.css">
    <title>Sound Walk</title>
</head>
<body>
    <!-- 検索した言葉を見出しに出す -->
    <!-- 入力された文字なので htmlspecialchars を通す -->
    <h1>「<?php echo htmlspecialchars($keyword); ?>」の検索結果</h1>

    <!-- 上のPHPで作った <li> の並びをここにまとめて表示する -->
    <ul>
        <?php echo $str; ?>
    </ul>

    <!-- 記録画面(入力フォーム)に戻るリンク -->
    <a href="index.php">記録画面に戻る</a>
</body>
</html>
