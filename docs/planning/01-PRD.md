# 01 — PRD: ระบบทำอะไรได้บ้าง

ป้ายในเอกสาร: **[มีอยู่จริง]** เห็นในโค้ด · **[สันนิษฐาน]** อนุมานจากโค้ด แต่ยังไม่ยืนยัน · **[ต้องถามเจ้าของ]**

## ระบบนี้คืออะไร
VertexPL เป็นเว็บภายในองค์กรสำหรับจัดการ **NCR (Non-Conformance Report)** หรือรายงานสินค้าหรืองานที่ไม่เป็นไปตามข้อกำหนด ระบบดูแลตั้งแต่การแจ้งปัญหา การตรวจ การอนุมัติวิธีจัดการ การแก้ไข การตรวจยืนยัน ไปจนถึงปิดงาน [มีอยู่จริง: `PRODUCT.md`, `CONTEXT.md`]

**ผู้ใช้หลัก** คือผู้แจ้ง NCR ส่วนผู้ใช้อื่นได้แก่ QA, หัวหน้าแผนก, Plant Manager และกรรมการผู้จัดการ [มีอยู่จริง: `database/seeders/NcrFoundationSeeder.php`]

**กติกาหลัก:** NCR 1 ใบครอบคลุมสินค้า 1 รายการของลูกค้า 1 ราย [มีอยู่จริง: `CONTEXT.md`, migration `add_unique_ncr_report_id_to_ncr_items`]

## ฟีเจอร์ปัจจุบัน

| ฟีเจอร์ | สถานะ | ที่มา |
| --- | --- | --- |
| สร้าง แก้ไข และส่ง NCR พร้อมแนบไฟล์ | ใช้ได้ | `NcrReportController`, `NcrFileUploadService` |
| ตรวจเบื้องต้น (Initial Review) และส่งกลับแก้ไข | ใช้ได้ | `NcrWorkflowService` |
| เสนอและอนุมัติวิธีจัดการ (Disposition) โดย Plant Manager | ใช้ได้ | `NcrWorkflowService` |
| อนุมัติการทำลาย (กรณี SCRAP) โดยกรรมการผู้จัดการ | ใช้ได้ | `NcrDestructionRejectionTest` |
| แผนแก้ไข (Corrective Action) เป็นรอบ ๆ (Cycle) พร้อมบันทึกสำเนาแผน | ใช้ได้ | `NcrCorrectiveActionCycle`, `NcrCorrectiveActionPlanSnapshot` |
| ตรวจยืนยันผลการแก้ไข และ Rework | ใช้ได้ | `NcrActionVerification` |
| QA ติดตามผล (EFFECTIVE / NOT_EFFECTIVE / NEED_MORE_TIME) และปิดงาน | ใช้ได้ | `NcrQaFollowup`, `NcrClosure` |
| PDF ของ NCR ที่ปิดแล้ว | ใช้ได้ | `resources/views/ncr/pdf.blade.php` (mPDF) |
| Dashboard, งานของฉัน (My Tasks), แจ้งเตือนในระบบ | ใช้ได้ | `NcrDashboardController`, `NcrTaskController`, `NotificationController` |
| จัดการผู้ใช้ role แผนก ข้อมูลหลัก ตั้งค่าระบบ และ Audit Log | ใช้ได้ | Controllers ที่เกี่ยวข้อง |
| Light/Dark Mode | ใช้ได้ | `resources/js/theme.js` |
| แจ้งเตือนทางอีเมล | ไม่พบในโค้ด มีแต่แจ้งเตือนในระบบ | [สันนิษฐาน] ไม่พบการเรียก `Mail::` หรือ `->notify()` ใน `app/` |
| ส่งออก Excel | ติดตั้งแพ็กเกจไว้ แต่ไม่พบการใช้งาน | [สันนิษฐาน] `maatwebsite/excel` อยู่ใน `composer.json` แต่ไม่ถูกเรียกใน `app/` และสิทธิ์ export ถูกลบไปแล้ว |

**ผลทดสอบล่าสุด** (10 ธ.ค. 2026): PHPUnit ผ่าน 301/301 และ Playwright ผ่าน 6/6 case [มีอยู่จริง: `docs/STATUS.md`]

## สิ่งที่ทำค้างหรือยังไม่ชัด
- Sign-off Trace ยังแสดงค่า `signoff_stage` แบบดิบ ยังไม่แปลเป็นภาษาคน [มีอยู่จริง: SUMMARY]
- Playwright บาง test ยังอ้าง NCR id เก่าแบบตายตัว [มีอยู่จริง: SUMMARY]

## สิ่งที่ควรปรับ
1. ยืนยันว่าใครเป็นผู้อนุมัติแผนแก้ไข ตอนนี้ข้อกำหนดธุรกิจกับโค้ดไม่ตรงกัน [ต้องถามเจ้าของ]
2. ตัดสินว่าต้องมีแจ้งเตือนทางอีเมลหรือไม่ [ต้องถามเจ้าของ]
3. ตัดสินว่าต้องส่งออก Excel หรือไม่ ถ้าไม่ต้องใช้ ให้ถอดแพ็กเกจออก [ต้องถามเจ้าของ]
