// =============================================
// Firebase SDK のインポート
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
import { use } from "react";


// =============================================
// Firebase プロジェクトの設定
// =============================================

// APIkeyを取得して記入
const firebaseConfig = {
    apiKey: "AIzaSyCRPAJ3wTiz3ve6cpBDxw2k0VgPmMMfTQg",
    authDomain: "expense-app-56f7b.firebaseapp.com",
    projectId: "expense-app-56f7b",
    storageBucket: "expense-app-56f7b.firebasestorage.app",
    messagingSenderId: "281220014281",
    appId: "1:281220014281:web:34adaa87d3365fe2062d18"
};

// Firebase を初期化。最初に1回だけ呼ぶ
const app = initializeApp(firebaseConfig);
console.log("firebase ok"); // ブラウザのコンソールで接続確認

// 認証とDBのインスタンスを取得
const auth = getAuth(app);
const database = getFirestore(app);
const provider = new GoogleAuthProvider(); // Googleでログインするための設定


// =============================================
// DOM要素の取得（HTML の id と対応）
// =============================================
const loginBtn = document.getElementById("btn-login");
const logoutBtn = document.getElementById("btn-logout");
const emailDisplay = document.getElementById("email-display");   // メールアドレス表示欄
const mainForm = document.getElementById("main-form");     // フォーム全体の枠
const dateInput = document.getElementById("input-date");
const priceInput = document.getElementById("price-input");
const storeInput = document.getElementById("store-input");
const categorySelect = document.getElementById("select-category");
const cardSelect = document.getElementById("card-select");
const payerSelect = document.getElementById("payer-select");
const memoInput = document.getElementById("input-memo");
const addBtn = document.getElementById("btn-add");
const expenseList = document.getElementById("expense-list");           // 支出一覧
const monthTotal = document.getElementById("month-total"); // 今月の合計表示
const formError = document.getElementById("form-error"); // エラーメッセージ表示欄


// 端末の時刻（日本時間）で "YYYY-MM-DD" を作る
function todayString() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, "0"); 
  // プログラムの配列（0番目から数える仕様）の名残で、1月が 0、12月が 11 になる。
  // そのため、普段使っている「月」として表示したい場合は必ず + 1 をする。
  // padStart：2桁にならない場合先頭に0を表示する
  const d = String(now.getDate()).padStart(2, "0");
    // getDate() はカレンダー通りの 1〜31 が返ってくるため+ 1 をする必要はない
  return `${y}-${m}-${d}`;
}

// ページを開いたとき、日付フィールドに今日の日付をセット
dateInput.value = todayString();

// ログイン中のユーザーID（uid）を保持する変数
// Firestore のパス「members/{uid}/expenseRecords」に使う
let loginUserId = null; //null：中身を空にした状態

// onSnapshot（Firestoreの見張り役）を止めるための関数を入れておく変数
// onSnapshot を呼ぶと「見張りをやめる関数」が返ってくるので、それをここに保存する
// ログアウトしたときに unsubscribe() を呼んで、前の人のデータの見張りを止めるためこの場所に記載している
// 最初はまだ見張っていないので null（空っぽ）にしておく
let unsubscribe = null;



// =============================================
// ログインボタンの処理
// =============================================
loginBtn.addEventListener("click", () => {
    // signInWithPopup：別ウィンドウでGoogle認証画面を開く
    // ログイン成功後、onAuthStateChanged が自動的に呼ばれる
    signInWithPopup(auth,provider).catch((loginError)=> {
    console.error(loginError);
    alert("ログインに失敗しました: " + loginError.message);
    });
});


// =============================================
// ログアウトボタンの処理
// =============================================
logoutBtn.addEventListener("click", () => {
    signOut(auth);
});


// =============================================
// 認証状態の監視
// =============================================
onAuthStateChanged(auth, (loginUser) => {
    if(loginUser){
        // ログイン中
        loginUserId = loginUser.uid;
        emailDisplay.textContent = loginUser.email;// メールアドレスを表示
        loginBtn.style.display = "none";
        logoutBtn.style.display = "inline";
        mainForm.style.display = "block";
        startListening(); // Firestore のリアルタイム取得を開始
    } else {
        // 未ログイン（またはログアウト直後）
        loginUserId = null;
        emailDisplay.textContent = "";
        loginBtn.style.display = "inline";
        logoutBtn.style.display = "none";
        mainForm.style.display = "none"; // フォームを隠す
        expenseList.innerHTML = ""; // 一覧を空にする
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
//async：「この関数の中で await を使います」という宣言
//await：「この処理が終わるまで次に進まないで待って」という指示
addBtn.addEventListener("click", async() => {
    formError.textContent = "";// エラーメッセージをいったんクリア
    
    const selectedDate = dateInput.value;
    const priceValue = priceInput.value;
    const storeName = storeInput.value.trim();// trim() で前後の空白を取り除く

    // バリデーション：必須項目が空なら止める
    //! は「〜ではない」という否定の記
    //selectedDate → 「日付が入っている」
    //!selectedDate → 「日付が入っていない」
    if (!selectedDate) {
        formError.textContent = "日付を入れてください";
        return; //ここで処理をやめる
        //日付が空のまま保存されないように、エラーを表示したらここで止める
    }
    if (!priceValue) {
        formError.textContent = "金額を入れてください";
        return;
    }
    if (!storeName) {
        formError.textContent = "店名・内容を入れてください";
        return;
    }

    // 保存が終わるまでボタンを押せなくする（連打による二重登録を防ぐ）
    addBtn.disabled = true;

    //外とやりとりする処理には try を付けると安心
    //await を書いたら try もセットで書く
    try {
        // addDoc：コレクションに新しいドキュメントを追加する
        // パス：members/{uid}/expenseRecords
        // ユーザーごとにデータを分けるため uid をパスに含める
        // addDoc(保存場所, 保存するデータ)：「,」で2つの値を区切って渡す
        await addDoc(collection(database,"members", loginUserId,"expenseRecords"), {
            date: selectedDate, // "YYYY-MM-DD" の文字列のまま保存
            amount: Number(priceValue), // 文字列→数値に変換して保存（数値で保存しないと集計できないため）
            title: storeName,
            category: categorySelect.value,
            card: cardSelect.value,
            payer: payerSelect.value,
            memo: memoInput.value.trim(), //trim()：文字列の前後にある空白を取り除く
            source: "manual",// 手入力であることの印（将来CSVインポートなどと区別するため）
            createdAt: serverTimestamp() 
            // 保存日時（端末の時計はずれることがあるので、世界共通のサーバー時刻で保存する）
        });

        // 保存成功後：フォームをリセットする
        priceInput.value = "";
        storeInput.value = "";
        memoInput.value = "";
        dateInput.value = todayString(); // 日付は今日に戻す

    } catch (saveError){
        // 保存失敗時：エラーを画面とコンソールに出す
        console.error(saveError);
        formError.textContent = "保存できませんでした: " + saveError.message;
    } finally {
        // 成功・失敗どちらでもボタンを押せる状態に戻す
        addBtn.disabled = false;
    }
});






