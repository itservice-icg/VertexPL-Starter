# VertexPL NCR — สถานะโครงการ (รวมศูนย์)

อัปเดต: 2026-12-28 · เอกสารนี้แทน HANDOFF, SUMMARY, อ่าน, Permission Review, Scale Readiness, User Improvement Plan และ Proposal 2 ฉบับ (ลบแล้ว กู้ได้จาก git history)

**ลำดับการอ่าน:** กติกา workflow ปัจจุบัน → [NCR-CURRENT-FLOWCHART.md](NCR-CURRENT-FLOWCHART.md) · คำศัพท์ → `../CONTEXT.md` · แผนและความเสี่ยง → [planning/](planning/) · เอกสารเก่าเพื่อ audit เท่านั้น → [NCR-DOCUMENTATION.md](NCR-DOCUMENTATION.md)

## 1. ข้อตกลงที่ยืนยันแล้ว

- 1 NCR = 1 สินค้า = 1 ลูกค้า (จัดการรายการเดียวโดยตั้งใจ ไม่ต้องทำหลายสินค้า)
- ผู้อนุมัติ Corrective Action = หัวหน้าแผนกที่รับผิดชอบ (ยึดตามโค้ด ไม่ใช่รองกรรมการผู้จัดการ)
- คิว Initial Review เห็นเฉพาะผู้ตรวจ (`ncr.review`), ผู้แจ้ง และผู้มี `ncr.view.all`
- Role ที่มี `ncr.create` ได้ `ncr.update` + `ncr.submit` ด้วย
- บัญชีในแผนกที่ปิด login ได้แต่สร้าง NCR ไม่ได้ (คงเดิม)
- server เดียว ผู้ใช้ ≤ 100 คน; ไม่ทำ queue/ที่เก็บไฟล์ร่วม, ไม่ส่งอีเมล, เก็บข้อมูลตลอดไป, PDF ใช้รูปแบบปัจจุบัน
- ต้องการส่งออก Excel (ยังไม่ได้กำหนดคอลัมน์/role) — ดู planning/06
- ข้อมูล NCR ใน `vertex_pl` เป็นข้อมูลทดสอบ ล้างได้หลัง backup

## 2. สถานะระบบ (ล่าสุดที่ตรวจ 2026-12-28)

PHPUnit 309/309 ผ่าน (MySQL `vertex_pl_test`, 2026-12-28); ผลตรวจด้านล่างที่เหลือคือ 2026-12-10: Playwright workflow 6/6 (TC01, TC03–TC07), smoke 1/1, `composer analyse` และ theme test ผ่าน

**Workflow ปัจจุบัน** ตัด `SUBMITTED`, `PENDING_QA_CLOSURE`, `CANCELLED` และ Manager closure approval ออกแล้ว (2026-09-28): ส่ง NCR เข้า `INITIAL_REVIEW` ตรง, QA Follow-up ผล `EFFECTIVE` ปิดเป็น `CLOSED` ตรงโดยผู้ใช้ต้องมี `ncr.close` ประวัติเดิมเก็บไว้เป็น audit trail

**งานปรับ UX ที่ทำเสร็จ (แผน 2026-10-14 ครบ 10 ข้อ):** คำอธิบายสถานะ, เจ้าของงาน/งานถัดไป, สถานะย่อย Corrective Action, ความหมายกำหนดเวลา (`dd/mm/yyyy`), หน่วยงานจาก Disposition แบบอ่านอย่างเดียว, ตรวจความพร้อมก่อนส่งตรวจ, ส่งกลับแก้ตรงจุด, หน่วยนับจาก `units`, Reference สินค้า/ลูกค้า/ผู้ขาย (`ncr.master.manage`), ใช้ `ncr_items` เป็นแหล่งข้อมูลสินค้าเดียว (เก็บ snapshot รหัส/ชื่อไว้ต่อรายการ)

**ผลตรวจ Permission (2026-10-14) — ปิดแล้ว:** จำกัดคิว Initial Review ✅ · `ncr.update`/`ncr.submit` ให้ครบ ✅ · ประกาศ `ncr.view.all` ใน `NcrFoundationSeeder` ✅
**ยังเหลือ:** `ncr.report` อยู่ใน role เริ่มต้น แต่ไม่มี route/view ใช้ (ถอดออก หรือผูกกับหน้ารายงานเมื่อมี)

## 3. งานค้าง / ต้องตัดสินใจ

| เรื่อง | หมายเหตุ |
| --- | --- |
| ตรวจ UI หน้า NCR show บนเบราว์เซอร์ (Light/Dark × 1440/375px) | ยังไม่ verify หลัง `ba2798c`, `bee8ac7` ตาม AGENTS.md |
| NCR-UX-011 | stepper เลื่อนแนวนอนบนมือถือ (8 × 102px) |
| `signoff_stage` ดิบใน Sign-off Trace | แปลงเป็นไทยใน `config/ncr.php` (planning/06 ข้อ 2.4); ตาราง `ncr_form_signoffs` ว่าง ไม่มีโค้ดเขียน |
| Playwright | TC09/resume/read-only อ้าง NCR id ตายตัว; ช้าเพราะ login ซ้ำและติดโควต้า Dev Login 10/นาที → เก็บ session ใช้ซ้ำ |
| ส่งออก Excel | รอคอลัมน์และ role |
| วันขึ้นใช้งานจริง, สเปก server, ผู้ดูแล backup | ยังไม่มีคำตอบ (สำคัญเพราะเก็บข้อมูลตลอดไป) |
| หน้า "งานของฉัน" | ยังแสดง NCR ที่ผู้ใช้ *มองเห็น* และไม่ใช่ DRAFT/CLOSED (`NcrTaskController`) ไม่ได้กรองเฉพาะงานที่ต้องทำจริง — ยังไม่มีคำตัดสิน |
| โหลดข้อมูลไม่จำกัด | `options()`/รายการอ้างอิงใช้ `get()` ทั้งหมด; `show()` โหลดผู้ใช้ active ของแผนกที่รับผิดชอบ — ไม่เร่งที่ ≤100 ผู้ใช้ แต่ควรวัดถ้าทะเบียนโต |
| Notification | listener ทำงานใน request เดียว (ไม่ queue) — ยอมรับตาม Q5. ตั้งแต่ 2026-12-21: แจ้งเฉพาะสมาชิกแผนกที่มีสิทธิ์ทำงานต่อ (`ncr.notification_permissions`), ไม่แจ้งผู้ทำ action, ปิด NCR แล้วทำ alert เดิมเป็นอ่านแล้ว, มี badge ใน nav |
| Index/search | `LIKE '%term%'`, `whereDate(report_date)`, ไม่มี index `report_date` — วัดด้วย `EXPLAIN` บน MySQL จริงก่อนแก้ |
| Refactor | `NcrWorkflowService` ~970 บรรทัด; ควรแยกเมื่อมีงานแก้ใหญ่ถัดไป (presenter ของหน้า show แยกแล้วที่ `NcrWorkspacePresenter`) |

> รายการในหัวข้อนี้ที่มาจากเอกสารเก่าและไม่ได้ระบุวันที่ตรวจ ให้ตรวจโค้ดซ้ำก่อนลงมือ

## 4. Deploy และบัญชีทดสอบ

- ทุกครั้งที่ deploy หรือแก้ user/role/department: `php artisan permission:cache-reset` (cache ค้าง → 403 ที่ `/ncr`)
- server ทดสอบ: `APP_ENV` ไม่ใช่ local/testing, `APP_DEBUG=false`, ตรวจ `/dev` ต้องได้ 404, ตั้ง `VERTEXPL_MOCK_PASSWORD` ใหม่ (repo เคย public) และถ้า repo เปลี่ยนเป็น private ผู้ที่ clone ไปแล้วยังมีรหัสเดิม
- บัญชีทดสอบ (`@mock.vertexpl.local`, รหัสผ่านแจ้งแยก): `<รหัสแผนก>.member` ผู้แจ้ง · `<รหัสแผนก>.head` หัวหน้า/อนุมัติแผน · `qa.supervisor01` Initial Review/Follow-up/ปิดงาน · `qa.supervisor02` ตรวจยืนยัน · `deputy.managing.director01` = Plant Manager (Disposition) · `plant.manager01` = กรรมการผู้จัดการ (อนุมัติทำลาย SCRAP)
- รหัสแผนกที่เปิด: she, pur, hrd, it, acc, qa, prod, log, rnd, eng, lab (รายชื่อแผนก: [แผนก.md](แผนก.md) ใช้โดย `DepartmentUsersSeeder`) ห้ามใช้แผนก `MOCK-NCR-*` ที่ปิด
- NCR-2026-00032 มีประวัติ "ส่งกลับแก้ไข" ซ้ำ 5 รอบจาก runner รุ่นเก่า — ไม่กระทบใบอื่น
- ชื่อบทบาทในระบบกับตำแหน่งจริงคลาดกัน (บัญชี `plant.manager01` เป็น Managing Director) — จำไว้เมื่อเขียน test/เอกสาร

## 5. ข้อควรระวังการพัฒนา

- PowerShell 5.1 แยก `git commit -m` ที่มี `"` — ใช้ `git commit -F <file>`
- แก้ class ใน Blade แล้วต้อง `npm.cmd run prod` (CSS ที่ build แล้วถูก track ใน git)
- Test รันบน `vertex_pl_test` เท่านั้น (บังคับใน `tests/CreatesApplication.php`)
- รายการไฟล์ทั้งโปรเจกต์: ใช้ `rg --files` (ไม่เก็บ FILE-INDEX แล้ว เพราะล้าสมัยเร็ว)

## 6. ประวัติเอกสารที่ถูกรวมเข้าไฟล์นี้

| เดิม | สถานะ |
| --- | --- |
| NCR-PROPOSAL-STATUS-REDUCTION / WORKFLOW-CLARITY (2026-09-23) | ดำเนินการครบ 2026-09-28 ผลสรุปอยู่ในหัวข้อ 2 |
| NCR-USER-IMPROVEMENT-PLAN (2026-10-14) | ครบ 10/10 |
| NCR-PERMISSION-REVIEW (2026-10-14) | 3/4 ปิดแล้ว |
| NCR-SCALE-READINESS (2026-10-14) | สรุปในหัวข้อ 3; ข้อ "test ใช้ SQLite" ผิดแล้ว (ใช้ MySQL) |
| อ่าน.md (ประเมินความสับสนของโปรเจกต์) | ข้อ closure/CANCELLED แก้แล้ว; ที่เหลืออยู่ในหัวข้อ 3 |
| HANDOFF-2026-12-02, SUMMARY-2026-12-10 | รวมในหัวข้อ 1–5 |
| NCR-CURRENT-CODE-FLOW-2026-09-21.drawio + ncr_mermaid_to_drawio.py | ลบ: ภาพ flow ก่อนตัดสถานะ และสคริปต์อ่านไฟล์ .md ที่ไม่มีแล้ว |
| FILE-INDEX.md | ลบ: snapshot 2026-10-01 |
