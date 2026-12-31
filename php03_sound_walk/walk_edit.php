<?php
// ① 入力項目のチェック
// id がない・空のときは止める
if (
  !isset($_GET['id']) || $_GET['id'] === ''
) {
  exit('paramError');
}

// ② データ受け取り
// 一覧の「編集」リンク(walk_edit.php?id=〇)から id が届く
$id = $_GET["id"];

// ③ DB接続
// functions.php を include して、connect_to_db() を呼ぶ(授業と同じ2行)
include("functions.php");
$db = connect_to_db();

// ④ SQL を作る
// deleted_at IS NULL で、ゴミ箱に入れた記録は編集できないようにする
$sql = 'SELECT * FROM walk_table WHERE id = :id AND deleted_at IS NULL';

// prepare → bindValue(:id) → try の中で execute
try {
  $stmt = $db->prepare($sql);
  $stmt->bindValue(':id', $id, PDO::PARAM_INT);
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ⑤ 1件取り出す
$record = $stmt->fetch(PDO::FETCH_ASSOC);

// ⑥ 見つからなかったら一覧に戻す
// ない id のときは fetch が false になる
if (!$record) {
  header("Location:song-list.php");
  exit();
}

// ⑦ どの散歩かわかるように、写真も画面に出す
// photos には ["a1b2.jpg","c3d4.jpg"] のような JSON の文字が入っているので、配列に戻す
$photos = json_decode($record["photos"], true);
if (!is_array($photos)) {
  $photos = [];
}

?>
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
    <title>記録を編集 | Sound Walk</title>
</head>
<body>
    <main>
        <h1>記録を編集</h1>
        <!-- どの散歩かわかるように、日付・アーティスト・距離を見出しの下に出す(まとめの画面と同じ形) -->
        <p class="done-sub"><?php echo htmlspecialchars(date("Y.m.d", strtotime($record["created_at"]))); ?> ・ <?php echo htmlspecialchars($record["artist"]); ?> と歩きました ・ <?php echo round((float)$record["km"], 1); ?>km</p>

        <!-- 写真があるときだけ、小さく並べる(ここでは変えられない) -->
        <?php if (count($photos) > 0) { ?>
            <div class="photo-grid">
                <?php foreach ($photos as $photo) { ?>
                    <img src="data/photos/<?php echo htmlspecialchars(basename($photo)); ?>" alt="">
                <?php } ?>
            </div>
        <?php } ?>

        <form action="walk_update.php" method="post">
            <!-- 出発地点 -->
            <!-- required で空のまま送れないようにする / maxlength は DB の長さ(64文字)に合わせる -->
            <label for="place">出発地点</label>
            <input type="text" name="place" id="place" maxlength="64" required value="<?php echo htmlspecialchars($record["place"]); ?>">
            <p class="help">「現在地」のままなら、公園や駅の名前に書きかえられます</p>

            <!-- ひとこと -->
            <!-- textarea は value がないので、開きタグと閉じタグの間に今の値を入れる -->
            <label for="comment">ひとこと(書かなくても大丈夫です)</label>
            <textarea name="comment" id="comment" placeholder="例:夕焼けと夜に駆けるがぴったりだった"><?php echo htmlspecialchars($record["comment"]); ?></textarea>
            <p class="help">距離・歩いた道・流れた曲・写真は、実際の記録なので変えられません</p>

            <!-- どの記録かを walk_update.php に伝える(画面には出さない) -->
            <input type="hidden" name="id" value="<?php echo (int)$record["id"]; ?>">
            <button type="submit">保存する</button>
        </form>

        <a class="sub-link" href="song-list.php">変更せずに戻る</a>
    </main>
</body>
</html>
