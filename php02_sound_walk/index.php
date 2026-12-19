<!DOCTYPE html>
<html lang="ja">
<head>
    <!-- 文字コードを UTF-8 にする(日本語が文字化けしないように) -->
    <meta charset="UTF-8">
    <!-- スマホで見たときに画面の幅に合わせて表示する -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <link rel="stylesheet" href="css/style.css">
    <!-- ブラウザのタブに出る名前 -->
    <title>Sound Walk</title>
</head>
<body>
    <!-- 使い方の画面 -->
    <!-- 初めての人に使い方を見てもらってから準備の画面(start.php)に進んでもらう -->
    <main>
        <p class="app-name">Sound Walk</p>

        <!-- 濃いカードでアプリ名を大きく見せる -->
        <div class="hero">
            <p class="label">音楽と歩く散歩アプリ</p>
            <p class="big">Sound<br>Walk</p>
        </div>

        <!-- 使い方の手順 -->
        <!-- ol は番号付きの一覧で CSS で 01 02 … の番号を付けている -->
        <h2>使い方</h2>
        <ol class="list steps">
            <li>
                <div class="body">
                    <p class="title">歩く量を決める</p>
                    <p class="meta">距離かカロリーで決めます</p>
                </div>
            </li>
            <li>
                <div class="body">
                    <p class="title">道を選ぶ</p>
                    <p class="meta">今いる場所から歩ける道を3つ出します</p>
                </div>
            </li>
            <li>
                <div class="body">
                    <p class="title">曲を聴きながら歩く</p>
                    <p class="meta">選んだアーティストの曲が、道の区間ごとに流れます</p>
                </div>
            </li>
            <li>
                <div class="body">
                    <p class="title">記録に残す</p>
                    <p class="meta">どこでどの曲が流れたかを、歩き終わったあとに見られます。コメントは書きたいときだけ</p>
                </div>
            </li>
        </ol>

        <!-- 準備の画面に進むボタン -->
        <a class="button" href="start.php">はじめる</a>
        <!-- これまでの散歩の記録 -->
        <a class="sub-link" href="song-list.php">散歩の記録を見る</a>
    </main>
</body>
</html>
