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
- `type="module"` のJSは、`index.html` をダブルクリックで開く（`file://`）と動かない。Live ServerやGitHub Pagesで開いて確認が必要。
