# 課題提出：家計管理アプリ

## 1. 制作アプリのタイトル
**おしマネ（推し活×マネー）**

## 2. 制作アプリの説明（40文字程度）
あとでかくダミーダミーダミーダミーダミーダミーダミー

## 3. 工夫した点・こだわった点

### JSを `type="module"` で読み込んでいる

```html
<script type="module" src="js/main.js"></script>
```

**理由**
- Firebaseのログイン機能やデータベース機能は、`import` を使って読み込む必要がある
- `import` は、`type="module"` を付けたJSの中でしか使えない
- 付けないと `Cannot use import statement outside a module` というエラーになり、JSがまったく動かなくなる
- `type="module"` のJSは、`index.html` をダブルクリックで開くと動かない。Live ServerやGitHub Pagesで開いて確認が必要。


### データを守るための設定

`firebaseConfig` はコードに書いて公開しているため、Firebase側で次の設定をしてデータを守っている。

- Firestoreはテストモードではなく、本番環境モードで作った
- セキュリティの観点から、ログインした本人だけが自分のデータを読み書きできるようにした

```
allow read, write: if request.auth != null && request.auth.uid == userId;
```

- 承認済みドメインには、使う場所（`localhost` と `asumicky.github.io`）を登録した

### 入力欄に `box-sizing: border-box` を指定している

```css
.form-group input,
.form-group select {
  width: 100%;
  padding: 6px 8px;
  box-sizing: border-box;
}
```

**理由**

- 何も指定しないと、`width: 100%` に `padding` と枠線の太さが**足された**大きさになる
- そのため、入力欄が親の枠より少し大きくなって、右側にはみ出してしまう
- `box-sizing: border-box` を付けると、`padding` と枠線も**含めて** `width: 100%` になるので、はみ出さずに横幅がぴったりそろう