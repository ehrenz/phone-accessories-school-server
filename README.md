# ENGLISH OUTLINE: PROJECT WORKFLOW GUIDELINES

# I. Handling Database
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

# CHINESE OUTLINE: 專案工作流程指南
# I. 處理資料庫
1. 前置作業：安裝並開啟 XAMPP $\rightarrow$ 啟動 Apache 和 MySQL。
2. 原始碼位置：將專案倉庫克隆到 `C:\xampp\htdocs\phone-accessories-shop`
3. 資料庫設定：
   - 打開 phpMyAdmin (http://localhost/phpmyadmin)。
   - 創建一個名為 `phone_accessories` 的新資料庫。
   - 從 `phone_accessories.sql` 文件中導入提供的 SQL 架構和示例數據到新創建的資料庫中。
   - 配置設置應與 `database.php` 文件中的設置匹配。
4. 訪問界面：打開網頁瀏覽器，導航到 `http://localhost/phone-accessories-shop` 以查看和測試界面。
## II. 處理 GitHub 和學校實驗室
- 每日工作流程：
  - 在本地機器上開發分配的功能。
  - 完成並成功測試後 $\rightarrow$ 直接提交並推送到主分支。
- 在學校實驗室機器上拉取代碼：
    - 關鍵規則：不要隨意在實驗室機器上執行 `git pull`。
    - 在從 GitHub 拉取新代碼到實驗室服務器之前，團隊必須進行討論/會議，以驗證當前資料庫同步狀態並避免代碼覆蓋。
    - 只有在大家同意後才在實驗室機器上執行 `git pull`。