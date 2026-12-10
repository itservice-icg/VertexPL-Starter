# NCR Current Workflow Flowchart

เอกสารนี้อธิบาย Workflow ที่ระบบใช้งานจริงในปัจจุบัน โดยอ้างอิงจาก `routes/web.php`, `NcrReportController`, `NcrWorkflowService`, role/permission seeder และ status configuration ณ วันที่ 28 กันยายน 2026

> เอกสารนี้เป็นภาพของโค้ดปัจจุบัน (as-is) ไม่ใช่ proposal และไม่รวมสถานะหรือขั้นตอนที่ไม่มี transition ใช้งานจริง

## Flowchart หลัก

```mermaid
flowchart TD
    START([เริ่ม]) --> DRAFT["DRAFT<br/>ฉบับร่าง"]

    DRAFT -->|"ผู้รายงาน: ส่ง NCR<br/>ncr.submit"| INITIAL["INITIAL_REVIEW<br/>อยู่ระหว่าง Initial Review"]
    RETURN_CORRECTION["RETURNED_FOR_CORRECTION<br/>ส่งกลับแก้ไขข้อมูล"] -->|"ผู้รายงาน: แก้ไขและส่งใหม่"| INITIAL

    INITIAL --> REVIEW{"Initial Reviewer / QA<br/>ข้อมูลครบถ้วนหรือไม่?"}
    REVIEW -->|"INCOMPLETE + เหตุผล"| RETURN_CORRECTION
    REVIEW -->|"COMPLETE + ระบุ Disposition<br/>และหน่วยงานรับผิดชอบ"| PENDING_DISPOSITION["PENDING_MANAGER_APPROVAL<br/>รออนุมัติ Disposition"]

    PENDING_DISPOSITION --> DISP_DECISION{"Plant Manager<br/>อนุมัติ Disposition?"}
    DISP_DECISION -->|"REJECTED + เหตุผล"| RETURN_DISPOSITION["RETURNED_FOR_DISPOSITION_REVISION<br/>ส่งกลับแก้ไขข้อเสนอแนะ"]
    RETURN_DISPOSITION -->|"Initial Reviewer / QA<br/>แก้ Revision และส่งใหม่"| PENDING_DISPOSITION
    DISP_DECISION -->|APPROVED| DISPOSITION_APPROVED["DISPOSITION_APPROVED<br/>อนุมัติข้อเสนอแนะแล้ว<br/>สร้าง Corrective Action Cycle = DRAFT"]

    DISPOSITION_APPROVED -->|"Responsible Department<br/>สร้าง/แก้ Corrective Action<br/>แล้วส่งขออนุมัติ"| ACTION_PLAN_PENDING["NCR ยังเป็น DISPOSITION_APPROVED<br/>Action/Cycle = PENDING_APPROVAL"]
    ACTION_PLAN_PENDING --> ACTION_DECISION{"หัวหน้าแผนกที่รับผิดชอบ<br/>อนุมัติ Corrective Action?"}
    ACTION_DECISION -->|"REJECTED + เหตุผล<br/>Action/Cycle = REJECTED"| DISPOSITION_APPROVED
    ACTION_DECISION -->|APPROVED| SCRAP_CHECK{"Disposition = SCRAP?"}

    SCRAP_CHECK -->|ไม่ใช่| ACTION_PROGRESS["ACTION_IN_PROGRESS<br/>หน่วยงานรับผิดชอบดำเนินการ"]
    SCRAP_CHECK -->|ใช่| DESTRUCTION_PENDING["PENDING_DESTRUCTION_APPROVAL<br/>รออนุมัติการทำลาย"]
    DESTRUCTION_PENDING --> DESTRUCTION_DECISION{"Managing Director<br/>อนุมัติการทำลาย?"}
    DESTRUCTION_DECISION -->|"REJECTED + เหตุผล<br/>Action/Cycle = REJECTED"| DISPOSITION_APPROVED
    DESTRUCTION_DECISION -->|APPROVED| ACTION_PROGRESS

    ACTION_PROGRESS -->|"Responsible Department<br/>บันทึกผลและส่งตรวจ"| VERIFY_PENDING["PENDING_ACTION_VERIFICATION<br/>รอตรวจยืนยันผล"]
    VERIFY_PENDING --> VERIFY_DECISION{"Action Verifier / QA<br/>ผลการตรวจยืนยัน?"}
    VERIFY_DECISION -->|"FAILED + รายละเอียด"| REWORK["RETURNED_FOR_REWORK<br/>ส่งกลับดำเนินการใหม่"]
    VERIFY_DECISION -->|PASSED| QA_VERIFIED["QA_VERIFIED<br/>QA ตรวจติดตามประสิทธิผล"]

    QA_VERIFIED --> QA_DECISION{"QA Follow-up<br/>ผลประสิทธิผล?"}
    QA_DECISION -->|NEED_MORE_TIME| QA_VERIFIED
    QA_DECISION -->|"NOT_EFFECTIVE + เหตุผล"| REWORK
    QA_VERIFIED -->|"QA กดส่งกลับ Rework โดยตรง"| REWORK
    QA_DECISION -->|"EFFECTIVE<br/>ผู้ใช้ต้องมี ncr.close"| CLOSED["CLOSED<br/>ปิด NCR แล้ว"]

    REWORK -->|"Responsible Department: เริ่ม Rework<br/>สร้าง Cycle ใหม่และ clone Action เป็น OPEN"| DISPOSITION_APPROVED
    CLOSED --> END([จบ])

    classDef terminal fill:#dcfce7,stroke:#16a34a,color:#14532d;
    classDef pending fill:#fef3c7,stroke:#d97706,color:#78350f;
    classDef returned fill:#fee2e2,stroke:#dc2626,color:#7f1d1d;
    classDef active fill:#e0e7ff,stroke:#4f46e5,color:#312e81;
    class CLOSED,END terminal;
    class PENDING_DISPOSITION,ACTION_PLAN_PENDING,DESTRUCTION_PENDING,VERIFY_PENDING pending;
    class RETURN_CORRECTION,RETURN_DISPOSITION,REWORK returned;
    class DRAFT,INITIAL,DISPOSITION_APPROVED,ACTION_PROGRESS,QA_VERIFIED active;
```

## สถานะภายใน Corrective Action

สถานะ NCR และสถานะของ Corrective Action เป็นคนละชุดข้อมูล การส่งแผนขออนุมัติไม่เปลี่ยน NCR ออกจาก `DISPOSITION_APPROVED` จนกว่าผู้อนุมัติจะตัดสินใจ

```mermaid
flowchart LR
    OPEN[OPEN] -->|ส่งแผนขออนุมัติ| PENDING[PENDING_APPROVAL]
    REJECTED[REJECTED] -->|แก้แผนและส่งใหม่| PENDING
    PENDING -->|ไม่อนุมัติ| REJECTED
    PENDING -->|อนุมัติแผน| APPROVED[APPROVED]
    APPROVED -->|"เริ่มดำเนินการ<br/>SCRAP ต้องผ่านอนุมัติทำลายก่อน"| IN_PROGRESS[IN_PROGRESS]
    APPROVED -->|อัปเดตผลการดำเนินงาน| IN_PROGRESS
    IN_PROGRESS -->|บันทึกผลการดำเนินงาน| COMPLETED[COMPLETED]
    APPROVED -->|ส่งตรวจ| COMPLETED
    COMPLETED -->|Verification PASSED| VERIFIED[VERIFIED]
    VERIFIED -->|Rework: clone เป็น Action ใหม่| NEW_OPEN[OPEN ใน Cycle ใหม่]
```

หมายเหตุ: การส่งตรวจต้องมีรายการบังคับสถานะ `COMPLETED` ส่วนบันทึกผลการดำเนินงานเป็นข้อมูลเสริม ระบบกำหนดวันที่เสร็จให้อัตโนมัติเมื่อเลือกสถานะเสร็จสิ้น

## ผู้รับผิดชอบแต่ละขั้น

| ขั้นตอน | Role หลัก | Permission | Mock user |
|---|---|---|---|
| สร้าง แก้ไข และส่ง NCR | NCR Reporter | `ncr.create`, `ncr.update`, `ncr.submit` | `production.reporter01@mock.vertexpl.local` |
| Initial Review และจัดทำ Disposition | NCR Initial Reviewer / QA | `ncr.review`, `ncr.disposition.manage` | `production.manager01@mock.vertexpl.local`, `qa.supervisor01@mock.vertexpl.local` |
| อนุมัติ Disposition | Plant Manager | `ncr.disposition.approve` | `deputy.managing.director01@mock.vertexpl.local` |
| จัดทำและดำเนิน Corrective Action | Responsible Department ซึ่งตรงกับ Disposition | `ncr.action.manage` | ขึ้นกับหน่วยงานรับผิดชอบ; ฝ่ายผลิตใช้ `production.manager01@mock.vertexpl.local` |
| อนุมัติ Corrective Action | หัวหน้าแผนกที่รับผิดชอบ (`department_role` = `DEPARTMENT_HEAD`/`ADMIN` ของแผนกตาม Disposition) หรือ Administrator / Super Admin; ตรวจโดย `User::canApproveCorrectiveActionIn()` | `ncr.action.manage` | หัวหน้าแผนกตาม Disposition เช่น `engineering.staff01@mock.vertexpl.local`, `prod.head@mock.vertexpl.local` |
| อนุมัติการทำลายเฉพาะ SCRAP | Managing Director | `ncr.destruction.approve` | `plant.manager01@mock.vertexpl.local` |
| ตรวจยืนยัน Corrective Action | Action Verifier / QA | `ncr.action.verify` | `qa.supervisor01@mock.vertexpl.local` |
| ติดตามประสิทธิผลและปิด NCR | QA | `ncr.qa.followup`, `ncr.close` | `qa.supervisor01@mock.vertexpl.local` |

## สถานะ NCR ที่ใช้งานจริง

| Status | ความหมาย | เจ้าของงานหลัก |
|---|---|---|
| `DRAFT` | ฉบับร่าง | ผู้รายงาน |
| `RETURNED_FOR_CORRECTION` | ข้อมูลไม่ครบและถูกส่งกลับ | ผู้รายงาน |
| `INITIAL_REVIEW` | รอตรวจความครบถ้วน | Initial Reviewer / QA |
| `PENDING_MANAGER_APPROVAL` | รออนุมัติ Disposition | Plant Manager |
| `RETURNED_FOR_DISPOSITION_REVISION` | Disposition ถูกส่งกลับแก้ไข | Initial Reviewer / QA |
| `DISPOSITION_APPROVED` | Disposition ผ่านแล้ว; จัดทำหรือขออนุมัติแผน Action | Responsible Department (จัดทำแผน) หรือหัวหน้าแผนกที่รับผิดชอบ (อนุมัติแผน) ตามสถานะ Action |
| `PENDING_DESTRUCTION_APPROVAL` | แผน SCRAP ผ่านแล้วและรออนุมัติทำลาย | Managing Director |
| `ACTION_IN_PROGRESS` | ดำเนิน Corrective Action | Responsible Department |
| `PENDING_ACTION_VERIFICATION` | รอตรวจยืนยันผล Action | Action Verifier / QA |
| `RETURNED_FOR_REWORK` | Verification หรือ QA Follow-up ไม่ผ่าน | Responsible Department |
| `QA_VERIFIED` | Action ผ่าน Verification และรอติดตามประสิทธิผล | QA |
| `CLOSED` | ปิด NCR แล้ว | ไม่มีงานถัดไป |

## ข้อเท็จจริงที่ควรใช้เมื่อตรวจสอบระบบ

- ไม่มีสถานะ `SUBMITTED` ใน workflow ปัจจุบัน: การส่งจาก `DRAFT` หรือ `RETURNED_FOR_CORRECTION` ไป `INITIAL_REVIEW` โดยตรง
- Initial Review ที่ `COMPLETE` สร้าง Disposition สถานะ `PENDING` และเปลี่ยน NCR ไป `PENDING_MANAGER_APPROVAL` ในคำสั่งเดียว
- NCR คงสถานะ `DISPOSITION_APPROVED` ระหว่างจัดทำ รออนุมัติ หรือถูกปฏิเสธแผน Corrective Action; ต้องดู `action_status` และ Cycle ประกอบ
- Branch `SCRAP` ต้องผ่านทั้งการอนุมัติ Disposition, การอนุมัติ Corrective Action และการอนุมัติทำลาย
- Rework สร้าง Corrective Action Cycle ใหม่และต้องเข้าสู่การอนุมัติแผนอีกครั้ง; กรณี `SCRAP` ต้องอนุมัติการทำลายของ Cycle ใหม่อีกครั้ง
- QA Follow-up ผล `EFFECTIVE` ปิด NCR เป็น `CLOSED` โดยตรง ส่วน `NEED_MORE_TIME` คง `QA_VERIFIED`

## Source of truth

- `routes/web.php`
- `app/Http/Controllers/NcrReportController.php`
- `app/Services/NcrWorkflowService.php`
- `config/ncr.php`
- `database/seeders/NcrFoundationSeeder.php`
- `database/seeders/NcrMockupSeeder.php`

