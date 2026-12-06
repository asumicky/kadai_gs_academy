// =============================================
// Firebase SDK のインポート
// CDN（gstatic.com）から直接読み込む形式
// type="module" の script タグ内でしか import は使えない
// バージョン番号（10.14.1）は全部統一する。バラバラにすると動かないことがある
// =============================================

// initializeApp：Firebase を初期化する関数
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js";

// 認証（Authentication）関連の関数をまとめてインポート
import {
  getAuth,            // 認証インスタンスを取得
  signInWithPopup,    // ポップアップウィンドウでGoogleログイン
  GoogleAuthProvider, // Googleを認証プロバイダーとして使う設定
  signOut,            // ログアウト
  onAuthStateChanged  // ログイン状態の変化を監視するリスナー
} from "https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js";

// データベース（Firestore）関連の関数をまとめてインポート
import {
  getFirestore,     // Firestoreインスタンスを取得
  collection,       // コレクション（テーブルのようなもの）への参照を作る
  addDoc,           // コレクションにドキュメント（1件のデータ）を追加
  onSnapshot,       // データの変化をリアルタイムで監視
  query,            // クエリ（取得条件）を組み立てる
  orderBy,          // 並び替え条件
  doc,              // 特定のドキュメントへの参照を作る
  deleteDoc,        // ドキュメントを削除
  serverTimestamp   // Firestoreサーバーの現在時刻を使う（端末の時刻ではなく）
} from "https://www.gstatic.com/firebasejs/10.14.1/firebase-firestore.js";


// =============================================
// Firebase プロジェクトの設定
//
// 【APIキーについて】
// Firebase の apiKey はコードに書いて公開して大丈夫。
// 普通のAPIキーと違い、「どのFirebaseプロジェクトか」を識別するだけの値で、
// これを知られても「認証なしでデータを読み書きできる」わけではない。
// 本当のセキュリティは Firestore のルール と Authentication 側で行う。
//
// 【注意】今はFirestoreをテストモード（誰でも読み書き可）で動かしている。
// 最終日に rules を「ログイン済みユーザーのみ」に変更すること。
//
// TODO: 以下の値を Firebase Console から自分のものに差し替える
// Firebase Console → プロジェクトの設定 → ウェブアプリ → SDKの設定と構成
// =============================================
const firebaseConfig = {
    apiKey: "（削除済み：Firebase Hosting の init.json から読み込む）",
    authDomain: "expense-app-56f7b.firebaseapp.com",
    projectId: "expense-app-56f7b",
    storageBucket: "expense-app-56f7b.firebasestorage.app",
    messagingSenderId: "（削除済み：Firebase Hosting の init.json から読み込む）",
    appId: "（削除済み：Firebase Hosting の init.json から読み込む）"
};

// Firebase を初期化。これを最初に1回だけ呼ぶ
const app = initializeApp(firebaseConfig);
console.log("firebase ok"); // ブラウザのコンソールで接続確認

// 認証とDBのインスタンスを取得
const auth = getAuth(app);
const db = getFirestore(app);
const provider = new GoogleAuthProvider(); // Googleでログインするための設定


// =============================================
// DOM要素の取得（HTML の id と対応）
// =============================================
const loginBtn = document.getElementById("loginBtn");
const logoutBtn = document.getElementById("logoutBtn");
const userInfo = document.getElementById("userInfo");   // メールアドレス表示欄
const appArea = document.getElementById("appArea");     // フォーム全体の枠
const dateInput = document.getElementById("date");
const amountInput = document.getElementById("amount");
const titleInput = document.getElementById("title");
const categorySelect = document.getElementById("category");
const cardSelect = document.getElementById("card");
const payerSelect = document.getElementById("payer");
const memoInput = document.getElementById("memo");
const addBtn = document.getElementById("addBtn");
const list = document.getElementById("list");           // 支出一覧 <ul>
const monthTotal = document.getElementById("monthTotal"); // 今月の合計表示
const formError = document.getElementById("formError"); // エラーメッセージ表示欄

// 端末の時刻（日本時間）で "YYYY-MM-DD" を作る
// toISOString() は世界標準時(UTC)なので、日本の朝9時前だと前日になってしまう
function todayString() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, "0"); // getMonth() は0始まり
  const d = String(now.getDate()).padStart(2, "0");
  return `${y}-${m}-${d}`;
}

// ページを開いたとき、日付フィールドに今日の日付をセット
dateInput.value = todayString();

// ログイン中のユーザーID（uid）を保持する変数
// Firestore のパス「users/{uid}/transactions」に使う
let currentUid = null;

// Firestore のリスナー解除用の関数を保持する変数
// ログアウト時にリスナーを止めるために使う
let unsubscribe = null;


// =============================================
// ログインボタンの処理
// =============================================
loginBtn.addEventListener("click", () => {
  // signInWithPopup：別ウィンドウでGoogle認証画面を開く
  // ログイン成功後、onAuthStateChanged が自動的に呼ばれる
  signInWithPopup(auth, provider).catch((err) => {
    console.error(err);
    alert("ログインに失敗しました: " + err.message);
  });
});


// =============================================
// ログアウトボタンの処理
// =============================================
logoutBtn.addEventListener("click", () => {
  signOut(auth);
  // ログアウト後も onAuthStateChanged が呼ばれ、画面がリセットされる
});


// =============================================
// 認証状態の監視
// ページを再読み込みしてもログイン状態を保つのはここが担当
// user がある → ログイン中 / user が null → 未ログイン
// =============================================
onAuthStateChanged(auth, (user) => {
  if (user) {
    // ログイン中
    currentUid = user.uid;                      // 以後の操作でユーザーを特定するために保持
    userInfo.textContent = user.email;          // メールアドレスを表示
    loginBtn.style.display = "none";
    logoutBtn.style.display = "inline";
    appArea.style.display = "block";            // フォームを表示
    startListening();                           // Firestore のリアルタイム取得を開始
  } else {
    // 未ログイン（またはログアウト直後）
    currentUid = null;
    userInfo.textContent = "";
    loginBtn.style.display = "inline";
    logoutBtn.style.display = "none";
    appArea.style.display = "none";             // フォームを隠す
    list.innerHTML = "";                        // 一覧を空にする
    monthTotal.textContent = "¥0";
    if (unsubscribe) {
      unsubscribe(); // Firestore のリスナーを止める（データが漏れないように）
      unsubscribe = null;
    }
  }
});


// =============================================
// 登録ボタンの処理
// バリデーション → Firestore に保存 → フォームリセット
// =============================================
addBtn.addEventListener("click", async () => {
  formError.textContent = ""; // エラーメッセージをいったんクリア

  const dateVal = dateInput.value;
  const amountVal = amountInput.value;
  const titleVal = titleInput.value.trim(); // trim() で前後の空白を取り除く

  // バリデーション：必須項目が空なら止める
  if (!dateVal) {
    formError.textContent = "日付を入れてください";
    return;
  }
  if (!amountVal || Number(amountVal) <= 0) {
    formError.textContent = "金額を入れてください";
    return;
  }
  if (!titleVal) {
    formError.textContent = "店名・内容を入れてください";
    return;
  }

  // 保存が終わるまでボタンを押せなくする（連打による二重登録を防ぐ）
  addBtn.disabled = true;

  try {
    // addDoc：コレクションに新しいドキュメントを追加する
    // パス：users/{uid}/transactions
    // ユーザーごとにデータを分けるため uid をパスに含める
    await addDoc(collection(db, "users", currentUid, "transactions"), {
      date: dateVal,            // "YYYY-MM-DD" の文字列のまま保存
      amount: Number(amountVal), // 文字列→数値に変換して保存（数値で保存しないと集計できない）
      title: titleVal,
      category: categorySelect.value,
      card: cardSelect.value,
      payer: payerSelect.value,
      memo: memoInput.value.trim(),
      source: "manual",         // 手入力であることの印（将来CSVインポートなどと区別するため）
      createdAt: serverTimestamp() // 保存日時（端末の時刻ではなくサーバー時刻を使う）
    });

    // 保存成功後：フォームをリセットする
    amountInput.value = "";
    titleInput.value = "";
    memoInput.value = "";
    dateInput.value = todayString(); // 日付は今日に戻す

  } catch (err) {
    // 保存失敗時：エラーを画面とコンソールに出す
    console.error(err);
    formError.textContent = "保存できませんでした: " + err.message;
  } finally {
    // 成功・失敗どちらでもボタンを押せる状態に戻す
    addBtn.disabled = false;
  }
});


// =============================================
// Firestore のリアルタイム取得
// onSnapshot：データが変わるたびに自動で呼ばれる
// ログインしたら startListening() を呼んで開始する
// =============================================
function startListening() {
  // すでに監視中なら止めてから始める（監視が二重にならないようにする）
  if (unsubscribe) {
    unsubscribe();
    unsubscribe = null;
  }

  // クエリ：自分のトランザクションを日付の新しい順に取得
  const q = query(
    collection(db, "users", currentUid, "transactions"),
    orderBy("date", "desc")
  );

  // onSnapshot に渡した関数は、データが変わるたびに呼ばれる
  // 戻り値は「リスナーを解除する関数」なので unsubscribe に保持する
  unsubscribe = onSnapshot(q, (snapshot) => {
    list.innerHTML = ""; // まず一覧を空にしてから再描画

    // 今月の "YYYY-MM" を取得（例："2026-11"）
    const thisMonth = todayString().slice(0, 7);
    let total = 0;

    snapshot.forEach((docSnap) => {
      const d = docSnap.data(); // ドキュメントのデータを取得

      // 今月分だけ合計に加算
      // d.date が "2026-11-29" なら先頭7文字 "2026-11" と比較
      if (d.date && d.date.startsWith(thisMonth)) {
        total += d.amount;
      }

      // 一覧に1行追加
      const li = document.createElement("li");
      const dateStr = d.date ? d.date.slice(5).replace("-", "/") : ""; // "2026-11-29" → "11/29"
      // textContent で文字を入れる
      // innerHTML だと、店名に書かれたHTMLタグがプログラムとして動いてしまう（XSS）
      const span = document.createElement("span");
      span.textContent = `${dateStr} ${d.title}【${d.category}】 ¥${Number(d.amount).toLocaleString()}`;

      const delBtn = document.createElement("button");
      delBtn.className = "delete-btn";
      delBtn.textContent = "削除";
      // data-id にドキュメントID（Firestoreが自動生成した一意のID）を持たせる
      // 削除ボタンを押したときに、どのドキュメントを消すか特定するために使う
      delBtn.dataset.id = docSnap.id;

      li.appendChild(span);
      li.appendChild(delBtn);
      list.appendChild(li);
    });

    // 今月の合計をカンマ区切りで表示
    monthTotal.textContent = "¥" + total.toLocaleString();
  }, (err) => {
    // 読み込みに失敗したとき（権限エラー、テストモードの期限切れなど）
    console.error(err);
    formError.textContent = "一覧を読み込めませんでした: " + err.message;
  });
}


// =============================================
// 削除ボタンの処理（イベント委譲）
// 各 <li> に直接イベントをつけるのではなく、親の <ul> に1つつける
// 理由：動的に追加される要素に後からイベントをつけるのは手間なので、
//       クリックが <ul> に伝わってくるのを利用する（バブリング）
// =============================================
list.addEventListener("click", async (e) => {
  if (e.target.classList.contains("delete-btn")) {
    const id = e.target.dataset.id; // data-id からドキュメントIDを取得
    try {
      // deleteDoc：指定したドキュメントを削除
      // 削除後、onSnapshot が反応して一覧と合計が自動更新される
      await deleteDoc(doc(db, "users", currentUid, "transactions", id));
    } catch (err) {
      console.error(err);
      alert("削除できませんでした: " + err.message);
    }
  }
});
