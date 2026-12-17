# kadai_gs_academy
G'sAcademyの課題提出用フォルダ

## 学んだこと

### テンプレートリテラル（`` ` ``）の中で改行しない
- `` ` `` の中の改行やスペースはそのまま文字列に含まれる
- URLを途中で改行するとURLに余計な空白が入って正しく動かない

```js
// NG：改行と空白がURLに入る
`https://example.com/?q=
  ${word}`

// OK：1行で書く
`https://example.com/?q=${word}`
```

### 変数は作られた後でしか使えない
- JavaScriptは上から順番に実行される
- 変数を作る行より前で使うとエラーになる

```js
// NG：tracks がまだない
currentTracks = tracks;
const tracks = [...];

// OK：作った後に使う
const tracks = [...];
currentTracks = tracks;
```

`.then` の中でエラーが起きると `.catch` に処理が移るので
通信は成功しているのに「失敗」として扱われることがある

### 配列は `=` ではコピーされない
- `=` は同じ配列に別の名前を付けるだけ
- 片方を並び替えるともう片方も並び替わる
- 中身を別の配列としてコピーするには `[...配列]` を使う

```js
// NG：同じ配列を2つの名前で呼んでいるだけ
const original = tracks;
tracks.sort(...);   // original も並び替わる

// OK：コピーした別の配列
const original = [...tracks];
tracks.sort(...);   // original は元の順番のまま
```

`sort()` や `reverse()` は元の配列そのものを変えるので
元の順番を残したいときは先にコピーしておく

### `explode` は文字列を区切り文字で切り分けて配列にする（PHP）
- `explode("区切り文字", 文字列)` で1つの文字列を区切り文字のところで切り分けて配列にできる
- 番号は0から数える
- 中身は `var_dump` で確かめられる

```php
$line = "2026-12-16|〇〇川の土手|夜に駆ける|YOASOBI|3|夕焼けとぴったりだった";
$data = explode("|", $line);

echo $data[0];   // 2026-12-16（日付）
echo $data[2];   // 夜に駆ける（曲名）
```

- 保存するときの区切り文字と `explode` で切るときの区切り文字は必ず同じにする
- 保存する値の中にも出てくる文字（スペースなど）で区切ると番号がずれる

```php
// NG：スペースで区切ると、曲名の中のスペースでも切れてしまう
$line = "2026-12-16 Lucky Star";
explode(" ", $line);   // [0] 2026-12-16 [1] Lucky [2] Star

// OK：中身に出てこない | で区切る
$line = "2026-12-16|Lucky Star";
explode("|", $line);   // [0] 2026-12-16 [1] Lucky Star
```

### `[ ]` で書いた配列と `explode` で作った配列の違い（PHP）
- どちらも配列なので `[番号]` で取り出す方法は同じ
- 違うのは作り方と番号の意味

| | `$fortunes[0]` | `$data[0]` |
|---|---|---|
| 作り方 | 自分で `[ ]` に中身を書く | `explode` で文字列を切り分ける |
| 中身 | 書いた時点で決まっていて変わらない | 1行読むたびに入れ替わる |
| 番号の意味 | 全部同じ種類（運勢） | 番号ごとに役割が違う（日付・場所…） |
| 使い方 | `rand` で番号をランダムに選ぶ | 決まった番号で取り出す |

```php
// 全部「運勢」なので、どの番号を選んでもよい
$fortunes = ["大吉", "中吉", "小吉", "吉", "凶"];
echo $fortunes[rand(0, 4)];

// [0] は日付、[2] は曲名、と番号に役割がある（順番は保存したときの順番で決まる）
$data = explode("|", $line);
echo $data[2];   // 曲名
```

### APIの結果は `json_decode` で「配列の中の配列」になる（PHP）
- `file_get_contents` でAPIから受け取った結果はただの長い文字列（JSON）
- `json_decode($json, true)` でPHPの配列に変えてから使う
- 2つ目の `true` を付けると `["名前"]` で取り出せる配列になる

iTunes Search APIの結果は、名前で取り出す配列の中に番号で取り出す配列、その中にまた名前で取り出す配列が入った形

```
$result
├── ["resultCount"] → 25（見つかった曲の数）
└── ["results"]     → 25曲分の配列
      ├── [0] → 1曲目（["trackName"] 曲名、["artistName"] アーティスト、["previewUrl"] 試聴…）
      ├── [1] → 2曲目
      └── …
```

外側から順番に `[ ]` を重ねて取り出す

```php
$url = "https://itunes.apple.com/search?term=" . urlencode($keyword) . "&entity=song&limit=25&country=JP";
$json = file_get_contents($url);       // ただの文字列
$result = json_decode($json, true);    // 配列になる

echo $result["resultCount"];                     // 25
echo $result["results"][0]["trackName"];         // 1曲目の曲名
echo $result["results"][2]["artistName"];        // 3曲目のアーティスト名
```

| 変数 | 配列の形 | 取り出し方 |
|---|---|---|
| `$fortunes`（おみくじ） | 番号の配列が1段 | `$fortunes[0]` |
| `$data`（散歩の記録） | 番号の配列が1段 | `$data[2]` |
| `$result`（iTunes） | 名前・番号・名前の3段 | `$result["results"][0]["trackName"]` |

### 変数の名前とキーの名前は決めた人が違う（PHP）
`$result["results"]` の `$result` と `"results"` の名前が似ているのはたまたま

| | 何か | 決めたのは | 変えられるか |
|---|---|---|---|
| `$result` | 変数（箱の名前） | 自分 | 自由に変えられる |
| `"results"` | 配列の中のキー（項目の名前） | iTunes（APIが返すJSONに最初から付いている） | 変えられない |

- iTunesから返ってくるJSONには最初から `"resultCount"` や `"results"` や `"trackName"` という名前が付いている
- `json_decode` で配列にしてもその名前がそのままキーとして残る

```json
{
  "resultCount": 25,
  "results": [
    { "trackName": "夜に駆ける", "artistName": "YOASOBI" }
  ]
}
```

キーの名前は1文字でも違うと取り出せない

```php
// NG：iTunes のキーは "results"（s が付く）
$result["result"];

// OK
$result["results"];
```

- まぎらわしいときは変数の名前のほうを変えるとわかりやすい
- 変えるなら使っている所を全部同じ名前にする

```php
$itunes = json_decode($json, true);
foreach ($itunes["results"] as $track) { ... }
```
