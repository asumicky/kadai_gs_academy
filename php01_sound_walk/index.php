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
    <!-- タイムライン(一覧画面)へのリンク -->
    <a href="song-list.php">登録曲一覧</a>
        <!-- 入力した内容を search.php(検索結果の画面)に送るフォーム -->
        <!-- 曲名・アーティスト・レア度は入力しない -->
        <!-- search.php で iTunes から曲を探して選ぶ -->
        <!-- レア度は自動で決まる -->
        <!-- action は送り先 -->
        <!-- method="post" は送り方 -->
        <!-- post で送ると search.php で $_POST として受け取れる -->
        <form action="search.php" method="post">
            <!-- label の for と input の id を同じにすると、項目名をクリックしても入力欄が選べる -->
            <!-- name は search.php で受け取るときの名前 -->
            <!-- required を付けると空のまま送れない -->
            <label for="place">場所</label>
            <input type="text" name="place" id="place" placeholder="場所を入力してください" required>
            <!-- iTunes で検索する言葉(曲名でもアーティスト名でもよい) -->
            <label for="keyword">曲名・アーティスト名</label>
            <input type="text" name="keyword" id="keyword" placeholder="曲名やアーティスト名で探す" required>
            <!-- コメントは複数行で書ける textarea -->
            <!-- 今は改行を入れずに書く(改行が入ると保存する1行が崩れるため) -->
            <label for="comment">コメント</label>
            <textarea name="comment" id="comment" placeholder="コメントを入力してください"></textarea>
            <!-- 押すとフォームの中身が search.php に送られ、検索結果の画面に進む -->
            <button type="submit">曲を探す</button>
        </form>
</body>
</html>
