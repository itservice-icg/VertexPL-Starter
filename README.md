# VertexPL — NCR Management

ระบบบริหาร Non-Conformance Report (NCR) พัฒนาด้วย Laravel 8 สำหรับรายงาน ตรวจสอบ อนุมัติ ติดตาม Corrective Action และปิด NCR ตามลำดับงานขององค์กร

## สารบัญ

- [ภาพรวม](#vertexpl--ncr-management)
- [เทคโนโลยี](#technology-stack)
- [เริ่มต้นใช้งาน](#getting-started)
  - [ติดตั้งและรันระบบ](#development-setup)
  - [ฐานข้อมูลและข้อมูลทดสอบ](#database-and-test-data)
- [ขั้นตอนใช้งาน Git](#git-workflow)
- [NCR mock users](#ncr-mock-users)
- [NCR permissions และลำดับงาน](#ncr-permissions)
- [เอกสาร NCR](#ncr-documentation)
- [License](#license)

## Technology stack

- **Backend:** PHP (`^7.3|^8.0`), Laravel 8, Eloquent ORM, Blade
- **Frontend:** Tailwind CSS 3, Alpine.js 3, Laravel Mix 6, Webpack 5, PostCSS
- **Database:** MySQL `vertex_pl` สำหรับ Development และ MySQL `vertex_pl_test` (แยกต่างหาก) สำหรับ Automated tests
- **Authentication and authorization:** Laravel Sanctum และ Spatie Laravel Permission
- **Integrations:** Maatwebsite Excel สำหรับไฟล์ Excel, mPDF สำหรับ PDF, SweetAlert2 สำหรับ dialogs
- **Testing and quality:** PHPUnit 9, Node.js built-in test runner (`npm run test:theme`), Larastan/PHPStan (`composer analyse`)
- **Asset commands:** `npm run dev` สำหรับ build ระหว่างพัฒนา และ `npm run prod` สำหรับ production build

## Getting started

### Development setup

```bash
composer install
php artisan config:clear
php artisan cache:clear
php artisan migrate
php artisan serve
```

### Database and test data

#### Seed ข้อมูลพื้นฐาน

การสร้างข้อมูลพื้นฐานทั้งหมด (roles, permissions, NCR master data และ settings) และใน `local`/`testing` จะสร้างหน่วยงานพร้อม mock users ของ `DepartmentUsersSeeder` ด้วย (รันซ้ำได้):

```bash
php artisan db:seed --class=DatabaseSeeder
```

#### ฐานข้อมูลสำหรับ Automated tests

`php artisan test` ใช้ MySQL `vertex_pl_test` บน server เดียวกับ `.env` (กำหนดใน `phpunit.xml`) เทสต์ที่ใช้ `RefreshDatabase` จะล้างเฉพาะฐานข้อมูลนี้ และ `tests/CreatesApplication.php` จะหยุดทันทีถ้า connection ไม่ใช่ `vertex_pl_test` ต้องสร้างฐานข้อมูลก่อนรันครั้งแรก:

```sql
CREATE DATABASE vertex_pl_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

ห้ามใช้ `migrate:fresh`, `db:wipe` หรือ `migrate:reset` กับ `vertex_pl` (ดู `AGENTS.md`)

#### สร้าง Mock users

กำหนด `VERTEXPL_MOCK_PASSWORD` ใน environment ก่อน แล้วจึงรัน:

```bash
php artisan db:seed --class=NcrMockupSeeder
```

## Git workflow

ใช้คำสั่งต่อไปนี้เพื่อดูสถานะ ตรวจ diff, stage, commit และ push งานขึ้น remote โดยเปลี่ยนข้อความ commit ให้สื่อถึงสิ่งที่แก้ไขจริง

1. ตรวจ branch และไฟล์ที่เปลี่ยน:

   ```bash
   git status
   git diff
   ```

2. Stage เฉพาะไฟล์ที่ต้องการบันทึก (ระบุ path; `git add` เปล่า ๆ จะไม่เพิ่มไฟล์):

   ```bash
   git add resources/views/ncr/form.blade.php
   ```

   ตรวจรายการที่ staged ก่อน commit:

   ```bash
   git diff --cached
   git status
   ```

3. สร้าง commit พร้อมข้อความอธิบาย:

   ```bash
   git commit -m "Update NCR form helper text"
   ```

   หาก Git เปิด editor ให้พิมพ์ข้อความที่บรรทัดแรก แล้วบันทึกและปิด editor (เช่น Vim ใช้ `i`, พิมพ์ข้อความ, `Esc`, `:wq`, `Enter`).

4. ตรวจสอบว่า commit ถูกสร้างและ working tree สะอาด:

   ```bash
   git log -1 --oneline
   git status
   ```

5. เมื่อต้องการส่ง commit ไปยัง remote ของ branch ปัจจุบัน:

   ```bash
   git push
   ```

`git add` บันทึกไฟล์เข้า staging area เท่านั้น; `git commit` สร้าง commit ในเครื่อง; `git push` ส่ง commit ไปยัง remote. คำเตือนว่า `LF will be replaced by CRLF` เป็นการแจ้งเรื่อง line ending ตามการตั้งค่า Git บนเครื่อง ไม่ได้หมายความว่า `git add` ล้มเหลว

## NCR mock users

หน้า `/dev` ใช้ได้เฉพาะ `APP_ENV=local` หรือ `testing` และแสดงบัญชีที่ active ซึ่งมี email ลงท้าย `@mock.vertexpl.local` หรือ role `Super Admin` / `Administrator`.
แต่ละบัญชีแสดง email ที่ใช้ระบุตัวผู้ใช้, Role ระบบ, หน่วยงาน และตำแหน่งในหน่วยงาน โดยจัดกลุ่มตามหน่วยงานเรียงตามชื่อ และกลุ่มผู้ดูแลระบบ (Administrator) อยู่บนสุดเสมอ
กด **เข้าใช้บัญชีนี้** เพื่อเข้าสู่ระบบเป็นบัญชีนั้นทันทีโดยไม่ต้องกรอกรหัสผ่าน; ระบบใช้สิทธิ์เดิมของบัญชีและบันทึก audit action `auth.login.dev`.
หากไม่มีบัญชีจะแสดงคำแนะนำให้สร้าง mock users ด้วย `NcrMockupSeeder` หรือ `NcrReporterUsersSeeder` ตามขั้นตอนด้านล่าง
ทั้ง GET และ POST ของ `/dev` จะตอบ 404 ใน environment อื่น ส่วน `/login` ใช้รหัสผ่านตามปกติ

| ตำแหน่ง/หน้าที่ในชุดทดสอบ | บทบาทในหน่วยงาน | หน่วยงาน | User account | Role ในระบบ |
|---|---|---|---|---|
| กรรมการผู้จัดการ | - | ฝ่ายบริหาร (MGMT) | `plant.manager01@mock.vertexpl.local` | Managing Director |
| รองกรรมการผู้จัดการ | - | ฝ่ายบริหาร (MGMT) | `deputy.managing.director01@mock.vertexpl.local` | Plant Manager + Deputy Managing Director |
| ผจก.แผนกที่เปิด NCR | - | ฝ่ายผลิต (MOCK-NCR-PROD) | `production.manager01@mock.vertexpl.local` | NCR Initial Reviewer + Responsible Department |
| QA | - | ฝ่ายควบคุมคุณภาพ / ประกันคุณภาพ (QC) | `qa.supervisor01@mock.vertexpl.local` | QA |
| ผู้รับผิดชอบ Corrective Action - วิศวกรรม | - | ฝ่ายวิศวกรรม (MOCK-NCR-ENG) | `engineering.staff01@mock.vertexpl.local` | Responsible Department |
| ผู้รับผิดชอบ Corrective Action - คลังสินค้า | - | ฝ่ายคลังสินค้า (MOCK-NCR-WH) | `warehouse.staff01@mock.vertexpl.local` | Responsible Department |
| ผู้รับผิดชอบ Corrective Action - จัดซื้อ | - | ฝ่ายจัดซื้อ (MOCK-NCR-PRC) | `purchasing.coordinator01@mock.vertexpl.local` | Responsible Department |
| ผู้รายงาน | - | ฝ่ายผลิต (MOCK-NCR-PROD) | `production.reporter01@mock.vertexpl.local` | NCR Reporter |

Mock users ทั้งหมดใช้รหัสผ่านจาก `VERTEXPL_MOCK_PASSWORD` ส่วนบัญชีผู้ดูแลระบบใช้ค่าจาก `VERTEXPL_ADMIN_PASSWORD`

### NCR Reporter สำหรับวิศวกรรม จัดซื้อ และคลังสินค้า

`NcrReporterUsersSeeder` เพิ่มบัญชี NCR Reporter 15 บัญชี (หน่วยงานละ 5 บัญชี) โดยกำหนดบทบาทในหน่วยงานเป็น `MEMBER` และอ่านรหัสผ่านจาก `VERTEXPL_ADMIN_PASSWORD` โดยตรง บัญชีเหล่านี้เป็น mock users ในโดเมน `@mock.vertexpl.local` และ seeder จะหยุดโดยไม่แก้ไขข้อมูลหากพบ username ซ้ำ

หากยังไม่มีหน่วยงาน mock ให้รัน `NcrMockupSeeder` ก่อน จากนั้นรัน:

```bash
php artisan db:seed --class=NcrReporterUsersSeeder
```

| หน่วยงาน | User accounts |
|---|---|
| วิศวกรรม | `eng01`–`eng05`@mock.vertexpl.local |
| จัดซื้อ | `prc01`–`prc05`@mock.vertexpl.local |
| คลังสินค้า | `wh01`–`wh05`@mock.vertexpl.local |

### ผู้ใช้หน่วยงานละ 2 บัญชี (หัวหน้า + สมาชิก)

`DepartmentUsersSeeder` สร้างหน่วยงาน 11 หน่วยงานตาม `docs/แผนก.md` (หากยังไม่มี) และบัญชีหน่วยงานละ 2 บัญชี รวม 22 บัญชี รหัสผ่านอ่านจาก `VERTEXPL_ADMIN_PASSWORD`
seeder นี้รันซ้ำได้ บัญชีหรือหน่วยงานที่มีอยู่แล้วจะถูกข้าม ถ้าไม่ได้ตั้งรหัสผ่านจะข้ามทั้ง seeder และจะไม่ทำงานนอก `local`/`testing` (`DatabaseSeeder` เรียกใช้ให้อัตโนมัติ)

```bash
php artisan db:seed --class=DepartmentUsersSeeder
```

| บัญชี | บทบาทในหน่วยงาน | Role ในระบบ |
|---|---|---|
| `<code>.head@mock.vertexpl.local` | หัวหน้าหน่วยงาน (`DEPARTMENT_HEAD`) | NCR Reporter + Responsible Department |
| `<code>.member@mock.vertexpl.local` | สมาชิก (`MEMBER`) | NCR Reporter |

`<code>` คือรหัสหน่วยงานตัวพิมพ์เล็ก: `she`, `pur`, `hrd`, `it`, `acc`, `qa`, `prod`, `log`, `rnd`, `eng`, `lab`

## NCR permissions และลำดับงาน

### Permission list

ระบบมี NCR permissions 15 รายการ เรียงตามลำดับการใช้งานดังนี้:

| ลำดับ | Permission | การใช้งาน | ผู้ใช้งานหลัก |
|---:|---|---|---|
| 1 | `ncr.view` | ดูรายการและรายละเอียด NCR ที่เกี่ยวข้องกับตนเอง | ทุกบทบาทใน NCR |
| 2 | `ncr.view.all` | ดู NCR ทุกใบ (ไม่จำกัดตามการมองเห็น) รวมคิว Initial Review | ผู้บริหาร / QA |
| 3 | `ncr.create` | สร้างรายงาน NCR ฉบับร่าง | NCR Reporter |
| 4 | `ncr.update` | แก้ไขฉบับร่างหรือ NCR ที่ถูกส่งกลับ | NCR Reporter |
| 5 | `ncr.submit` | ส่ง NCR เข้ากระบวนการตรวจสอบ | NCR Reporter |
| 6 | `ncr.review` | ตรวจสอบความครบถ้วนของรายงาน | NCR Initial Reviewer / QA |
| 7 | `ncr.disposition.manage` | เสนอหรือแก้ไข Disposition และกำหนดหน่วยงานรับผิดชอบ | NCR Initial Reviewer / QA |
| 8 | `ncr.disposition.approve` | อนุมัติหรือปฏิเสธ Disposition | Plant Manager / Deputy Managing Director (บุคคลเดียวกัน) |
| 9 | `ncr.action.manage` | จัดทำ แก้ไข และดำเนินการ Corrective Action ตาม workflow; ผู้อนุมัติแผนคือหัวหน้าแผนกที่รับผิดชอบ (ไม่มี permission แยก) | หัวหน้า/สมาชิกแผนกที่รับผิดชอบ |
| 10 | `ncr.destruction.approve` | อนุมัติหรือปฏิเสธการทำลายเฉพาะกรณี `Disposition = S/SCRAP` | Managing Director |
| 11 | `ncr.action.verify` | ตรวจยืนยันผลการดำเนิน Corrective Action | QA / Action Verifier |
| 12 | `ncr.qa.followup` | ติดตามผลหลังการดำเนินการ | QA |
| 13 | `ncr.close` | อนุญาตให้ QA Follow-up ผล `EFFECTIVE` ปิด NCR เป็น `CLOSED` | QA |
| 14 | `ncr.report` | ดูรายงาน สรุป และข้อมูลวิเคราะห์ NCR | ผู้บริหาร / QA |
| 15 | `ncr.master.manage` | จัดการข้อมูลหลักของ NCR | ผู้ดูแลระบบ |

### Permission flow

ลำดับงานหลัก:

```text
ncr.create
→ ncr.update
→ ncr.submit
→ ncr.review
→ ncr.disposition.manage
→ ncr.disposition.approve
→ ncr.action.manage (หัวหน้าแผนกที่รับผิดชอบอนุมัติแผน)
```

หลังหัวหน้าแผนกที่รับผิดชอบอนุมัติ Corrective Action:

- `Disposition != S/SCRAP` → ดำเนิน Corrective Action ต่อได้
- `Disposition = S/SCRAP` → ต้องผ่าน `ncr.destruction.approve` โดยกรรมการผู้จัดการก่อน

ขั้นตอนหลังดำเนินการ:

```text
ncr.action.verify
→ ncr.qa.followup
→ CLOSED เมื่อผล EFFECTIVE และผู้ใช้มี ncr.close
```

ไม่มี route ปิดงานแยก: `ncr.close` เป็น permission เพิ่มเติมที่ตรวจในคำสั่งบันทึก QA Follow-up เมื่อเลือก `EFFECTIVE`

`ncr.view`, `ncr.report` และ `ncr.master.manage` เป็นสิทธิ์ประกอบ ไม่ใช่คำสั่งเปลี่ยนสถานะโดยตรง

## NCR documentation

Current source of truth: [NCR current workflow flowchart](docs/NCR-CURRENT-FLOWCHART.md).

Historical source documents and earlier proposals are retained in [NCR documentation archive](docs/NCR-DOCUMENTATION.md) for audit only.

## License

This project uses the Laravel framework, which is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
