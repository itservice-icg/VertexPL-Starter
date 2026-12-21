# 05 — Data Schema: ข้อมูลและสิทธิ์

## โครงสร้างข้อมูล [มีอยู่จริง: `database/migrations/`, `app/Models/`]

| กลุ่ม | ตารางหรือ Model หลัก | เก็บอะไร |
| --- | --- | --- |
| ตัว NCR | `NcrReport`, `NcrItem` (1 ใบต่อ 1 รายการ), `NcrAttachment` | ข้อมูลปัญหา สินค้า ลูกค้า และไฟล์แนบ |
| การตรวจและอนุมัติ | `NcrInitialReview`, `NcrDisposition`, `NcrApproval` | ผลการตรวจ วิธีจัดการ และการอนุมัติ |
| การแก้ไข | `NcrCorrectiveActionCycle`, `NcrCorrectiveAction`, `NcrCorrectiveActionPlanSnapshot`, `NcrActionProgressHistory`, `NcrActionAttachment` | แผนแก้ไขแต่ละรอบ สำเนาแผนที่ส่งอนุมัติ ความคืบหน้า และหลักฐาน |
| ตรวจยืนยันและปิดงาน | `NcrActionVerification`, `NcrQaFollowup`, `NcrClosure`, `NcrFormSignoff` | ผลการตรวจ ผลการติดตาม การปิดงาน และลายเซ็นรับรอง |
| ประวัติ | `NcrStatusHistory`, `NcrComment`, `AuditLog` | ใครทำอะไร เมื่อไร |
| ข้อมูลหลัก | `Customer`, `Supplier`, `Product`, `Unit`, `ProblemType`, `SeverityLevel`, `DispositionType`, `RootCauseType`, `NcrFormScope` | ตัวเลือกในฟอร์ม |
| ผู้ใช้และองค์กร | `User`, `Department`, `DepartmentRole` และตาราง role/permission ของ Spatie | บัญชี แผนก และสิทธิ์ |
| อื่น ๆ | `NcrNotification`, `NotificationRule`, `Setting`, `DocumentSequence` | แจ้งเตือน การตั้งค่า และเลขที่เอกสาร |

## ใครเห็นหรือแก้อะไรได้ [มีอยู่จริง: `NcrFoundationSeeder.php`, `NcrVisibilityService.php`]
- สิทธิ์ขึ้นกับ 3 อย่างรวมกัน คือ permission ของ role, แผนกที่รับผิดชอบ NCR และรอบแก้ไขปัจจุบัน
- `ncr.view.all` ให้เห็น NCR ทุกใบ
- ไฟล์แนบ, Dashboard และ PDF ใช้กฎการมองเห็นชุดเดียวกัน
- ดาวน์โหลดไฟล์ได้หลังตรวจสิทธิ์แล้วเท่านั้น

## ข้อมูลอ่อนไหว
- อีเมลและชื่อพนักงาน
- ข้อมูลลูกค้าและผู้ขายที่ผูกกับปัญหาคุณภาพ ซึ่งเป็นความลับทางธุรกิจ
- ไฟล์หลักฐานที่แนบ

## ช่องโหว่และจุดเสี่ยงที่เห็น
| เรื่อง | ระดับ | รายละเอียด |
| --- | --- | --- |
| repo ใน GitHub เป็น public | สูง | รหัสผ่านบัญชีทดสอบเดิมเคยอยู่ใน repo ตอนนี้เปลี่ยนมาอ่านจาก `VERTEXPL_MOCK_PASSWORD` แล้ว แต่รหัสเดิมยังอยู่ในประวัติ git ต้องตั้งรหัสใหม่บน server ทุกครั้ง [มีอยู่จริง: SUMMARY, `NcrMockupSeeder.php`] |
| หน้า `/dev` login ได้โดยไม่ใช้รหัสผ่าน | สูง ถ้าตั้งค่าผิด | ปิดอัตโนมัติเมื่อ `APP_ENV` ไม่ใช่ local/testing ดังนั้นบน server ต้องตั้ง `APP_ENV=production` และ `APP_DEBUG=false` [มีอยู่จริง: `AuthenticatedSessionController::createDev`] |
| คิว Initial Review มองเห็นได้กว้าง | กลาง | ทุกคนที่มี `ncr.view` เห็น NCR ทุกแผนกในสถานะนี้ [ต้องถามเจ้าของ] |
| บัญชีในแผนกที่ปิดยัง login ได้ | กลาง | [มีอยู่จริง: SUMMARY] |
| cache สิทธิ์ค้าง | กลาง | ทำให้ได้ 403 ต้องรัน `permission:cache-reset` หลังเปลี่ยนสิทธิ์ |
| ไม่มีนโยบายเก็บและลบข้อมูล | ต่ำ | [ต้องถามเจ้าของ: เก็บ NCR และไฟล์กี่ปี] |
