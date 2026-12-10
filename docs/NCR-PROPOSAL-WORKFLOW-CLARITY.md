# ข้อเสนอปรับปรุงความชัดเจนของระบบ NCR

วันที่จัดทำ: 2026-09-23  
สถานะ: **ปิดข้อเสนอ / ถูกแทนที่ด้วยระบบปัจจุบัน เมื่อ 2026-09-28**

> เอกสารนี้เก็บเหตุผลและทางเลือกก่อนพัฒนา ไม่ใช่ข้อกำหนดปัจจุบัน โปรดใช้ [NCR-CURRENT-FLOWCHART.md](NCR-CURRENT-FLOWCHART.md) เป็น source of truth

ผลที่นำไปใช้แล้ว:

- ตัด `SUBMITTED` และ `startInitialReview`; ส่ง NCR เข้า `INITIAL_REVIEW` โดยตรง
- Initial Review ที่ครบถ้วนสร้างและส่ง Disposition ขออนุมัติในคำสั่งเดียว
- ตัด `PENDING_QA_CLOSURE`, `readyForClosure`, separate close request และ Manager closure decision
- QA Follow-up ผล `EFFECTIVE` ปิด NCR เป็น `CLOSED` โดยตรง โดยผู้ใช้ต้องมี `ncr.close`
- คง approval ที่แยกหน้าที่จริง ได้แก่ Disposition, Corrective Action, การทำลายสำหรับ `SCRAP`, Action Verification และ QA Follow-up

เนื้อหาหลังส่วนนี้เป็น proposal เดิมและอาจกล่าวถึง flow ที่ถูกตัดออกแล้ว

## 1. วัตถุประสงค์หลัก

ลดความซ้ำซ้อนของ step งานใน workflow NCR โดยลดการกดบันทึก/ส่งต่อที่ไม่เพิ่มการตัดสินใจใหม่ ลด handoff ที่ซ้ำความหมาย และรวมขั้นตอนที่เป็นธุรกรรมเดียวกันไว้ด้วยกัน โดยยังรักษา:

- จุดอนุมัติที่เป็นข้อกำหนดจริง
- การตรวจสอบสิทธิ์
- version guard และการป้องกันข้อมูลชนกัน
- audit trail และหลักฐานว่าใครเป็นผู้ดำเนินการ

เป้าหมายรองคือทำให้สิ่งต่อไปนี้มีความหมายเดียวกันทั้งระบบ:

- สถานะของ NCR และการเปลี่ยนสถานะ
- บทบาท ผู้มีอำนาจ และผู้รับผิดชอบในแต่ละขั้น
- สิทธิ์การมองเห็น เทียบกับสิทธิ์การดำเนินการ
- งานที่ผู้ใช้ต้องทำจริง เทียบกับรายการที่ผู้ใช้เปิดดูได้
- ข้อมูลปัจจุบัน เทียบกับข้อมูลประวัติหรือ snapshot
- เอกสารอ้างอิงปัจจุบัน เทียบกับเอกสารประวัติ

ข้อเสนอนี้อ้างอิงการตรวจแบบ static ใน `อ่าน.md` และ source ปัจจุบัน ไม่ถือว่าเป็นผลทดสอบ runtime หรือการยืนยัน business rule จากผู้ใช้งานจริง

## 2. หลักการลด step

1. **รวมเฉพาะ step ที่ไม่มีการตัดสินใจหรือผู้รับผิดชอบใหม่** — ห้ามรวมจุดที่เป็น approval หรือ independent verification
2. **บันทึกแบบร่างได้ แต่ไม่บังคับให้ส่งผ่านหน้าจอแยก** — ผู้ใช้ที่กรอกข้อมูลครบควรเลือก “บันทึกและส่งต่อ” ได้ในครั้งเดียว
3. **หนึ่ง handoff ต่อหนึ่งความหมาย** — การส่งให้ผู้ตรวจหรือผู้อนุมัติควรเกิดครั้งเดียวต่อ stage
4. **อัตโนมัติเมื่อเงื่อนไขครบ** — การเปลี่ยนสถานะที่คำนวณได้จากข้อมูลที่เพิ่งบันทึก ไม่ควรให้ผู้ใช้กดซ้ำ
5. **ทุกการรวม step ต้องคง history ที่อ่านได้** — อาจรวม request เดียว แต่ต้องบันทึก action history แยกตามเหตุการณ์ทางธุรกิจที่เกิดขึ้นจริง

## 3. จุดที่ควรลดความซ้ำซ้อน

ตารางนี้แยก step ที่ควรรวมออกจาก step ที่ต้องคงไว้เพราะเป็นคนละหน้าที่:

| ช่วงงานปัจจุบัน | ปัญหา | ข้อเสนอ |
|---|---|---|
| `submit` → `startInitialReview` → `initialReview` | ผู้รายงานและผู้ตรวจต้องผ่านสถานะ/ปุ่มเริ่มที่ไม่เพิ่มการตัดสินใจ | ตัดสถานะ `SUBMITTED` และปุ่มเริ่มแยก; การส่งจาก `DRAFT` หรือ `RETURNED_FOR_CORRECTION` เข้าสู่ `INITIAL_REVIEW` โดยตรง |
| Initial Review → สร้าง Disposition DRAFT → `submitDisposition` | การสร้าง draft และส่งอนุมัติเป็นคนละจังหวะเสมอ | เพิ่ม “บันทึกและส่ง Disposition” ในครั้งเดียวเมื่อข้อมูลครบ; draft เดี่ยวใช้เมื่อยังกรอกไม่เสร็จ |
| สร้าง Corrective Action → `submitCorrectiveActionsForApproval` | แผนที่กรอกครบต้องกดส่งอีกครั้ง | เพิ่ม “บันทึกแผนและส่งอนุมัติ” โดย service ตรวจว่าทุก action ครบก่อนสร้างสถานะ `PENDING_APPROVAL` |
| `submitActionsForVerification` → `verifyActions` | เป็น handoff ไปผู้ตรวจอิสระ จึงไม่ควรรวมเป็นการตรวจอัตโนมัติ | คงไว้ 2 ขั้น แต่ใช้ปุ่ม/ข้อความให้ชัดว่าเป็น “ส่งให้ QA” แล้ว “QA ยืนยันผล” |
| QA Follow-up `EFFECTIVE` → `readyForClosure` | การบันทึกผลที่ผ่านแล้วต้องกดส่งเข้าคิวปิดอีกครั้ง | เมื่อผลเป็น `EFFECTIVE` และ action รอบปัจจุบัน `VERIFIED` ให้เปลี่ยนเป็น `PENDING_QA_CLOSURE` อัตโนมัติ |
| `PENDING_QA_CLOSURE` → `close` | มีขั้น “พร้อมปิด” และ “ปิดจริง” แยกกัน ทั้งที่ checklist อยู่ใน close | ถ้าไม่มี Manager gate ให้รวมเป็น “ตรวจ checklist และปิด NCR” ในครั้งเดียว หรือให้ `readyForClosure` เป็น internal transition ที่ไม่แสดงเป็นงานแยก |
| Manager `closureDecision` + QA `close` | เป็น approval ซ้ำและไม่บังคับใช้จริง | ตัดออกจาก user flow หากเลือก policy QA-only; ถ้าต้องการจริงให้กำหนดเป็น gate บังคับก่อน `close` |

เป้าหมายเชิงประสบการณ์คือ ลดจำนวน user-facing handoff จากประมาณ 14–15 จังหวะเหลือประมาณ 9–11 จังหวะในเส้นทางปกติ โดยไม่ลดการอนุมัติ Disposition, Corrective Action หรือ independent verification

## 4. สิ่งที่ต้องตัดสินใจก่อนเริ่มพัฒนา

### 4.1 กติกาการปิด NCR

ปัจจุบันสถานะ `PENDING_QA_CLOSURE` มีทั้งฟอร์มอนุมัติของ Plant Manager และฟอร์มปิดงานของ QA แต่ service ไม่บังคับให้ Manager approval เกิดขึ้นก่อน QA ปิดงาน

ให้เจ้าของกระบวนการเลือกหนึ่งแนวทาง:

**แนวทางที่แนะนำ: QA เป็นผู้ปิด NCR โดยไม่ต้องมี Manager gate**

- QA บันทึก Follow-up ผล `EFFECTIVE`
- QA ส่งรายการเข้า `PENDING_QA_CLOSURE`
- QA ตรวจ checklist และปิดเป็น `CLOSED`
- ตัดฟอร์ม Manager closure decision ออกจากหน้าจอและ route ที่ไม่จำเป็น
- เก็บ approval เดิมไว้เป็นข้อมูลประวัติได้เฉพาะกรณีที่ต้องการ audit

ข้อดีคือสอดคล้องกับ flow ปัจจุบันและลดขั้นตอนที่ไม่มีผลต่อสถานะ ข้อเสียคือถ้าข้อกำหนดองค์กรต้องการผู้อนุมัติร่วม จะต้องเพิ่ม gate ภายหลัง

**ทางเลือกที่สอง: Manager approval เป็น gate บังคับ**

- Manager ต้องอนุมัติก่อนจึงจะเรียก `close()` ได้
- ต้องเพิ่มสถานะ/เงื่อนไขที่บอกชัดว่า “รอ Manager”
- ต้องกำหนดกรณี Manager ปฏิเสธว่าจะย้อนกลับไป QA follow-up หรือ Corrective Action

ห้ามเริ่มแก้โค้ดส่วน closure จนกว่าจะเลือกแนวทางใดแนวทางหนึ่ง

### 4.2 ตารางบทบาทและตัวตน

ให้ยืนยันตารางกลางต่อไปนี้ก่อนปรับ seeder หรือหน้าจอ:

| ความหมายทางธุรกิจ | ชื่อ role ในระบบ | สิทธิ์หลัก | บุคคล/บัญชีตัวอย่าง |
|---|---|---|---|
| ผู้รายงาน | `NCR Reporter` | สร้าง แก้ไข และส่ง NCR | `production.reporter01` |
| ผู้ตรวจ Initial Review | `NCR Initial Reviewer` | ตรวจความครบถ้วนและสร้าง Disposition | `production.manager01` |
| ผู้อนุมัติ Disposition | `Plant Manager` | อนุมัติ/ปฏิเสธ Disposition | ต้องยืนยันบัญชีจริง |
| ผู้รับผิดชอบ Corrective Action | `Responsible Department` | สร้างและดำเนินการ Action | `engineering.staff01` |
| ผู้อนุมัติ Corrective Action | หัวหน้าแผนกที่รับผิดชอบ (โค้ดปัจจุบัน ณ 2026-12-10; เดิมระบุ `Deputy Managing Director`) | อนุมัติ/ปฏิเสธ Action | ยืนยันแล้วจากโค้ด |
| ผู้ตรวจผล | `Action Verifier` หรือ `QA` | ตรวจผล Action | `qa.supervisor01` |
| ผู้ติดตามและปิด NCR | `QA` | Follow-up และ close | `qa.supervisor01` |
| ผู้อนุมัติทำลาย | `Managing Director` | อนุมัติกรณี SCRAP เท่านั้น | ต้องยืนยันบัญชีจริง |

ควรแยกให้ชัดในเอกสารและ seed data ว่า role ซ้อนกันได้หรือไม่ และบัญชีหนึ่งบัญชีสามารถอนุมัติหลายขั้นที่ต้องแยกหน้าที่ได้หรือไม่

## 5. ข้อเสนอด้านโครงสร้างระบบ

### 5.1 สร้าง Workflow Catalog แหล่งเดียว

สร้าง module กลาง เช่น `NcrWorkflowDefinition` หรือ `config/ncr_workflow.php` ให้เก็บต่อสถานะหนึ่งรายการ:

- ชื่อสถานะและ label
- สถานะปลายทางที่อนุญาต
- action ที่ทำให้เกิดการเปลี่ยน
- permission/role ที่ต้องมี
- owner แบบ user หรือ department
- เงื่อนไขก่อนเปลี่ยนสถานะ
- action ถัดไปที่แสดงในหน้าจอ
- สถานะ terminal หรือไม่

Controller, Visibility service, task query และ Blade ควรอ่านจาก catalog นี้แทนการเขียน status string ซ้ำเอง

ตัวอย่างลำดับปกติ:

```text
DRAFT
  -> INITIAL_REVIEW
  -> PENDING_MANAGER_APPROVAL
  -> DISPOSITION_APPROVED
  -> ACTION_IN_PROGRESS
  -> PENDING_ACTION_VERIFICATION
  -> QA_VERIFIED
  -> PENDING_QA_CLOSURE
  -> CLOSED
```

เส้นทาง `RETURNED_*`, `PENDING_DESTRUCTION_APPROVAL` และ rework ต้องระบุเป็น branch ใน catalog เดียวกัน ไม่แยกอยู่ใน view หรือ service คนละชุด

การส่งตรวจเป็นการเปลี่ยนสถานะ `DRAFT` → `INITIAL_REVIEW` โดยตรง; หาก Initial Review ส่งกลับแก้ไข การส่งซ้ำจะเปลี่ยนจาก `RETURNED_FOR_CORRECTION` → `INITIAL_REVIEW`.

### 5.2 แยก “มองเห็น” ออกจาก “ทำงานได้”

กำหนด interface ให้ชัดสองชุด:

- `canViewNcr(user, ncr)`: ผู้ใช้เปิดดูได้หรือไม่
- `availableActions(user, ncr)`: ผู้ใช้ทำ action ใดได้บ้างในสถานะปัจจุบัน

หน้า `My Tasks` ต้องใช้ `availableActions()` หรือ query ที่สร้างจากกติกาเดียวกัน ไม่ใช่ใช้ scope การมองเห็นแล้วตัดเฉพาะ `DRAFT/CLOSED/CANCELLED`

ผลลัพธ์ที่ควรเห็นในหน้า My Tasks:

- action ที่ผู้ใช้ทำได้จริง
- เหตุผลที่รายการอยู่ในคิวของผู้ใช้
- owner ปัจจุบัน
- due date และ overdue
- รายการที่ผู้ใช้เพียงดูได้ให้แยกไปหน้า “รายการที่เกี่ยวข้อง”

### 5.3 รวม authorization ไว้หลัง policy/interface เดียว

ปัจจุบัน authorization กระจายอยู่ใน middleware, controller, workflow service และ Blade รวมถึงการตรวจ role เพิ่มในบาง action

เสนอให้มี policy หรือ workflow authorization module ที่ตอบคำถามเดียวกัน เช่น:

```text
authorize(user, ncr, action) -> allowed | denied(reason)
```

Controller ใช้เพื่อตัด request, service ใช้เป็น guard ซ้ำเพื่อความปลอดภัย, Blade ใช้ผลลัพธ์เดียวกันเพื่อแสดงปุ่ม ไม่ควรมีเงื่อนไขธุรกิจชุดใหม่ใน Blade

`ncr.view.all` ต้องตัดสินใจให้ชัดว่าจะเป็น permission จริงหรือไม่ หากใช้จริงให้ประกาศใน seeder, labels, role matrix และ test หากไม่ใช้ให้ลบการอ้างอิงออก

### 5.4 กำหนดแหล่งข้อมูลสินค้าให้เป็นทางการ

ปัจจุบันข้อมูลสินค้าอยู่ทั้งใน `ncr_reports` และ `ncr_items` โดย service คัดลอก item แรกมาเป็น snapshot

ให้เลือกแนวทาง:

- **แนะนำ:** `ncr_items` เป็นแหล่งข้อมูลรายการสินค้า และ `ncr_reports` เก็บเฉพาะ summary ที่ระบุชัดว่าเป็น snapshot สำหรับการค้นหา/แสดงผลเร็ว
- ระบุใน model, query และเอกสารว่าฟิลด์ใดเป็น authoritative
- ห้ามใช้ชื่อเดียวกันโดยไม่บอกว่าเป็น current value หรือ snapshot
- เพิ่ม test สำหรับ NCR ที่มีหลาย item

### 5.5 แบ่ง workflow service ตามช่วงงาน

หลังจากมี catalog และ authorization กลางแล้ว ค่อยแยก `NcrWorkflowService` ตาม deep module ที่มี interface เล็กลง เช่น:

- `NcrReportWorkflow`: Draft, submit, return
- `NcrReviewWorkflow`: Initial Review และ Disposition
- `NcrActionWorkflow`: Corrective Action, approval, cycle, rework
- `NcrVerificationWorkflow`: Verification และ QA follow-up
- `NcrClosureWorkflow`: ready, manager decision ตาม policy, close
- `NcrEvidenceService`: attachment, audit, history

การแยกควรทำหลังมี tests ครอบคลุม transition ไม่ควรย้ายไฟล์ก่อนกำหนด contract เพราะจะเพิ่มจุดสับสนชั่วคราว

## 6. ข้อเสนอด้านเอกสาร

สร้างเอกสารปัจจุบันแบบสั้นหนึ่งฉบับ เช่น `docs/NCR-CURRENT-SPEC.md` โดยมีเพียง:

- glossary ของ role และคำศัพท์
- state diagram ปัจจุบัน
- transition/permission matrix
- ownership และ visibility rules
- closure policy ที่ได้รับการอนุมัติ
- วิธีรันและข้อจำกัดของ environment

ย้ายเอกสารรวมประวัติ `NCR-DOCUMENTATION.md` ไปเป็น archive/reference และใส่วันที่หมดอายุของข้อมูลแต่ละส่วน ไม่ควรใช้รายงาน PASS/BLOCKED ในอดีตเป็นสถานะปัจจุบัน

README ควรมีลิงก์ไปยัง Current Spec และอธิบายลำดับเอกสารที่ต้องอ่านก่อนแก้ workflow

## 7. แผนดำเนินงานแบบปลอดภัย

### ระยะที่ 0: ยืนยันกติกาและนับ step ปัจจุบัน (ยังไม่แก้โค้ด)

1. เลือก closure policy
2. ยืนยัน role/account mapping
3. ตัดสินใจเรื่อง `CANCELLED`, reopen และ `ncr.view.all`
4. เซ็นรับรอง transition matrix ฉบับแรก
5. นับจำนวน user-facing step และ handoff ของ happy path กับแต่ละ rework path

ผลลัพธ์: `NCR-CURRENT-SPEC.md` และ decision record สั้น ๆ

### ระยะที่ 1: ออกแบบ command ที่รวม step

1. ระบุคู่ step ที่รวมได้ตามตารางในหัวข้อ 3
2. แยก command ที่เป็น “save draft” ออกจาก “save and submit” ให้ชัด
3. ยืนยันว่า approval และ independent verification ไม่ถูก bypass
4. เขียน acceptance tests แบบนับ request/handoff และตรวจ history

### ระยะที่ 2: สร้างแหล่งข้อมูลกลาง

1. เพิ่ม workflow catalog
2. เพิ่ม tests ตรวจสถานะและ transition ครบทุก branch
3. เปลี่ยน status filter/tracker/task action ให้ใช้ catalog
4. ยังไม่เปลี่ยน business rule ที่ยังไม่ได้รับการอนุมัติ

### ระยะที่ 3: รวม authorization และ task query

1. สร้าง `availableActions()` หรือ policy กลาง
2. เปลี่ยน My Tasks ให้แสดง action ที่ทำได้จริง
3. เพิ่ม tests แยก view permission กับ action permission
4. ตรวจ `ncr.view.all` และ role ซ้อนกัน

### ระยะที่ 4: ปรับข้อมูลและแยก module

1. ประกาศ authoritative source ของสินค้า
2. เพิ่ม compatibility tests และ migration เฉพาะที่จำเป็น
3. แยก workflow service ทีละช่วง
4. รัน full feature tests หลังแต่ละช่วง

### ระยะที่ 5: จัดระเบียบเอกสารและ UX

1. ทำ Current Spec ให้เป็นเอกสารหลัก
2. ปรับข้อความบนหน้าจอให้ใช้คำเดียวกับ matrix
3. แยก “งานของฉัน” กับ “รายการที่เกี่ยวข้อง”
4. ทดสอบตาม role จริงใน environment ที่ได้รับอนุมัติ

## 8. เกณฑ์ยอมรับ

ข้อเสนอจะถือว่านำไปใช้ได้เมื่อ:

- happy path ใช้จำนวน user-facing step ลดลงตามเป้าหมายที่อนุมัติ
- ไม่มีปุ่มส่งต่อซ้ำหลังจากการกด “บันทึกและส่ง” สำเร็จ
- การรวม step ไม่ทำให้ approval หรือ independent verification หายไป
- history ระบุได้ว่าการบันทึกและการส่งต่อเกิดขึ้นใน request เดียวกันอย่างไร
- มีเอกสารบอก transition ที่เป็นแหล่งอ้างอิงเดียว
- ทุก transition ใน service มีรายการใน catalog และมี test
- ปุ่มใน UI ไม่แสดง action ที่ authorization ปฏิเสธ
- My Tasks แสดงเฉพาะงานที่ผู้ใช้ทำได้ หรือระบุชัดว่าเป็นรายการที่เกี่ยวข้อง
- ไม่มี role/permission ที่อ้างในโค้ดแต่ไม่อยู่ใน seed หรือเอกสาร
- ระบุ authoritative source ของข้อมูลสินค้าได้
- closure policy ถูกเลือกและทดสอบทั้งกรณีอนุมัติ ปฏิเสธ และปิดงาน
- เอกสารปัจจุบันไม่ปะปนกับผลทดสอบหรือ backlog ในอดีต

## 9. สิ่งที่ยังไม่ควรทำ

- อย่าเปลี่ยน closure behavior ก่อนเจ้าของกระบวนการยืนยัน policy
- อย่าเพิ่มสถานะใหม่ด้วยการเติม string ใน controller/view เพียงจุดเดียว
- อย่าแก้สิทธิ์ให้กว้างขึ้นเพื่อให้ปุ่มปรากฏโดยไม่แก้ authorization matrix
- อย่าย้ายหรือแยก workflow service ก่อนมี transition tests
- อย่าใช้เอกสาร archive เป็นหลักฐานว่า runtime ปัจจุบันทำงานเหมือนเดิม

## 10. สรุปข้อเสนอที่แนะนำ

ลำดับที่เหมาะสมคือ **ยืนยัน business policy → นับและตัด step ที่ซ้ำ → ออกแบบ “บันทึกและส่งต่อ” → ทำ Current Spec/state catalog → รวม authorization → แก้ My Tasks → ค่อยแยก service**

การจัดลำดับนี้ลดจำนวนจังหวะที่ผู้ใช้ต้องทำงานซ้ำ โดยไม่ตัดการควบคุมที่มีความหมาย และลดความเสี่ยงที่ทีมจะ refactor โค้ดไปตามกติกาที่ภายหลังถูกเปลี่ยน
