# ประเมินความพร้อมรองรับผู้ใช้และข้อมูลจำนวนมากของ NCR

วันที่ประเมิน: 14/10/2026  
ขอบเขต: โค้ด Laravel ปัจจุบัน การอ่าน/เขียน NCR, query และ index, notification, session/cache/queue, และการทดสอบที่มี  
ประเภทการประเมิน: ตรวจ source/configuration แบบ static; ไม่ได้ทำ load test กับเครื่องหรือฐานข้อมูล production

## ข้อสรุป

**จำนวนบัญชีผู้ใช้มากอย่างเดียวไม่ได้ทำให้ระบบใช้ไม่ได้ แต่ยังยืนยันไม่ได้ว่าโค้ดปัจจุบันรองรับผู้ใช้พร้อมกันจำนวนมากหรือข้อมูล NCR ที่โตต่อเนื่องได้โดยไม่ช้า**

พื้นฐานของระบบเหมาะกับการเริ่มใช้งานจริงระดับองค์กรขนาดเล็กถึงกลาง: รายการ NCR และงานมี pagination, หน้ารายการหลัก eager load ความสัมพันธ์ที่ใช้, มี index/FK สำคัญ, และการเปลี่ยนสถานะใช้ transaction, row lock และ `version_no` ป้องกันการเขียนทับกัน อย่างไรก็ตาม มีจุดที่โหลดข้อมูลไม่จำกัดและงานบางส่วนยังทำใน request เดียวกับผู้ใช้ จึงควรแก้หรือวัดก่อนรับ concurrent load สูง

คำว่า “ผู้ใช้เยอะ” ต้องแยกเป็น 3 ปริมาณ เพราะผลกระทบต่างกัน:

- **บัญชีผู้ใช้ทั้งหมด:** กระทบ selector ที่โหลดผู้ใช้ทุกคน และ permission joins เป็นหลัก
- **ผู้ใช้พร้อมกัน:** กระทบ PHP workers, database connections/locks, session/cache และการทำงาน synchronously
- **จำนวน NCR/ประวัติ/รายการอ้างอิง:** กระทบ query, search, index, dashboard และ payload ของฟอร์ม

## จุดแข็งที่มีอยู่

| ส่วน | สิ่งที่พบในโค้ด | ผลต่อการรองรับโหลด |
| --- | --- | --- |
| NCR List | paginate 15 และ eager load reporter, department, problem type, items (`NcrReportController::index`) | จำกัดแถวที่ render และลด N+1 ในตาราง |
| My Tasks / Notifications / Master Data | paginate 20/15 | ไม่ดึงรายการทั้งหมดในหน้าหลัก |
| Dashboard | จำกัดรายการล่าสุด 15 และ eager load reporter/items | จำนวนรายการล่าสุดถูกจำกัด แต่ตัวนับยังคำนวณใหม่ทุก request |
| Workflow writes | transaction, `lockForUpdate`, `version_no` และ retry บางจุด | รักษาความถูกต้องเมื่อมีการบันทึกชนกัน; ไม่ได้แปลว่า throughput สูงโดยอัตโนมัติ |
| Database | ใช้ MySQL ได้และ migrations สร้าง unique/FK/index หลายจุด เช่น `ncr_no`, สถานะ, reporter/status, department/status, history ตาม NCR | มีฐาน index สำหรับงานหลัก |
| File access | ตรวจ visibility/ความสัมพันธ์ไฟล์ก่อนดาวน์โหลด และไฟล์เก็บใน local disk ตาม config | ต้องวาง shared storage หากมี web หลายเครื่อง |

## จุดเสี่ยงเมื่อข้อมูลและ concurrent requests เพิ่มขึ้น

### สูง: โหลดรายการอ้างอิงและผู้ใช้ทั้งหมด

- `NcrReportController::options()` โหลดหน่วยงาน, master data, สินค้า, ลูกค้า และผู้ขายด้วย `get()` ทั้งหมด และ `referenceOptions()` ก็ไม่ paginate/search
- หน้า `show()` โหลดผู้ใช้ active ทุกคนพร้อมแผนกเป็น `$actionOwners` (`NcrReportController::show()`)
- `UserController` โหลด role และหน่วยงาน active ทั้งหมดในหน้าสร้าง/แก้ไขผู้ใช้

เมื่อทะเบียนสินค้า/ลูกค้า/ผู้ใช้โต ฟอร์มสร้าง/แก้ NCR และรายละเอียด NCR จะมี query, memory use, HTML/JSON payload และเวลา render เพิ่มตามจำนวนแถว แม้จำนวน NCR ต่อหน้าจะ paginate อยู่แล้ว

**แนวทาง:** เปลี่ยนตัวเลือกสินค้า/ลูกค้า/ผู้ขาย/ผู้รับผิดชอบเป็นค้นหาแบบ server-side และจำกัดผลต่อคำค้น; โหลดเฉพาะข้อมูลที่จำเป็นกับ action/state ปัจจุบัน; กำหนดเพดาน/แบ่งหน้าใน UI ผู้ใช้และหน่วยงานถ้ารายการโต

### สูง: Notification ทำงานใน request เดียวและเขียนทีละแถว

`CreateNcrNotification` เป็น listener ปกติที่ไม่ได้ implement `ShouldQueue`; เมื่อเปลี่ยน workflow จะ query ผู้ใช้ active ในหน่วยงานแล้ววน `NcrNotification::create()` ทีละคน (`app/Listeners/CreateNcrNotification.php`). ถ้าหน่วยงานมีผู้รับจำนวนมาก การตอบกลับของ workflow จะช้าตามจำนวนผู้รับ และ notification inserts เพิ่มภาระ DB ใน request เดียว

`.env.example` ตั้ง `QUEUE_CONNECTION=sync`; นี่เป็นค่าเริ่มต้นตัวอย่าง ไม่ได้ยืนยันค่า production จริง

**แนวทาง:** พิจารณาส่ง notification หลัง transaction commit ผ่าน queue worker และ batch insert เมื่อ semantics/audit รองรับ; ตรวจจำนวนผู้รับจริงและ duplicate behavior ก่อนเปลี่ยน

### กลาง: Search และการเรียงวันที่ยังไม่เหมาะกับตารางใหญ่

- ค้น NCR ใช้ `LIKE '%term%'` กับเลข NCR, ชื่อ/รหัสสินค้าใน `ncr_items`, และ `problem_description`; prefix wildcard ทำให้ B-tree index ปกติช่วยได้จำกัด
- กรองวันด้วย `whereDate(report_date, ...)` และเรียงตาม `report_date`/`id`; migration หลักที่ตรวจไม่ประกาศ index สำหรับ `report_date`
- Visibility scope ประกอบด้วยเงื่อนไข `OR` หลายชุดและ relationship existence queries; cost จะโตตาม rows และสัดส่วนข้อมูลที่ผู้ใช้มองเห็น

**แนวทาง:** ใช้ `EXPLAIN` กับ query จริงบน production-like MySQL; เพิ่ม composite indexes ตาม query plan/ตัวกรองที่ใช้จริง; แยก full-text หรือปรับ search strategy เฉพาะเมื่อผลวัดยืนยันว่าค้นหาคือ bottleneck

### กลาง: Dashboard คำนวณ aggregate ใหม่ทุกครั้ง

`NcrDashboardController` คำนวณจำนวนตามสถานะ, จำนวนเปิด, จำนวนเกินกำหนด และรายการล่าสุดในทุก request โดย scope visibility เดียวกัน (`app/Http/Controllers/NcrDashboardController.php`). ไม่มี cache หรือ snapshot สำหรับตัวเลขเหล่านี้ใน controller

**แนวทาง:** วัด query duration/แผน query ก่อน; หาก dashboard เป็นภาระ ให้ cache ตัวเลขช่วงสั้นหรือปรับ aggregate/index โดยกำหนด invalidation และความสดของข้อมูลให้ชัด

### กลาง: การสร้างเลข NCR ล็อก sequence ร่วมกัน

`NcrNumberService::next()` ล็อกแถว `document_sequences` ของประเภท NCR และปีเดียวกันด้วย `lockForUpdate()` เพื่อให้เลขไม่ซ้ำ การสร้าง NCR พร้อมกันจึงผ่านจุด serialize เดียวกันต่อปี ซึ่งเป็น trade-off เพื่อความถูกต้อง อาจกลายเป็นคอขวดหากมี create requests หนาแน่นมาก

**แนวทาง:** คงการล็อกไว้จนกว่าจะมีผล load test; วัด lock wait/transaction duration ตอน burst create ก่อนเลือกวิธี sequence แบบอื่น

### กลาง: Files/session/cache แบบ local ไม่รองรับหลาย web nodes โดยตรง

ตัวอย่าง environment ตั้ง `SESSION_DRIVER=file`, `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync`; filesystem สำหรับ session/cache และไฟล์แนบเป็น local ใน config ปัจจุบัน หากกระจาย web app หลายเครื่อง เครื่องอื่นจะไม่เห็น session/cache/file ของกันและกันโดยอัตโนมัติ

**แนวทาง:** single-node ใช้งาน local ได้ตามภาระ; หาก scale-out ให้กำหนด shared Redis/database session/cache, queue backend และ shared object/file storage พร้อม backup/retention โดยยึดค่าจริงของ deployment

## ประเด็นที่ยังไม่มีหลักฐานยืนยัน

- ไม่ทราบจำนวนบัญชี, concurrent users, requests/second, NCR ต่อปี, จำนวนรายการอ้างอิง, ขนาด/จำนวนไฟล์, SLA หรือสเปกเครื่องและฐานข้อมูล production
- ไม่มีผล load test, query plan จากข้อมูล production-like, database slow query log หรือการวัด PHP worker saturation ในหลักฐานที่ตรวจ
- Automated tests ใช้ SQLite in-memory ตาม `phpunit.xml`; จึงไม่ยืนยัน MySQL query plans, row-lock wait/deadlock behavior หรือ throughput production
- `.env.example` เป็นตัวอย่างสำหรับตั้งต้นเท่านั้น ไม่ใช่หลักฐานว่า production ใช้ file session/cache หรือ sync queue

ดังนั้นไม่ควรแปลงข้อสังเกต static เป็นตัวเลข “รองรับได้กี่ users” โดยไม่มีการวัด

## แผนเตรียมใช้งานจริงตามลำดับ

1. **กำหนดเป้าหมายโหลด:** จำนวนบัญชีทั้งหมด, concurrent users ช่วงปกติ/พีค, อัตราสร้าง/อัปเดต NCR, จำนวน NCR ต่อปี, ขนาดไฟล์ และ response-time เป้าหมาย
2. **ลดการโหลดไม่จำกัด:** ทำ reference/user selectors ให้ค้นหาและจำกัดผล; ตรวจทุกหน้า NCR ที่ใช้ `get()` กับ master/user lists
3. **วัด baseline:** เตรียมข้อมูลจำลองที่มีขนาดใกล้ production, เก็บ response time/CPU/RAM/DB connections/slow queries/lock waits; ทดสอบรายการ, search, dashboard, create burst, workflow submit/approve, notification และดาวน์โหลด PDF
4. **ปรับ query ตามหลักฐาน:** `EXPLAIN` query ที่ช้า แล้วเพิ่ม index หรือปรับ filter/search; ทดสอบผล migration กับ MySQL รุ่นเดียวกับ production
5. **แยกงานเบื้องหลังและ storage:** ตั้ง queue worker สำหรับ notification/งานหนัก, ใช้ shared cache/session/storage เมื่อ scale-out และติดตาม failed jobs
6. **ทดสอบซ้ำและกำหนด capacity:** ทดสอบทั้ง steady load และ burst, ตรวจ error rate/deadlocks/response percentiles แล้วค่อยกำหนดจำนวน PHP workers และ database connections

## คำตัดสิน

**พร้อมให้กลุ่มผู้ใช้เริ่มใช้งานแบบค่อยเป็นค่อยไปได้ แต่ยังไม่มีหลักฐานพอรับรองการใช้งานพร้อมกันจำนวนมากหรือการ scale-out จากโค้ด/config ที่ตรวจ** ก่อนเปิดใช้วงกว้าง ควรจัดการ selector ที่โหลดไม่จำกัดและทดสอบ load บน MySQL/สภาพแวดล้อมใกล้ production เป็นลำดับแรก

การประเมินนี้ไม่ได้แก้ code/config, ไม่ได้เปลี่ยนฐานข้อมูล และไม่ใช่ capacity certification
