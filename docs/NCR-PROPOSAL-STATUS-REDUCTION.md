# ข้อเสนอปรับลดสถานะใน Workflow NCR

วันที่จัดทำ: 2026-09-23  
สถานะ: **ดำเนินการครบและปิดข้อเสนอ เมื่อ 2026-09-28**

> เอกสารนี้เก็บการวิเคราะห์ก่อนเปลี่ยนระบบ ไม่ใช่รายการสถานะปัจจุบัน โปรดใช้ [NCR-CURRENT-FLOWCHART.md](NCR-CURRENT-FLOWCHART.md) เป็น source of truth

ผลสุดท้ายที่ใช้งานแล้ว:

- ลบ `CANCELLED` ออกจาก NCR status catalog
- ลบ `SUBMITTED`; ส่งจาก `DRAFT` หรือ `RETURNED_FOR_CORRECTION` ไป `INITIAL_REVIEW` โดยตรง
- ลบ `PENDING_QA_CLOSURE`; QA Follow-up ผล `EFFECTIVE` ปิดเป็น `CLOSED` โดยตรง
- ลบ `startInitialReview`, `readyForClosure`, separate close request และ Manager closure decision ออกจาก active flow
- เก็บ status history เดิมไว้เป็น audit trail

เนื้อหาหลังส่วนนี้เป็น proposal และ impact analysis เดิม จึงอาจใช้คำว่า “ปัจจุบัน” ตามช่วงเวลาที่เอกสารถูกเขียน

การเปลี่ยนแปลงเดิมเริ่มจาก Phase 1 และภายหลังรวมถึง closure flow ตามผลสุดท้ายด้านบน

## 1. คำตอบสั้น

มีสถานะที่ลดหรือตัดออกจาก **สถานะที่ผู้ใช้ต้องเห็นและดำเนินการ** ได้ โดยไม่ควรลบประวัติเดิมทันที

รายการพิจารณาและผลตัดสินใจ เรียงจากผลกระทบน้อยไปมาก:

| ลำดับ | สถานะ | ระดับผลกระทบ | ข้อเสนอ |
|---:|---|---|---|
| 1 | `CANCELLED` | ต่ำ | ตัดออกจาก catalog/filter/tracker ปัจจุบัน เพราะยังไม่มี route/service ที่ทำให้เกิดสถานะนี้ |
| 2 | `SUBMITTED` | ปานกลาง | **ตัดออก**; เปลี่ยนจาก `DRAFT` หรือ `RETURNED_FOR_CORRECTION` เข้าสู่ `INITIAL_REVIEW` โดยตรง |
| 3 | `PENDING_QA_CLOSURE` | สูง | ตัดออกจาก user-facing status แล้วให้ระบบคำนวณความพร้อมปิดจาก `QA_VERIFIED` + follow-up ล่าสุด + actions ที่ตรวจผ่าน |

การนำ `SUBMITTED` และ `PENDING_QA_CLOSURE` ออกจาก active status ดำเนินการแล้ว; `INITIAL_REVIEW` ยังคงเป็นสถานะงานจริง

การรวม `RETURNED_FOR_DISPOSITION_REVISION` กับ `RETURNED_FOR_CORRECTION` เป็นงานถัดไปแบบมีเงื่อนไข ไม่รวมอยู่ใน 3 รายการหลัก เพราะต้องเพิ่ม `return_stage` และมีผลต่อ query/owner มากกว่า

โดยทั่วไปไม่ควรลบค่าเก่าจากฐานข้อมูลทันที แต่กรณี `CANCELLED` นี้เป็นการลบสถานะที่ไม่มี transition และระบบอยู่ใน Development จึงมี migration ลบแถว catalog โดยตรง

หลักฐานที่ใช้พิจารณา:

- รายการสถานะปัจจุบัน: [config/ncr.php](D:/01_Project/MCP/VertexPL/config/ncr.php:4)
- จุดเปลี่ยนสถานะจริง: [NcrWorkflowService.php](D:/01_Project/MCP/VertexPL/app/Services/NcrWorkflowService.php:66)
- รายการสถานะใน filter: [NcrReportController.php](D:/01_Project/MCP/VertexPL/app/Http/Controllers/NcrReportController.php:49)
- ลำดับ QA follow-up/closure: [NcrWorkflowService.php](D:/01_Project/MCP/VertexPL/app/Services/NcrWorkflowService.php:561)
- ฟอร์ม “พร้อมปิด” และ “ปิด NCR” ที่แยกกัน: [qa-followup.blade.php](D:/01_Project/MCP/VertexPL/resources/views/ncr/qa-followup.blade.php:115)

## 2. คำอธิบายผลกระทบของ 3 รายการ

### 2.1 ผลกระทบต่ำ — `CANCELLED`

สถานะนี้มี label และ filter แต่ไม่พบ transition, route หรือ service ที่ทำให้ NCR เข้าสู่ `CANCELLED` จึงเป็นสถานะที่ลดได้ง่ายที่สุด

ผลกระทบหลักอยู่ที่ presentation และ catalog:

- ลบออกจากรายการ filter/tracker/task
- ไม่ต้องเปลี่ยนเส้นทาง workflow ที่ใช้งานจริง
- ไม่ต้องเพิ่ม migration หากไม่มีข้อมูลจริงในฐานข้อมูล
- ฐาน Development ควร reset ก่อนใช้ migration นี้ เพื่อไม่ให้มี NCR ที่อ้างสถานะที่ถูกลบ

ความเสี่ยงต่ำ เพราะไม่ได้เปลี่ยนเส้นทางของ NCR ที่ระบบสร้างได้ในปัจจุบัน แต่ migration นี้ไม่ควรนำไปใช้กับฐานข้อมูลที่ต้องรักษาข้อมูลเดิม

### 2.2 ผลกระทบปานกลาง — `SUBMITTED`

เดิมผู้รายงานส่ง NCR จาก `DRAFT` เป็น `SUBMITTED` แล้วผู้ตรวจต้องกด `startInitialReview()` เพื่อเปลี่ยนเป็น `INITIAL_REVIEW` ก่อนบันทึกผล

การตัดสินใจล่าสุดคือเอาสถานะ `SUBMITTED` และปุ่มเริ่มตรวจแยกออก ให้การส่ง NCR จาก `DRAFT` หรือ `RETURNED_FOR_CORRECTION` เปลี่ยนเป็น `INITIAL_REVIEW` โดยตรง ส่วน `INITIAL_REVIEW` ยังคงเป็นสถานะที่บอกว่างานรอผู้ตรวจบันทึกผล

ผลกระทบที่ต้องตรวจ:

- controller route และ validation ของ review
- ปุ่ม/ข้อความในหน้า NCR
- authorization ของผู้ตรวจ
- version increment และ optimistic locking
- test ที่คาดว่า `INITIAL_REVIEW` เป็น current status

ความเสี่ยงอยู่ระดับปานกลาง เพราะต้องเปลี่ยน transition และอาจกระทบกรณีที่ผู้ตรวจต้อง lock งานค้างไว้หลาย session หากธุรกิจต้องการกรณีนั้น ควรลดเฉพาะปุ่มที่ซ้ำและคงสถานะไว้

### 2.3 ผลกระทบสูง — `PENDING_QA_CLOSURE`

ปัจจุบันสถานะนี้เป็นจุดคั่นระหว่าง `readyForClosure()` กับ `close()` และหน้าเดียวกันยังมี Manager closure decision กับ QA close อยู่ด้วย

ข้อเสนอคือใช้ derived readiness จาก:

- สถานะหลักเป็น `QA_VERIFIED`
- follow-up ล่าสุดเป็น `EFFECTIVE`
- action ใน cycle ปัจจุบันเป็น `VERIFIED`

จากนั้นแสดงปุ่มปิดและให้ `close()` ตรวจเงื่อนไขเดิมก่อนเปลี่ยนเป็น `CLOSED` โดยอาจเก็บ event `READY_FOR_CLOSURE` แทน current status

ผลกระทบสูงเพราะเกี่ยวข้องกับ:

- policy ว่าใครมีสิทธิ์ปิด NCR
- closure approval ของ Plant Manager
- service, controller, Blade และ visibility/task query
- dashboard, report, notification และ audit history
- ข้อมูลเดิมที่อยู่ใน `PENDING_QA_CLOSURE`

จึงควรทำเป็นรายการสุดท้าย หลังยืนยัน closure policy และมี regression tests ครบ หากยังไม่ยืนยัน policy ให้เปลี่ยนเป็น internal state ก่อน แทนการลบทิ้งทันที

## 3. สถานะปัจจุบันและการตัดสินใจ

| สถานะ | ข้อเสนอ | เหตุผล |
|---|---|---|
| `DRAFT` | คงไว้ | เป็นสถานะที่แก้ไขได้และยังไม่ส่งเข้ากระบวนการ |
| `SUBMITTED` | **ตัดออกจาก active catalog** | การส่ง NCR เข้าสู่ `INITIAL_REVIEW` โดยตรง; ประวัติเดิมยังอยู่ใน status history |
| `RETURNED_FOR_CORRECTION` | คงไว้/เป็นสถานะส่งกลับกลาง | ใช้รองรับการแก้ข้อมูลรายงาน หรืออาจรับผิดชอบแทนสถานะส่งกลับอื่น |
| `INITIAL_REVIEW` | คงไว้ | เป็นสถานะงานรอผู้ตรวจ; การส่งและการเริ่มตรวจถูกรวมเป็นการเปลี่ยนสถานะครั้งเดียว |
| `PENDING_MANAGER_APPROVAL` | คงไว้ | เป็นจุดอนุมัติของคนละ role และมีผลต่อการเดินต่อของงาน |
| `RETURNED_FOR_DISPOSITION_REVISION` | **รวมได้แบบมีเงื่อนไข** | เป็นการส่งกลับเช่นเดียวกับ `RETURNED_FOR_CORRECTION` ต่างกันที่ stage/owner |
| `PENDING_DESTRUCTION_APPROVAL` | คงไว้ | เป็น approval เฉพาะ SCRAP และเป็นการตัดสินใจที่ย้อนกลับยาก |
| `DISPOSITION_APPROVED` | คงไว้ | เป็น handoff ไปหน่วยงานรับผิดชอบ Corrective Action ก่อนเริ่ม execution |
| `ACTION_IN_PROGRESS` | คงไว้ | สื่อว่าการแก้ไขกำลังดำเนินการจริง |
| `PENDING_ACTION_VERIFICATION` | คงไว้ | เป็น handoff ไปผู้ตรวจอิสระ ไม่ควรรวมกับ execution |
| `RETURNED_FOR_REWORK` | คงไว้ | เป็นคำสั่งให้สร้าง/ดำเนินการรอบแก้ไขใหม่ มีความหมายต่อผู้รับผิดชอบ |
| `QA_VERIFIED` | คงไว้ | แยกผลตรวจ action ออกจากผลติดตามประสิทธิผล |
| `PENDING_QA_CLOSURE` | **ตัดจาก user-facing state** | ความพร้อมปิดคำนวณได้จากข้อมูล ไม่จำเป็นต้องเป็นงานอีกหนึ่งปุ่ม |
| `CLOSED` | คงไว้ | เป็น terminal state และมีผลด้าน audit/reporting |
| `CANCELLED` | **ตัดออกจาก catalog ตอนนี้** | มี label/filter แต่ไม่พบ transition หรือคำสั่งยกเลิกในระบบ |

หลักเกณฑ์คือสถานะควรคงอยู่เมื่อมันเปลี่ยนผู้รับผิดชอบ, ต้องมี approval/verification ใหม่, หรือมีผลต่อสิทธิ์และรายงานอย่างมีนัยสำคัญ ส่วนสถานะที่เป็นเพียง “ผู้ใช้กดเริ่ม” หรือ “ระบบคำนวณว่าพร้อมทำขั้นถัดไป” ควรเป็น action/event หรือ derived condition แทน

## 4. รายละเอียดสถานะที่เสนอให้ลด

### 4.1 `SUBMITTED`

ปัจจุบัน flow เป็น:

```text
DRAFT
  -> INITIAL_REVIEW
  -> initialReview()
  -> ผลตรวจ / สร้าง Disposition
```

ข้อเสนอใหม่:

```text
DRAFT หรือ RETURNED_FOR_CORRECTION
  -> INITIAL_REVIEW โดยคำสั่ง submit
  -> initialReview() พร้อมข้อมูลผลตรวจ
  -> ผลตรวจ / สร้าง Disposition หรือ RETURNED_FOR_CORRECTION
```

การเริ่มตรวจยังบันทึกใน `ncr_status_history` หรือ workflow event ได้ แต่ไม่ต้องใช้เป็น `current_status` ที่ผู้ใช้ต้องรอหรือค้นหา

**ข้อควรระวัง:** หากธุรกิจต้องการ lock งานให้ผู้ตรวจคนหนึ่งถือครองเป็นเวลานาน หรือมีการตรวจหลาย session จริง ควรคงสถานะนี้ไว้และลดเฉพาะปุ่มที่ซ้ำ ไม่ควรตัดสถานะโดยอัตโนมัติ

### 4.2 `PENDING_QA_CLOSURE`

ปัจจุบัน flow เป็น:

```text
QA_VERIFIED
  -> saveQaFollowup(EFFECTIVE)
  -> readyForClosure()
  -> PENDING_QA_CLOSURE
  -> close()
  -> CLOSED
```

ข้อเสนอใหม่มี 2 ทางเลือก:

**ทางเลือกแนะนำ: ใช้ derived readiness**

- คง `QA_VERIFIED` เป็นสถานะหลัก
- เมื่อ follow-up ล่าสุดเป็น `EFFECTIVE` และ actions ใน cycle ปัจจุบันเป็น `VERIFIED` ให้แสดงปุ่มปิดทันที
- `close()` ตรวจเงื่อนไขเดิมและเปลี่ยนเป็น `CLOSED`
- ถ้าต้องการ audit ว่า “พร้อมปิดเมื่อใด” ให้บันทึก event `READY_FOR_CLOSURE` แทนการเปลี่ยนสถานะ

**ทางเลือกที่สอง: คงเป็น internal state**

- เก็บ `PENDING_QA_CLOSURE` ในฐานข้อมูลเพื่อรายงานหรือ integration
- ไม่แสดงเป็น stage หรือ task แยกให้ผู้ใช้
- ให้ระบบเปลี่ยนสถานะอัตโนมัติใน transaction เดียวกับ QA follow-up

ไม่ควรให้ QA กด “พร้อมปิด” แล้วต้องกลับมากด “ปิด NCR” อีกครั้ง หากปุ่มแรกไม่มีการตรวจหรือข้อมูลใหม่เพิ่มเติม

### 4.3 `CANCELLED`

สถานะนี้ถูกลบออกจาก code, catalog และ filter แล้ว เนื่องจากไม่พบ route/service transition สำหรับการยกเลิกจริง:

- migration `2026_09_23_000012_remove_cancelled_ncr_status` ลบแถวสถานะออกจาก `ncr_statuses`
- ไม่เพิ่มปุ่มยกเลิกแบบครึ่ง ๆ กลาง ๆ
- หากอนาคตต้องยกเลิก ให้กำหนด policy ใหม่ว่าใครยกเลิกได้, ยกเลิกได้ถึง stage ใด, ต้องมีเหตุผลหรือไม่ และผลต่อ audit/reporting อย่างไร

การเปลี่ยนแปลงนี้ออกแบบสำหรับฐาน Development ที่ reset ได้ หากมีข้อมูลเก่าที่เป็น `CANCELLED` ต้องตรวจและจัดการก่อน migrate ไม่ควรใช้ migration นี้กับข้อมูล Production

### 4.4 `RETURNED_FOR_DISPOSITION_REVISION`

สถานะนี้มีความหมายใกล้กับ `RETURNED_FOR_CORRECTION` แต่แยกเพราะผู้รับผิดชอบและข้อมูลที่ต้องแก้ต่างกัน

หากต้องการลดจำนวนสถานะ ให้ใช้:

```text
status = RETURNED_FOR_CORRECTION
return_stage = REPORT | DISPOSITION | ACTION | QA
```

ข้อดีคือมีสถานะส่งกลับเดียวและลดเงื่อนไขซ้ำใน UI  ข้อเสียคือต้องเพิ่ม field/enum และทุก query ต้องกรองด้วย stage เพิ่ม จึงควรทำหลังมี workflow catalog กลางแล้ว

ถ้ายังไม่มี `return_stage` ที่เชื่อถือได้ ควรคงสถานะเดิมไว้เพื่อไม่ให้ผู้รับผิดชอบตีความผิด

## 5. สถานะที่ไม่ควรตัด

### Approval และ irreversible action

- `PENDING_MANAGER_APPROVAL`
- `PENDING_DESTRUCTION_APPROVAL`

สองสถานะนี้บอกว่าระบบกำลังรอการตัดสินใจจากผู้มีอำนาจคนละกลุ่ม การรวมกันจะทำให้ไม่ชัดว่าใครต้องทำอะไรและการอนุมัติใดเกิดขึ้นแล้ว

### Handoff และ independent verification

- `DISPOSITION_APPROVED`
- `ACTION_IN_PROGRESS`
- `PENDING_ACTION_VERIFICATION`

การอนุมัติแผน, การลงมือแก้ และการตรวจผลเป็นคนละหน้าที่ แม้จะลดปุ่มได้ แต่ไม่ควรลบจุดแยกทางธุรกิจเหล่านี้

### Rework และ effectiveness

- `RETURNED_FOR_REWORK`
- `QA_VERIFIED`

Rework คือผลลัพธ์ที่ต้องกลับไปทำงานใหม่ ส่วน QA follow-up คือการพิสูจน์ว่าการแก้ไขมีประสิทธิผล จึงไม่ใช่เหตุการณ์เดียวกัน

### Terminal state

- `DRAFT`
- `CLOSED`

แต่ละสถานะเป็นจุดเริ่ม/ส่งเข้ากระบวนการ/จุดจบที่มีความหมายและใช้กับ query, audit และรายงาน

## 6. Target workflow ที่ลดสถานะ

### แบบแนะนำ: ลดเฉพาะสถานะที่เป็น UI/hand-off ซ้ำ

```text
DRAFT
  -> INITIAL_REVIEW
  -> PENDING_MANAGER_APPROVAL
  -> DISPOSITION_APPROVED
  -> ACTION_IN_PROGRESS
  -> PENDING_ACTION_VERIFICATION
  -> QA_VERIFIED
  -> [closure-ready derived condition]
  -> CLOSED
```

Branch ที่ยังคงไว้:

```text
DRAFT -> INITIAL_REVIEW
INITIAL_REVIEW -> RETURNED_FOR_CORRECTION -> INITIAL_REVIEW
PENDING_MANAGER_APPROVAL -> RETURNED_FOR_DISPOSITION_REVISION
CORRECTIVE_ACTION_APPROVAL -> PENDING_DESTRUCTION_APPROVAL -> ACTION_IN_PROGRESS
PENDING_ACTION_VERIFICATION -> RETURNED_FOR_REWORK -> DISPOSITION_APPROVED
QA_VERIFIED -> RETURNED_FOR_REWORK -> DISPOSITION_APPROVED
```

### แบบลดมากขึ้น: รวมสถานะส่งกลับ

ใช้ `RETURNED_FOR_CORRECTION` สถานะเดียว แล้วเพิ่ม `return_stage` เพื่อแยกความหมายภายใน เหมาะเมื่อ workflow catalog และ task query พร้อมแล้วเท่านั้น

## 7. ผลกระทบต่อ implementation

การลดสถานะไม่ได้หมายถึงการลบข้อมูลประวัติ ต้องแยก 3 แนวคิด:

1. **Current state** — สถานะปัจจุบันที่ใช้ตัดสินสิทธิ์และแสดงงาน
2. **Workflow event** — เหตุการณ์ เช่น `START_REVIEW`, `READY_FOR_CLOSURE`
3. **Audit history** — หลักฐานว่าใครทำอะไร เมื่อใด และข้อมูลเวอร์ชันใด

`SUBMITTED` ถูกนำออกจาก current state; ประวัติ status เดิมจะคงไว้เพื่อ audit และ NCR ปัจจุบันที่ยังอยู่ใน `SUBMITTED` จะถูกย้ายเป็น `INITIAL_REVIEW`.

ก่อน migration ต้องกำหนด mapping อย่างน้อย:

| สถานะเดิม | สถานะใหม่ | ข้อมูลที่ต้องรักษา |
|---|---|---|
| `SUBMITTED` | `INITIAL_REVIEW` | ประวัติเดิมยังอยู่; งานเข้าสู่คิวผู้ตรวจ |
| `PENDING_QA_CLOSURE` | `QA_VERIFIED` + derived readiness | follow-up ล่าสุด, action verification, ready event |
| `CANCELLED` | ลบจาก `ncr_statuses` ใน Development | ไม่มี transition ปัจจุบันและไม่มีข้อมูลธุรกิจที่ต้องย้าย |
| `RETURNED_FOR_DISPOSITION_REVISION` | `RETURNED_FOR_CORRECTION` + `return_stage=DISPOSITION` | เหตุผล, ผู้ส่งกลับ, disposition revision |

## 8. แผนทดสอบก่อนตัดสถานะ

- ทดสอบ happy path ว่าจำนวน request และ user-facing step ลดลงจริง
- ทดสอบ rejection/rework ทุก branch
- ทดสอบ version increment และ optimistic locking หลังรวม command
- ทดสอบว่า approval และ independent verification ยังบังคับอยู่
- ทดสอบผู้ใช้ที่ดูได้แต่ไม่มี action ว่าไม่ปรากฏใน My Tasks
- ตรวจว่าฐาน Development ไม่มี NCR ที่อ้างสถานะ `CANCELLED` ก่อน migrate
- ทดสอบ dashboard, filter, report, notification และ audit history
- ทดสอบว่าสถานะที่ถูกซ่อนยังไม่ทำให้ route เดิมหรือ deep link กลายเป็น 404 โดยไม่จำเป็น

## 9. ข้อสรุปและลำดับที่แนะนำ

ให้เริ่มจากการลดแบบความเสี่ยงต่ำก่อน:

1. ลบ `CANCELLED` ออกจาก catalog/UI และฐาน Development เรียบร้อยแล้ว
2. รวม `startInitialReview` กับ `initialReview` เป็น command เดียว แต่เก็บ event/history เดิม
3. เปลี่ยน `PENDING_QA_CLOSURE` เป็น derived readiness หรือ internal state
4. ค่อยพิจารณารวม `RETURNED_FOR_DISPOSITION_REVISION` หลังมี `return_stage`

ไม่แนะนำให้ตัด `PENDING_MANAGER_APPROVAL`, `PENDING_DESTRUCTION_APPROVAL`, `PENDING_ACTION_VERIFICATION`, `RETURNED_FOR_REWORK` หรือ `CLOSED` เพียงเพื่อให้จำนวนสถานะน้อยลง เพราะแต่ละรายการแทน approval, handoff, rework หรือ terminal behavior ที่ต่างกันจริง

การอนุมัติข้อเสนอนี้ควรเกิดเป็นลำดับ: **ยืนยัน closure policy → ยืนยัน role/approval matrix → ยืนยัน target status catalog → ทำ migration/test plan → จึงเริ่มแก้โค้ด**
