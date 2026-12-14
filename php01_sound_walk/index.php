<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Sound Walk</title>
</head>
<body>
    <a href="song-list.php">登録曲一覧</a>
        <form action="create.php" method="post">
            <label for="place">場所</label>
            <input type="text" name="place" id="place" placeholder="場所を入力してください" required>
            <label for="song">曲名</label>
            <input type="text" name="song" id="song" placeholder="曲名を入力してください" required>
            <label for="artist">アーティスト名</label>
            <input type="text" name="artist" id="artist" placeholder="アーティスト名を入力してください" required>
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
            <label for="comment">コメント</label>
            <textarea name="comment" id="comment" placeholder="コメントを入力してください"></textarea>
            <button type="submit">送信</button>
        </form>
</body>
</html>