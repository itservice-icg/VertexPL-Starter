# ตรวจสอบ Permission สำหรับผู้ใช้งาน NCR

วันที่ตรวจ: 14/10/2026  
ขอบเขต: สิทธิ์เข้าหน้า NCR, ขอบเขตการมองเห็นรายงาน, การเปลี่ยนสถานะ, การจัดการ Corrective Action, ไฟล์แนบ และ role เริ่มต้นจาก Seeder  
ผลลัพธ์นี้เป็นการตรวจโค้ดและทดสอบเฉพาะที่ระบุไว้ ยังไม่ได้แก้ Permission หรือข้อมูลบัญชีในระบบจริง

## สรุปผล

พบจุดที่ควรแก้หรือยืนยันนโยบาย 4 เรื่อง เรียงตามผลกระทบ:

1. **สูง — ผู้มี `ncr.view` ทุกคนเห็น NCR ทุกหน่วยงานที่อยู่ใน `INITIAL_REVIEW`** แม้ไม่มี `ncr.review` และไม่เกี่ยวข้องกับรายงานนั้น
2. **สูง — หลาย role สร้าง NCR ได้ แต่ไม่มีสิทธิ์แก้ไขหรือส่งตรวจ** ทำให้ Draft ที่ตนสร้างเองดำเนินต่อไม่ได้
3. **กลาง — `ncr.view.all` ถูกใช้เป็นสิทธิ์ข้ามขอบเขต แต่ไม่ได้ประกาศใน Seeder** จึงไม่มีให้เลือกผ่าน Role Permission Matrix หลังติดตั้ง/seed ตามปกติ
4. **ต่ำ — มี `ncr.report` ใน role เริ่มต้น แต่ไม่พบ route หรือหน้ารายงานที่ตรวจสิทธิ์นี้** จึงเป็นสิทธิ์ที่ยังไม่มีผลการใช้งานชัดเจน

ไม่พบช่องทางข้าม permission ที่ยืนยันได้จาก routes/controller สำหรับการเปลี่ยน workflow ในขอบเขตที่ตรวจ: endpoint ถูกคุมด้วย middleware และ service ยังตรวจเจ้าของ/หน่วยงาน/สถานะตามกรณี

## Permission และ Role ปัจจุบัน

| Role จาก `NcrFoundationSeeder` | สิทธิ์ NCR หลัก | ข้อสังเกต |
| --- | --- | --- |
| NCR Reporter | ดู, สร้าง, แก้ไข, ส่งตรวจ | ชุดสิทธิ์ครบสำหรับผู้แจ้ง |
| NCR Initial Reviewer | ดู, สร้าง, ตรวจ Initial Review, จัดการ Disposition | สร้างได้ แต่ไม่มีแก้ไข/ส่งตรวจ |
| Plant Manager | ดู, สร้าง, อนุมัติ Disposition, `ncr.report` | สร้างได้ แต่ไม่มีแก้ไข/ส่งตรวจ |
| Deputy Managing Director | ดู, `ncr.report` (หมายเหตุ 2026-12-10: การอนุมัติ Action เป็นของหัวหน้าแผนกที่รับผิดชอบ ไม่ใช่ role นี้) | ไม่มีสิทธิ์สร้าง |
| Managing Director | ดู, อนุมัติทำลาย, `ncr.report` | ไม่มีสิทธิ์สร้าง |
| Responsible Department | ดู, จัดการ Action, สร้าง | สร้างได้ แต่ไม่มีแก้ไข/ส่งตรวจ |
| Action Verifier | ดู, ตรวจ Action, สร้าง | สร้างได้ แต่ไม่มีแก้ไข/ส่งตรวจ |
| QA | ดู, สร้าง, Initial Review/Disposition, ตรวจ Action, QA Follow-up, ปิด NCR, `ncr.report` | สร้างได้ แต่ไม่มีแก้ไข/ส่งตรวจ |

บทบาททั้งหมดข้างต้นต้องมี `ncr.view` เพื่อเข้า index/show และการดาวน์โหลด PDF/ไฟล์แนบ โดย Super Admin ได้ทุก permission จาก `RolePermissionSeeder` ส่วน `Administrator` เริ่มต้นได้ `ncr.view` แต่ไม่มี `ncr.view.all` หรือ `ncr.master.manage` ตาม Seeder ปัจจุบัน

## รายการที่ควรแก้

### 1. จำกัดคิว Initial Review ให้ผู้มีหน้าที่ตรวจ

**ระดับ: สูง / ความเสี่ยงด้านการเปิดเผยข้อมูล**

`NcrVisibilityService` เพิ่ม NCR ทุกใบที่สถานะ `INITIAL_REVIEW` เมื่อผู้ใช้มี **อย่างใดอย่างหนึ่ง** ระหว่าง `ncr.review` หรือ `ncr.view` (`app/Services/NcrVisibilityService.php:29`) แต่ role ปกติหลาย role ได้ `ncr.view` (`database/seeders/NcrFoundationSeeder.php:24-31`) ทำให้ผู้ดูทั่วไปที่ไม่ใช่ผู้ตรวจสามารถเปิดรายละเอียด NCR ในคิวนี้ข้ามหน่วยงานได้

**ข้อเสนอ:** ให้ `ncr.review` เป็นสิทธิ์ที่เพิ่มการมองเห็นคิว Initial Review โดยตรง ส่วน `ncr.view` คงการมองเห็นตามผู้แจ้ง ผู้รับผิดชอบ ผู้ตรวจเดิม และหน่วยงานที่เกี่ยวข้อง หากธุรกิจตั้งใจให้ผู้ใช้ทุกคนที่ดู NCR เห็นคิวนี้ ให้บันทึกเป็นนโยบายที่ยืนยันชัดเจนและเพิ่ม regression test รองรับ

**Test ที่ควรเพิ่ม:** ผู้ใช้ที่มีเพียง `ncr.view` และไม่เกี่ยวข้องกับ NCR ต้องเปิด NCR สถานะ `INITIAL_REVIEW` ไม่ได้; ผู้มี `ncr.review` เห็นและตรวจได้; ผู้ที่เคยตรวจยังเห็นประวัติที่ตนเกี่ยวข้องตามเดิม

### 2. ทำให้สิทธิ์สร้าง NCR ใช้งานได้ครบวงจร

**ระดับ: สูง / งานผู้ใช้ติดค้างเป็น Draft**

`createDraft()` กำหนดผู้สร้างเป็น `reporter_id` และ current owner (`app/Services/NcrWorkflowService.php:46`) ส่วนการแก้และส่งตรวจตรวจว่าเป็นเจ้าของรายงาน (`:57`, `:70`) ขณะที่ `NcrReportController` แยก `ncr.create`, `ncr.update` และ `ncr.submit` เป็นคนละ permission (`app/Http/Controllers/NcrReportController.php:36-39`)

role `NCR Initial Reviewer`, `Plant Manager`, `Responsible Department`, `Action Verifier` และ `QA` มี `ncr.create` แต่ไม่มีทั้ง `ncr.update` และ `ncr.submit` ใน Seeder (`database/seeders/NcrFoundationSeeder.php:25-31`) ผู้ใช้ role เหล่านี้จึงสร้าง Draft ของตนได้ แต่กลับมาแก้หรือส่งตรวจไม่ได้ เว้นแต่จะมี role อื่นซ้อนอยู่

**ข้อเสนอ:** ตัดสินใจตามนโยบายว่าใครเป็นผู้แจ้ง NCR: ถ้าทุกกลุ่มสร้างได้ ให้เพิ่ม `ncr.update` และ `ncr.submit` ให้ชุด role ที่อนุญาต; ถ้าการสร้างสงวนให้ Reporter ให้เอา `ncr.create` ออกจาก role อื่น โดยแยก role แบบ “สร้างรายงาน” ออกจาก “ตรวจ/อนุมัติ” ให้ชัดเจน

**Test ที่ควรเพิ่ม:** ทดสอบ role matrix แบบราย role ตั้งแต่ GET create → POST store → edit Draft ของตน → submit และยืนยันว่าแก้/ส่ง Draft ของผู้อื่นไม่ได้

### 3. ประกาศ `ncr.view.all` ให้จัดการได้จากระบบ

**ระดับ: กลาง / ความไม่สอดคล้องของ Permission Matrix**

`NcrVisibilityService` รองรับ `ncr.view.all` เพื่อข้าม scope รายงาน (`app/Services/NcrVisibilityService.php:13`) แต่ไม่พบชื่อนี้ในรายการ permission ของ `RolePermissionSeeder` (`database/seeders/RolePermissionSeeder.php:18-59`) หรือการสร้าง permission ใน `NcrFoundationSeeder` (`:22-32`) ดังนั้น role editor จะไม่มี permission นี้ให้เลือกหลัง seed ตามปกติ แม้ service จะรองรับแล้ว

**ข้อเสนอ:** ถ้าต้องการ role สำหรับผู้ตรวจสอบ/ผู้บริหารที่ดู NCR ได้ทั้งหมด ให้ประกาศ permission พร้อมคำอธิบายภาษาไทยใน seeder และทดสอบการ assign ผ่าน Role UI กับ scope; ถ้าไม่ต้องการความสามารถนี้ ให้เอา branch ดังกล่าวออกเพื่อลดกฎที่ไม่มีทางตั้งค่า

### 4. ทบทวน `ncr.report`

**ระดับ: ต่ำ / ความชัดเจนในการดูแลสิทธิ์**

Seeder ให้ `ncr.report` แก่ Plant Manager, Deputy Managing Director, Managing Director และ QA แต่ค้นไม่พบ route, controller หรือ view ที่ใช้ permission นี้เป็น guard ในโค้ดปัจจุบัน

**ข้อเสนอ:** ถ้ายังไม่มีหน้ารายงาน ให้ถอด permission ออกจาก role เริ่มต้นจนกว่าจะมีฟีเจอร์; ถ้ามีแผนรายงาน ให้กำหนด endpoint และทดสอบ authorization ก่อนเปิดใช้

## ส่วนที่ตรวจแล้วว่ามีการคุมอยู่

- NCR index/show/PDF/ไฟล์แนบต้องมี `ncr.view`; การเข้าถึงรายงานยังผ่าน `NcrVisibilityService` ไม่ได้อาศัยการซ่อนปุ่มอย่างเดียว (`NcrReportController.php:35`, `NcrVisibilityService.php:10-40`)
- create, update, submit, review, approve, action, verification และ QA Follow-up ถูกแยก permission ระดับ endpoint ใน controller (`NcrReportController.php:35-47`)
- แก้/ส่ง NCR จำกัดเจ้าของและสถานะใน workflow; จัดการ Action ตรวจหน่วยงานที่รับผิดชอบและสิทธิ์ `ncr.action.manage` (`NcrWorkflowService.php:57`, `:70`, `:757-760`)
- ดาวน์โหลดไฟล์แนบตรวจทั้งสิทธิ์มองเห็น NCR และความสัมพันธ์ของไฟล์กับ NCR นั้น (`NcrReportController.php:168`, `:261-267`)
- `EFFECTIVE` จะปิด NCR ได้ต่อเมื่อผู้ใช้มีทั้ง `ncr.qa.followup` สำหรับ endpoint และ `ncr.close` เพิ่มเติม (`NcrReportController.php:243-249`)
- การจัดการทะเบียนกลาง NCR ถูกจำกัดด้วย `ncr.master.manage` (`NcrMasterDataController.php:13`)

## ลำดับการดำเนินการที่แนะนำ

1. ยืนยันนโยบายการมองเห็นคิว Initial Review และสิทธิ์สร้าง NCR ของแต่ละกลุ่มผู้ใช้
2. ปรับ visibility scope และ role mapping ให้ตรงนโยบาย พร้อมเพิ่ม test สำหรับ unrelated user และสถานะทุกช่วง
3. สร้างหรือถอด `ncr.view.all` ตามข้อสรุป และเคลียร์ permission cache/ตรวจ Role UI
4. ลบหรือผูก `ncr.report` กับหน้ารายงานจริง
5. ตรวจบัญชีและ role ที่ใช้งานจริงในระบบก่อน deploy เพื่อไม่ให้การเปลี่ยน Seeder กระทบบัญชีที่ถูกกำหนด role ไว้เอง

## การตรวจสอบ

ตรวจ source ของ routes, controller middleware, `NcrVisibilityService`, `NcrWorkflowService`, role seeders, role editor และ feature tests ที่เกี่ยวข้อง

| คำสั่ง | ผล |
| --- | --- |
| `php artisan test --filter=NcrAuthorizationTest` | ผ่าน 2 tests |
| `php artisan test --filter=NcrResourceAuthorizationTest` | ผ่าน 6 tests |
| `php artisan test --filter=NcrPhaseFourTest` | ผ่าน 26 tests |
| `php artisan test --filter=NcrPhaseFiveTest` | ผ่าน 23 tests เมื่อรันเดี่ยว; การรันขนานกับ suite อื่นครั้งแรกเจอไฟล์ fixture หายชั่วคราว จึง rerun เดี่ยวและผ่าน |

**ข้อจำกัด:** tests ปัจจุบันยังไม่มีกรณีตรงสำหรับ `ncr.view` ที่เข้าถึง `INITIAL_REVIEW` ของหน่วยงานอื่น, role ที่มี `ncr.create` แต่ไม่มี update/submit, `ncr.view.all` ที่ขาดจาก Seeder และ `ncr.report` ที่ไม่มี consumer ข้อค้นพบเหล่านี้อ้างจากเส้นทางใน source ปัจจุบัน ไม่ได้ตรวจ permission/role ของบัญชีผู้ใช้จริงในฐานข้อมูล runtime
