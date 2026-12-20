# 課題提出:Sound Walk

## 1. 制作アプリのタイトル

**Sound Walk(音楽と歩く散歩アプリ)**

## 2. 制作アプリの説明(40文字程度)

好きなアーティストの曲を区間ごとに流しながら、今いる場所から一周する散歩アプリ。

- 公開URL:https://gs-deploy-imo.sakura.ne.jp/php02_sound_walk/
- PHP01 の Sound Walk を元にした版

### PHP01 から変えたこと

- 記録の保存先を、テキストファイル(data/walk.txt)から DB(MySQL)に変更
- 歩く量を「時間」でも決められるように(距離・カロリー・時間の3つから選ぶ)
- OpenRouteService のキーを取得し、さくらのサーバーから道を探すように
- 接続情報を書いた config.php を、手元とさくらで自動で切りかえ
- config.php をブラウザから直接開けないように .htaccess で設定

| 使い方 | 散歩の準備 | コースを選ぶ |
|---|---|---|
| <img src="images/index.jpg" alt="使い方の画面" width="200"> | <img src="images/start.jpg" alt="出発地点・距離・アーティストを入力する画面" width="200"> | <img src="images/plan.jpg" alt="地図に道を描いたコースを選ぶ画面" width="200"> |

| 散歩中 | おつかれさまでした | 散歩の記録 |
|---|---|---|
| <img src="images/walk.jpg" alt="経過時間と流れる曲が出る散歩中の画面" width="200"> | <img src="images/summary.jpg" alt="歩いた距離と道を出す散歩のあとの画面" width="200"> | <img src="images/song-list.jpg" alt="写真の上に歩いた道の形を重ねた記録の画面" width="200"> |

- 記録の画面の写真は、スクリーンショット用に作った画像

## 3. 画面の流れ

1. 使い方(index.php):アプリの説明と使い方4ステップ
2. 散歩の準備(start.php):出発地点、歩く量(距離・カロリー・時間)、アーティスト
3. コースを選ぶ(plan.php):地図に3コース、流れる曲のジャケット
4. 散歩中(walk.php):地図、流れる曲、再生ボタン
5. おつかれさまでした(summary.php):歩いた距離・時間・カロリー、歩いた道、写真、ひとこと
6. 保存(create.php):1回の散歩を DB の walk_table に1件追加
7. 散歩の記録(song-list.php):DB から新しい順に取り出し、カードで一覧

## 4. 工夫した点・こだわった点

### PHP02 で変えたところ

#### 記録の保存先を DB に

- DB は gs_sound_walk、テーブルは walk_table(照合順序 utf8mb4_bin)
- 1回の散歩を1件として保存
- 保存は INSERT、一覧は SELECT(PDO の prepare・bindValue・execute)
- SQL に入力の値を直接書かず、バインド変数で渡す(SQL インジェクション対策)
- 一覧は `ORDER BY created_at DESC` で新しい順
- 日時は SQL の `now()` で保存し、一覧では日付だけを表示
- 道・写真・曲のプランは、配列を JSON の文字にして1つのカラムに保存
  - 道と曲のプランは長くなるので MEDIUMTEXT
- テキストファイルのときに必要だった | と改行の置きかえは不要に
  - ひとことの改行もそのまま保存し、表示は `nl2br` で改行
- 曲も道も空の記録は保存しない

| カラム | 型 | 中身 |
|---|---|---|
| id | INT(主キー、自動で番号) | 記録の番号 |
| place | VARCHAR(64) | 出発地点 |
| km | DECIMAL(5,2) | 歩いた距離 |
| kcal | INT | 消費カロリー |
| artist | VARCHAR(128) | アーティスト |
| comment | TEXT | ひとこと |
| route | MEDIUMTEXT | 歩いた道の点の並び(JSON) |
| photos | TEXT | 写真のファイル名の並び(JSON) |
| plan | MEDIUMTEXT | 区間ごとの曲(JSON) |
| created_at | DATETIME | 保存した日時 |
| updated_at | DATETIME | 更新した日時 |

#### 歩く量を「時間」でも決める

- 距離・カロリー・時間の3つのタブから選ぶ
- 時間は「分 ÷ 60 × 時速4km」で距離に換算(30分なら2km)
- 入力できるのは10〜300分
  - 300分は、距離の上限20kmを時速4kmで歩く時間
- 「条件を変える」で戻っても、入れた時間が残る

#### 道はさくらのサーバーから OpenRouteService で探す

- OpenRouteService の APIキーを取得し、さくらの PHP から問い合わせる
- 道が返ってこないときは、ブラウザから FOSSGIS の OSRM(キー不要)に問い合わせる
  - さくらのサーバーからは OSRM につながらない(暗号化の方式が古いため)ので、ブラウザから直接問い合わせる
  - ブラウザから届いた道は、緯度と経度の2つの数字の組だけを残して使う
  - 送られてくる途中で書きかえられた値を、そのまま使わないため

#### 接続情報を書いた config.php の守り

- config.php は1つだけで、開いたサーバーの名前(`$_SERVER['SERVER_NAME']`)を見て接続情報を切りかえる
  - localhost なら手元の XAMPP、それ以外ならさくらの DB
  - 手元とさくらで同じファイルを使えるので、上げるときに取り違えない
- config.php は .htaccess でブラウザから直接開けないように設定(開くと 403)
  - PHP として動くので、もともと中身は表示されない。その上での二重の守り

### 基本の仕様(PHP01 から変わっていないところ)

#### 散歩の準備

- 「現在地」ボタンで今いる場所から出発
  - 位置はブラウザの中だけで使い、地名を調べる外部サービスには送らない
- カロリーは「1.05 × 3.5METs × 時間 × 体重」で距離に換算(時速4km)
- 体重は URL に出さないよう POST で送信
- 「条件を変える」で戻っても、前の入力が残る

#### コース

- 出発地点に戻ってくる一周の道を3本
- 地図の表示には Leaflet(地図を画面に出す JavaScript のライブラリ)を使い、地図の絵は OpenStreetMap のもの
- 地図はグレーで表示

#### 曲

- iTunes Search API でアーティストの曲を最大50曲
- 流れるのは iTunes の試聴で、1曲30秒
- どの区間でどの曲が流れるかは、曲の本来の長さと歩く速さ(時速4km)で計算
  - 30秒ではなく、iTunes に登録されている曲の長さで計算している
  - 例:4分の曲なら、4 ÷ 60 × 4 で約0.27km の区間
  - 試聴の30秒が終わると次の曲に進むが、位置情報が届くと、今いる区間の曲に戻る
- 曲順は、コースを作るたびに `shuffle` でばらばらに並べる
- 検索結果の順位でレア度を★1〜5で表示
  - 1〜10位は★1つ、11〜20位は★2つ…41位以下は★5つ
  - レア度は表示するだけで、曲順や曲の選ばれやすさには影響しない

#### 散歩中

- 点滅する印、経過時間、歩いた距離、進み具合のバーで「散歩中」がひと目でわかる画面
- スマホの位置情報で、道のどこまで来たかを判定
  - 区間が変わると次の曲へ
  - 歩いた距離とバーが進む
- 位置情報が使えないときは、曲を自分で切りかえ
- 最後の曲、またはゴールまで300m以内で「歩き終わった」ボタンが出る
- 一般的な音楽アプリと同じ、前の曲・再生/一時停止・次の曲のボタン

#### まとめと写真

- 歩いた道の下に写真とひとこと
- 写真は6枚まで
  - 送る前にブラウザで長い辺1600pxまで縮小
  - 保存前に中身が本当に画像かを確認(ファイル名の拡張子は偽れるため)
  - ファイル名はランダムな文字で作成し、data/photos に保存
- ひとことは書かなくても保存可

#### 記録

- 1回の散歩を1枚のカードで表示
- カードに影を付けて、記録ごとの区切りをわかりやすく
- 写真の上に半透明の黒、その上に歩いた道の形
- ▶ で、その日に流れた曲を順番に再生
  - 今の曲が流れた区間だけ白く表示
  - 写真は4秒ごとに切りかえ
- 流れた曲の一覧はたたんでおき、押すと開く

#### 安全のため

- APIキーと DB の接続情報は config.php に書き、GitHub には上げない(config.sample.php は値が空の見本)
- APIキーは PHP の中だけで使い、JavaScript には出さない
- data フォルダの中身(写真)は GitHub に上げない
- 表示する文字は htmlspecialchars で < や > を文字に変換

## 5. 次回トライしたいこと(または機能)

- Spotify でのフル再生(今は iTunes の30秒試聴)
- 曲と写真を別のテーブルに分けて、「この曲が流れた散歩」などを SQL で探せるように
- スマホで実際に歩いて確認
  - 位置情報で曲が切りかわるか
  - 歩いた距離とバーが進むか
  - 写真を保存できるか

## 6. 備考

- 位置情報で曲が切りかわる動きは、パソコンのブラウザでは未確認

## 7. 学んだこと:querySelector

`document.querySelector()` は、HTML の中から条件に合う部品(要素)を探して、最初の1つを取ってくる JavaScript の命令。

```js
document.querySelector("#minutes")
```

- `document`:今開いているページ全体
- `querySelector(...)`:カッコの中の条件に合う部品を、ページの上から探す
- `"#minutes"`:探す条件。CSS のセレクタと同じ書き方

### 条件の書き方(CSS と同じ)

| 書き方 | 探すもの | 例 |
|---|---|---|
| `#名前` | id がその名前の部品 | `#minutes` で `<input id="minutes">` |
| `.名前` | class がその名前の部品 | `.panel-time` で `<div class="panel-time">` |
| タグ名 | そのタグの部品 | `form` で `<form>` |

### start.php での使い方

```js
document.querySelector("#mode-time").checked
```

id が `mode-time` の radio ボタンを取ってきて、`.checked` で選ばれているかを調べる。選ばれていれば `true`。

```js
document.querySelector("#minutes").value
```

id が `minutes` の入力欄を取ってきて、`.value` で入力された値を読む。値は `"45"` のような文字で返ってくるので、`Number(...)` で数にしてから計算する。

### jQuery との対応

講義資料の `$('#keyword').val()` は、jQuery で同じことをする書き方。Sound Walk は jQuery を読み込んでいないので、ブラウザに最初から入っている `querySelector` を使っている。

| jQuery | querySelector |
|---|---|
| `$('#keyword')` | `document.querySelector("#keyword")` |
| `$('#keyword').val()` | `document.querySelector("#keyword").value` |

条件に合う部品を全部取ってくるときは、`document.querySelectorAll(".card")` を使う。

## 参考にした資料

- G's ACADEMY 講義資料 PHP02(DB と PDO)
- iTunes Search API(Apple)
- OpenRouteService(HeiGIT)
- チューター資料 PHP②(DB のデプロイと、接続情報の切りかえ)
- FOSSGIS の OSRM(routing.openstreetmap.de)
- Leaflet
- OpenStreetMap
