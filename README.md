# ENGLISH OUTLINE: PROJECT WORKFLOW GUIDELINES

## I. Handling Database
1. Prerequisites: Install and open XAMPP $\rightarrow$ Start Apache and MySQL.
2. Source Code Destination: Clone the repository into `C:\xampp\htdocs\phone-accessories-shop`
3. Database Setup:
   - Open phpMyAdmin (http://localhost/phpmyadmin).
   - Create a new database named `phone_accessories`.
   - Import the provided SQL schema and sample data from `phone_accessories.sql` into the newly created database.
   - The config settings should be match with setings in `database.php` file.
4. Accessing the Interface: Open a web browser and navigate to `http://localhost/phone-accessories-shop` to view and test the interface.

## II. Handling GitHub and School Lab
- Daily Workflow:
  - Work on your assigned features on your local machine.
  - Once completed and tested successfully $\rightarrow$ Commit and Push directly to the main branch.
- Pulling Code on School Lab Machines:
    - CRITCAL RULE: DO NOT arbitrarily `git pull` on the Lab machines.
    - Before pulling new code from GitHub onto the Lab server, the team must hold a discussion/meeting to verify current database synchronization and avoid code overriding.
    - Only `git pull` on the Lab machine after everyone agrees.

## III. Core Coding Standards & Shared Resources (CRITICAL)
To maintain code consistency and prevent security vulnerabilities, all members **MUST** strictly follow these rules when developing features:

### 1. Global Initialization
* **Rule:** Every standard page (e.g., `cart.php`, `checkout.php`) must include the core initialization file at the very top.
* **Code:**
  ```php
  <?php
  require_once 'includes/init.php';
  // Do NOT manual connect to DB using "new PDO" anywhere else!
  ```

* **Why:** `init.php` automatically handles database connection, session initialization, and security helpers.

### 2. Database Queries (Security against SQL Injection)

* **Rule:** Never concatenate variables directly into SQL strings. You **MUST** use PDO prepared statements.
* **Good Example (Secure):**
```php
$stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = :cat_id");
$stmt->execute([':cat_id' => $category_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
```


* **Bad Example (Vulnerable - FORBIDDEN):**
```php
// NEVER DO THIS:
$pdo->query("SELECT * FROM products WHERE category_id = " . $category_id);
```



### 3. Output Escaping (Security against XSS Attacks)

* **Rule:** Any data fetched from the database or user input that is echoed onto the HTML screen **MUST** be escaped using the global wrapper function `e()`.
* **Code:**
```html
<h3><?= e($product['name']) ?></h3>
<span class="price">$<?= e(number_format($product['base_price'], 2)) ?></span>
```



### 4. User Authentication State

* **Rule:** To check if a user is logged in, or to get the current user's ID (for cart, orders, profile features), read from the global session.
* **Code:**
```php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get the logged-in User ID (UUID format)
$current_user_id = $_SESSION['user_id'];
```

---

# CHINESE OUTLINE: 專案工作流程指南

## I. 處理資料庫

1. 前置作業：安裝並開啟 XAMPP $\rightarrow$ 啟動 Apache 和 MySQL。
2. 原始碼位置：將專案倉庫克隆到 `C:\xampp\htdocs\phone-accessories-shop`
3. 資料庫設定：
* 打開 phpMyAdmin (http://localhost/phpmyadmin)。
* 創建一個名為 `phone_accessories` 的新資料庫。
* 從 `phone_accessories.sql` 文件中導入提供的 SQL 架構和示例數據到新創建的資料庫中。
* 配置設置應與 `database.php` 文件中的設置匹配。


4. 訪問界面：打開網頁瀏覽器，導航到 `http://localhost/phone-accessories-shop` 以查看和測試界面。

## II. 處理 GitHub 和學校實驗室

* 每日工作流程：
* 在本地機器上開發分配的功能。
* 完成並成功測試後 $\rightarrow$ 直接提交並推送到主分支。


* 在學校實驗室機器上拉取代碼：
* 關鍵規則：不要隨意在實驗室機器上執行 `git pull`。
* 在從 GitHub 拉取新代碼到實驗室服務器之前，團隊必須進行討論/會議，以驗證當前資料庫同步狀態並避免代碼覆蓋。
* 只有在大家同意後才在實驗室機器上執行 `git pull`。



## III. 核心代碼規範與共享資源 (關鍵規則)

為了保持代碼的一致性並防止安全漏洞，所有團隊成員在開發功能時 **必須** 嚴格遵守以下規則：

### 1. 全域初始化

* **規則：** 每個標準頁面（例如 `cart.php`、`checkout.php`）都必須在最頂部引入核心初始化文件。
* **程式碼：**
```php
<?php
require_once 'includes/init.php';
// 嚴禁在其他任何地方使用 "new PDO" 手動連接資料庫！
```


* **原因：** `init.php` 會自動處理資料庫連接、Session 初始化和安全輔助函式。

### 2. 資料庫查詢（防止 SQL 注入）

* **規則：** 絕不要將變數直接拼接進 SQL 字串中。你 **必須** 使用 PDO 預處理語句 (Prepared Statements)。
* **正確範例（安全）：**
```php
$stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = :cat_id");
$stmt->execute([':cat_id' => $category_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
```


* **錯誤範例（有漏洞 - 嚴禁使用）：**
```php
// 絕對不要這樣寫：
$pdo->query("SELECT * FROM products WHERE category_id = " . $category_id);
```



### 3. 輸出轉義（防止 XSS 攻擊）

* **規則：** 從資料庫取得的任何數據或使用者輸入，在渲染到 HTML 畫面時，**必須** 使用全域封裝函式 `e()` 進行轉義。
* **程式碼：**
```html
<h3><?= e($product['name']) ?></h3>
<span class="price">$<?= e(number_format($product['base_price'], 2)) ?></span>
```



### 4. 使用者登入狀態

* **規則：** 若要檢查使用者是否已登入，或獲取當前登入使用者的 ID（用於購物車、訂單、個人資料等功能），請直接讀取全域 Session。
* **程式碼：**
```php
// 檢查使用者是否登入
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 獲取當前登入的使用者 ID (UUID 格式)
$current_user_id = $_SESSION['user_id'];
```
