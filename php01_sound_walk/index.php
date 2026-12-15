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
        <!-- 入力した内容を create.php に送るフォーム -->
        <!-- action は送り先、method="post" は送り方。post で送ると create.php で $_POST として受け取れる -->
        <form action="create.php" method="post">
            <!-- label の for と input の id を同じにすると、項目名をクリックしても入力欄が選べる -->
            <!-- name は create.php で受け取るときの名前。required を付けると空のまま送れない -->
            <label for="place">場所</label>
            <input type="text" name="place" id="place" placeholder="場所を入力してください" required>
            <label for="song">曲名</label>
            <input type="text" name="song" id="song" placeholder="曲名を入力してください" required>
            <label for="artist">アーティスト名</label>
            <input type="text" name="artist" id="artist" placeholder="アーティスト名を入力してください" required>
            <!-- レア度のラジオボタン。fieldset で5つをまとめ、legend でグループの見出しを付ける -->
            <!-- name を全部 rate にそろえると、1つしか選べなくなる。送られるのは選んだボタンの value(1〜5の数字) -->
            <!-- checked が付いたボタンは、最初から選ばれた状態になる -->
            <fieldset>
                <legend>レア度</legend>
                <input type="radio" name="rate" id="rate1" value="1" checked>
                <label for="rate1">★</label>
                <input type="radio" name="rate" id="rate2" value="2">
                <label for="rate2">★★</label>
                <input type="radio" name="rate" id="rate3" value="3">
                <label for="rate3">★★★</label>
                <input type="radio" name="rate" id="rate4" value="4">
                <label for="rate4">★★★★</label>
                <input type="radio" name="rate" id="rate5" value="5">
                <label for="rate5">★★★★★</label>
            </fieldset>
            <!-- コメントは複数行で書ける textarea。今は改行を入れないで書く(保存の1行が崩れるため) -->
            <label for="comment">コメント</label>
            <textarea name="comment" id="comment" placeholder="コメントを入力してください"></textarea>
            <!-- 押すと、フォームの中身が create.php に送られる -->
            <button type="submit">送信</button>
        </form>
</body>
</html>
