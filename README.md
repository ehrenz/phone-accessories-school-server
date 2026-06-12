# Phone Accessories Shop

Simple instructions for all team members.

## English

### First Setup

1. Start **Apache** and **MySQL** in XAMPP.
2. Put the project in:

   ```text
   C:\xampp\htdocs\phone_accessories
   ```

3. Create a database named `phone_accessories` in phpMyAdmin.
4. Import these files in this order:

   ```text
   1. database/phone_accessories.sql
   2. database/view_create.sql
   ```

5. Open:

   ```text
   http://localhost/phone_accessories/
   ```

### When Database Files Change

**Only `view_create.sql` changed:**

- Import only `database/view_create.sql`.
- Existing table data will remain.

**`phone_accessories.sql` changed:**

- Back up important data first.
- Import `database/phone_accessories.sql`.
- Import `database/view_create.sql` again.
- Recreate or restore your test data.

> **Warning:** Importing `phone_accessories.sql` deletes all existing table data.

### Team Rules

**Do:**

- Put table changes in `phone_accessories.sql`.
- Put view changes in `view_create.sql`.
- Test SQL changes before pushing.
- Tell the team which SQL file they need to import.
- Back up shared database data before rebuilding tables.

**Do not:**

- Do not import the view file before the base-table file.
- Do not import `phone_accessories.sql` if you need to keep current data.
- Do not change the shared lab database without telling the team.
- Do not run `git pull` on a shared lab computer until the team agrees.
- Do not commit passwords or database backups containing personal data.

---

## 中文

### 第一次設定

1. 在 XAMPP 啟動 **Apache** 和 **MySQL**。
2. 將專案放在：

   ```text
   C:\xampp\htdocs\phone_accessories
   ```

3. 在 phpMyAdmin 建立名為 `phone_accessories` 的資料庫。
4. 按照以下順序匯入：

   ```text
   1. database/phone_accessories.sql
   2. database/view_create.sql
   ```

5. 開啟：

   ```text
   http://localhost/phone_accessories/
   ```

### 資料庫檔案有更新時

**只有 `view_create.sql` 更新：**

- 只需匯入 `database/view_create.sql`。
- 原本資料表中的資料不會被刪除。

**`phone_accessories.sql` 更新：**

- 先備份重要資料。
- 匯入 `database/phone_accessories.sql`。
- 再匯入 `database/view_create.sql`。
- 重新建立或還原測試資料。

> **警告：** 匯入 `phone_accessories.sql` 會刪除資料表內的所有現有資料。

### 團隊規則

**應該做：**

- 資料表修改放在 `phone_accessories.sql`。
- View 修改放在 `view_create.sql`。
- Push 前先測試 SQL。
- 告訴團隊需要重新匯入哪一個 SQL 檔案。
- 重建共用資料庫前先備份。

**不要做：**

- 不要先匯入 View，再匯入基礎資料表。
- 如果需要保留資料，不要直接匯入 `phone_accessories.sql`。
- 不要在未通知團隊的情況下修改共用資料庫。
- 團隊尚未同意前，不要在共用實驗室電腦執行 `git pull`。
- 不要提交密碼或包含個人資料的資料庫備份。
