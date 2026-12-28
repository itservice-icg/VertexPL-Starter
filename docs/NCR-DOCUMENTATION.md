# VertexPL NCR — Documentation Archive

> **สถานะเอกสาร:** Historical archive — ห้ามใช้ส่วน Source 01–14 เป็นข้อกำหนดของระบบปัจจุบัน
>
> เอกสารอ้างอิงระบบปัจจุบันคือ [NCR-CURRENT-FLOWCHART.md](NCR-CURRENT-FLOWCHART.md) และคำศัพท์กลางอยู่ที่ [CONTEXT.md](../CONTEXT.md)

Consolidated on 2026-09-22. The embedded source documents are preserved for audit and historical context; they are not current runtime specifications.

## Evidence and precedence

- Business-process source: NCR-Online-Flow section. Code determines observed implementation. Resolve discrepancies explicitly.
- Newest static flow note is dated 2026-09-21 and refers to a different source directory: D:/01_Project/VertexPL-Starter/VertexPL. It is not evidence of fresh checks in this copy.
- FINAL_REPORT covers historical 2026-09-16 acceptance and reports 176 tests passed then; MySQL concurrency was blocked. No tests were run during documentation cleanup.
- Historical supervisor notes date mainly to 2026-09-17. Do not treat previous PASS/ACTIVE/BLOCKED statuses as live results.
- Original Markdown files and pre-change README are backed up in ../.doc-archive/vertexpl-markdown-originals-20260922-105340.zip. Backup verified by SHA256 after extraction.
- Sources 09–14 and the `.codex/...` paths cited throughout this archive come from `.codex/`, a local AI-agent working directory. It is not part of this repository (it is git-ignored), so those paths do not resolve here. The embedded copies below are the only versions kept in the repo; the originals are also in the backup archive above.
- At the 2026-09-22 consolidation, legacy filenames/references were left intact and application code, routes, tests, DB, and business rules were not changed. The current implementation update below records later changes.

## Current workflow — verified from source on 2026-09-28

The canonical as-is flow, roles, permissions, SCRAP branch, Action states, and Rework loop are maintained in [NCR-CURRENT-FLOWCHART.md](NCR-CURRENT-FLOWCHART.md).

The following obsolete workflow elements have been removed from the active application:

| Removed element | Current behavior |
|---|---|
| NCR status `SUBMITTED` | `DRAFT` and `RETURNED_FOR_CORRECTION` submit directly to `INITIAL_REVIEW` |
| Separate `startInitialReview` action | The reviewer works directly from `INITIAL_REVIEW` |
| Separate normal-flow Disposition draft submission | A complete Initial Review creates a pending Disposition and moves directly to `PENDING_MANAGER_APPROVAL`; the legacy submit endpoint remains only for old draft records |
| NCR status `PENDING_QA_CLOSURE` | Removed; QA Follow-up remains in `QA_VERIFIED` until its result determines the next state |
| `readyForClosure` and separate close request | `EFFECTIVE` QA Follow-up validates the current Action Cycle and closes the NCR atomically |
| Manager `closureDecision` | Removed from routes and service; it is not a closure prerequisite |
| NCR status `CANCELLED` | Removed from the active status catalog; no cancel transition exists |

Active NCR statuses are:

`DRAFT`, `RETURNED_FOR_CORRECTION`, `INITIAL_REVIEW`, `PENDING_MANAGER_APPROVAL`, `RETURNED_FOR_DISPOSITION_REVISION`, `PENDING_DESTRUCTION_APPROVAL`, `DISPOSITION_APPROVED`, `ACTION_IN_PROGRESS`, `PENDING_ACTION_VERIFICATION`, `RETURNED_FOR_REWORK`, `QA_VERIFIED`, and `CLOSED`.

Historical status-history rows are retained for audit. References below to removed routes, methods, statuses, tests, or line numbers describe older revisions and must not be interpreted as current behavior.

## Historical archive contents — not current behavior

- [docs/NCR-Online-Flow.md](#source-01)
- [docs/NCR-CURRENT-CODE-FLOW-2026-09-21.md](#source-02)
- [docs/NCR-UXUI-AUDIT-BACKLOG-2026-09-18.md](#source-03)
- [docs/NCR-Test-Cases.md](#source-04)
- [docs/FINAL_REPORT.md](#source-05)
- [docs/NCR_CODE_FLOW_DIAGRAM.md](#source-06)
- [docs/LARAVEL-NCR-MAIN-SUPERVISOR.md](#source-07)
- [docs/NCR_MOCK_USERS.md](#source-08)
- [.codex/work-queue.md](#source-09)
- [.codex/progress.md](#source-10)
- [.codex/ncr-gap-analysis.md](#source-11)
- [.codex/ncr-flow-validation.md](#source-12)
- [.codex/file-ownership.md](#source-13)
- [.codex/project-map.md](#source-14)

---

<a id="source-01"></a>

## Source 01: docs/NCR-Online-Flow.md

<!-- BEGIN SOURCE: docs/NCR-Online-Flow.md -->
# NCR Online Flow

> เอกสารนี้ถอด Flow จากไฟล์ `Untitled Diagram.drawio(1).html`
> โดยคงชื่อขั้นตอน บทบาท เงื่อนไข และสถานะตามแผนภาพต้นฉบับ

## 1. ภาพรวม

Flow NCR Online ครอบคลุมตั้งแต่การสร้าง NCR, ตรวจสอบข้อมูล, กำหนด Disposition,
เสนอ Corrective Action, ดำเนินการ, ตรวจผลโดย QA, Follow-up ประสิทธิผล
จนถึงการปิด NCR

บทบาทที่ปรากฏใน Swimlane:

| ลำดับ | บทบาท |
|---|---|
| 1 | ผู้รายงาน |
| 2 | ผจก.แผนกที่เปิด NCR |
| 3 | รองกรรมการผู้จัดการ |
| 4 | ระบบ |
| 5 | หน่วยงานรับผิดชอบ |
| 6 | QA |
| 7 | กรรมการผู้จัดการ |
| 8 | สถานะระบบ |

---

## 2. Flow หลัก

```mermaid
flowchart TD
    A([เริ่ม]) --> B[ผู้รายงาน: สร้าง NCR<br/>บันทึกข้อมูล / หลักฐาน]
    B --> C[ผจก.แผนกที่เปิด NCR: ส่งตรวจสอบ]
    C --> D{ข้อมูลครบถ้วน<br/>และถูกต้อง?}

    D -- ไม่ครบ --> E[ส่งกลับผู้รายงาน<br/>แก้ไขข้อมูล]
    E --> B

    D -- ครบ --> F[Initial Review<br/>กำหนด Disposition]
    F --> G{อนุมัติ<br/>Disposition?}

    G -- ไม่อนุมัติ --> H[ทบทวน / เสนอ<br/>Disposition ใหม่]
    H --> F

    G -- อนุมัติ --> I[หน่วยงานรับผิดชอบ:<br/>เสนอวิธีการแก้ไข<br/>และระยะเวลาดำเนินการ]
    I --> J{หัวหน้าแผนกที่รับผิดชอบ:<br/>อนุมัติ Corrective Action<br/>และระยะเวลาดำเนินการ?}

    J -- ไม่อนุมัติ --> I
    J -- อนุมัติ --> K{ระบบตรวจ<br/>Disposition = S ?}

    K -- ไม่ใช่ S --> L[หน่วยงานรับผิดชอบ:<br/>ดำเนินการตามแผนที่อนุมัติ<br/>และส่งตรวจผล]

    K -- ใช่ S --> M{กรรมการผู้จัดการ:<br/>อนุมัติการทำลาย?}
    M -- ไม่อนุมัติ --> I
    M -- อนุมัติ --> L

    L --> N{QA ตรวจผล<br/>ผ่าน?}

    N -- ไม่ผ่าน --> O[หน่วยงานรับผิดชอบ:<br/>แก้ไขเพิ่มเติม / Rework]
    O --> I

    N -- ผ่าน --> P[QA ยืนยันผลตรวจสอบ]
    P --> Q{Follow-up<br/>มีประสิทธิผลและพร้อมปิด?}

    Q -- ยังปิดไม่ได้ --> O
    Q -- พร้อมปิด --> R[QA เสนอพร้อมปิด NCR]
    R --> S[QA ปิด NCR]
    S --> T([CLOSED])
```

---

## 3. รายละเอียดแต่ละขั้นตอน

### ขั้นตอนที่ 1 — สร้าง NCR และบันทึกข้อมูล / หลักฐาน

**ผู้รับผิดชอบ:** ผู้รายงาน

การดำเนินการ:

- สร้าง NCR
- บันทึกข้อมูล NCR
- แนบหรือบันทึกหลักฐานที่เกี่ยวข้อง

**สถานะ:** `DRAFT`

---

### ขั้นตอนที่ 2 — ส่ง NCR เพื่อตรวจสอบ

**ผู้ดำเนินการตามตำแหน่งใน Swimlane:** ผจก.แผนกที่เปิด NCR

การดำเนินการ:

- ส่ง NCR เข้าสู่กระบวนการตรวจสอบ

**สถานะ:** `SUBMITTED`

---

### ขั้นตอนที่ 3 — ตรวจความครบถ้วนและถูกต้อง

**ผู้ตรวจ:** ผจก.แผนกที่เปิด NCR

ระบบเข้าสู่ Decision:

> ข้อมูลครบถ้วนและถูกต้อง?

#### กรณีไม่ครบ

- ส่งกลับผู้รายงาน
- ผู้รายงานแก้ไขข้อมูล
- Flow กลับไปยังการสร้าง/แก้ไข NCR
- จากนั้นส่งตรวจสอบใหม่

**สถานะ:** `RETURNED_FOR_CORRECTION`

#### กรณีครบ

ดำเนินการต่อไปยัง Initial Review

---

### ขั้นตอนที่ 4 — Initial Review + กำหนด Disposition

**ผู้ดำเนินการตาม Swimlane:** ผจก.แผนกที่เปิด NCR

การดำเนินการ:

- Initial Review
- กำหนด Disposition

**สถานะ:** `INITIAL_REVIEW`

จากนั้นส่งเข้าสู่การพิจารณาอนุมัติ Disposition

---

### ขั้นตอนที่ 5 — ผู้จัดการโรงงานพิจารณา Disposition

แผนภาพกำหนด Decision:

> อนุมัติ Disposition?

สถานะระหว่างรอพิจารณา:

`PENDING_MANAGER_APPROVAL`

#### กรณีอนุมัติ

**สถานะ:** `DISPOSITION_APPROVED`

ดำเนินการต่อไปยัง Corrective Action

#### กรณีไม่อนุมัติ

- ทบทวน / เสนอ Disposition ใหม่
- กลับไป Initial Review และกำหนด Disposition ใหม่

**สถานะ:** `RETURNED_FOR_DISPOSITION_REVISION`

---

### ขั้นตอนที่ 6 — หน่วยงานรับผิดชอบเสนอ Corrective Action + ระยะเวลา

**ผู้รับผิดชอบ:** หน่วยงานรับผิดชอบ

การดำเนินการ:

- เสนอวิธีการแก้ไข
- กำหนดระยะเวลาดำเนินการ
- ส่งอนุมัติ

**ผู้อนุมัติ Corrective Action:** หัวหน้าแผนกที่รับผิดชอบ

> **ยืนยันแล้ว (2026-12-18):** เจ้าของกระบวนการให้ยึดตามโค้ด ผู้อนุมัติ Corrective Action คือหัวหน้าแผนกที่รับผิดชอบ (`DEPARTMENT_HEAD` หรือ `ADMIN` ของแผนกนั้น ที่มีสิทธิ์ `ncr.action.manage`) หรือ Administrator / Super Admin ตาม `User::canApproveCorrectiveActionIn()` ข้อความ "รองกรรมการผู้จัดการ" ใน source Flow เป็นข้อกำหนดเดิม

หัวหน้าแผนกที่รับผิดชอบเป็นผู้พิจารณาอนุมัติทั้ง:

- วิธีการแก้ไข (Corrective Action)
- ระยะเวลาดำเนินการ / target time

#### กรณีไม่อนุมัติ

กลับไปปรับวิธีการแก้ไขและระยะเวลาดำเนินการ

#### กรณีอนุมัติ

ระบบดำเนินการตรวจประเภท Disposition ต่อ

**สถานะที่แสดงในช่วงนี้:** `ACTION_IN_PROGRESS`

---

### ขั้นตอนที่ 7 — ตรวจกรณี S = ทำลาย

ระบบตรวจ:

> `Disposition = S ? (ทำลาย)`

#### กรณีไม่ใช่ S

ดำเนินการตามแผนที่อนุมัติได้ทันที

#### กรณีใช่ S

ต้องเข้าสู่การพิจารณาของ **กรรมการผู้จัดการ**

Decision:

> อนุมัติการทำลาย?

##### อนุมัติ

ดำเนินการตามแผนที่อนุมัติ

##### ไม่อนุมัติ

กลับไปยังการเสนอวิธีการแก้ไขและระยะเวลาดำเนินการ

> เงื่อนไขนี้ใช้เฉพาะกรณี `S = ทำลาย`

---

### ขั้นตอนที่ 8 — ดำเนินการตามแผน / ส่งตรวจผล / QA ตรวจผล

**หน่วยงานรับผิดชอบ**

- ดำเนินการตามแผนที่ได้รับอนุมัติ
- ส่งผลให้ QA ตรวจสอบ

**สถานะ:** `PENDING_ACTION_VERIFICATION`

จากนั้น QA ตรวจผล:

> ผ่าน?

#### ไม่ผ่าน

- ส่งกลับหน่วยงานรับผิดชอบ
- แก้ไขเพิ่มเติม / Rework
- กลับไปเสนอวิธีการแก้ไขและระยะเวลาอีกครั้ง

**สถานะ:** `RETURNED_FOR_REWORK`

#### ผ่าน

ดำเนินการต่อไปยัง QA ยืนยันผลตรวจสอบ

---

### ขั้นตอนที่ 9 — QA ยืนยันผลและ Follow-up ประสิทธิผล

**ผู้รับผิดชอบ:** QA

การดำเนินการ:

1. QA ยืนยันผลตรวจสอบ
2. Follow-up ผลหลังดำเนินการ
3. ตรวจว่าการแก้ไขมีประสิทธิผลหรือไม่
4. ตรวจว่าพร้อมปิด NCR หรือไม่

**สถานะ:** `QA_VERIFIED`

Decision:

> มีประสิทธิผลและพร้อมปิด?

#### ยังปิดไม่ได้

- ส่งกลับ Rework
- หน่วยงานรับผิดชอบแก้ไขเพิ่มเติม
- กลับเข้าสู่ Corrective Action Flow

#### พร้อมปิด

ดำเนินการต่อไปยัง QA เสนอพร้อมปิด NCR

---

### ขั้นตอนที่ 10 — QA เสนอพร้อมปิด NCR

**ผู้รับผิดชอบ:** QA

QA เสนอว่า NCR พร้อมสำหรับการปิด

**สถานะ:** `PENDING_QA_CLOSURE`

จากแผนภาพมีเส้นทางจากจุดนี้ไปยัง:

- `QA ปิด NCR`
- กล่องข้อความ `แจ้งเปิด NCR`

แผนภาพต้นฉบับไม่ได้ระบุรายละเอียดเพิ่มเติมว่า `แจ้งเปิด NCR`
ใช้เพื่อแจ้งบุคคลใดหรือมีผลต่อการอนุมัติการปิดหรือไม่

---

### ขั้นตอนที่ 11 — QA ปิด NCR

**ผู้รับผิดชอบ:** QA

QA ดำเนินการปิด NCR

**สถานะสุดท้าย:** `CLOSED`

---

## 4. State Flow

```text
DRAFT
  ↓
SUBMITTED
  ↓
ตรวจความครบถ้วน
  ├─ ไม่ครบ → RETURNED_FOR_CORRECTION
  │             ↓
  │           แก้ไข
  │             ↓
  │           ส่งใหม่
  │
  └─ ครบ → INITIAL_REVIEW
              ↓
        PENDING_MANAGER_APPROVAL
              ↓
        อนุมัติ Disposition?
          ├─ ไม่อนุมัติ
          │    ↓
          │ RETURNED_FOR_DISPOSITION_REVISION
          │    ↓
          │ กลับ Initial Review
          │
          └─ อนุมัติ
               ↓
          DISPOSITION_APPROVED
               ↓
          ACTION_IN_PROGRESS
               ↓
        ตรวจ Disposition = S ?
          ├─ S → ขออนุมัติการทำลาย
          └─ ไม่ใช่ S
               ↓
       ดำเนินการตามแผน
               ↓
     PENDING_ACTION_VERIFICATION
               ↓
          QA ตรวจผล
          ├─ ไม่ผ่าน
          │    ↓
          │ RETURNED_FOR_REWORK
          │    ↓
          │ Corrective Action ใหม่
          │
          └─ ผ่าน
               ↓
          QA_VERIFIED
               ↓
       Follow-up ประสิทธิผล
          ├─ ยังปิดไม่ได้ → Rework
          │
          └─ พร้อมปิด
               ↓
       PENDING_QA_CLOSURE
               ↓
             CLOSED
```

---

## 5. Decision / Loop สำคัญ

| จุดตัดสินใจ | ผ่าน / อนุมัติ | ไม่ผ่าน / ไม่อนุมัติ |
|---|---|---|
| ข้อมูลครบถ้วนและถูกต้อง? | Initial Review | กลับผู้รายงานแก้ไข |
| อนุมัติ Disposition? | Corrective Action | ทบทวน Disposition ใหม่ |
| หัวหน้าแผนกที่รับผิดชอบอนุมัติ Corrective Action? | ตรวจ `Disposition = S` | กลับปรับ Corrective Action |
| `Disposition = S ?` | ขอกรรมการผู้จัดการอนุมัติทำลาย | ดำเนินการตามแผน |
| อนุมัติการทำลาย? | ดำเนินการตามแผน | กลับ Corrective Action |
| QA ตรวจผลผ่าน? | QA ยืนยันผล | Rework |
| Follow-up พร้อมปิด? | เสนอปิด NCR | Rework |

---

## 6. รายการสถานะทั้งหมด

| ลำดับ | Status |
|---:|---|
| 1 | `DRAFT` |
| 2 | `SUBMITTED` |
| 3 | `RETURNED_FOR_CORRECTION` |
| 4 | `INITIAL_REVIEW` |
| 5 | `PENDING_MANAGER_APPROVAL` |
| 6 | `DISPOSITION_APPROVED` |
| 7 | `RETURNED_FOR_DISPOSITION_REVISION` |
| 8 | `ACTION_IN_PROGRESS` |
| 9 | `PENDING_ACTION_VERIFICATION` |
| 10 | `RETURNED_FOR_REWORK` |
| 11 | `QA_VERIFIED` |
| 12 | `PENDING_QA_CLOSURE` |
| 13 | `CLOSED` |

---

## 7. จุดที่ควรยืนยันจากเจ้าของ Process

มีบางจุดในแผนภาพที่ควรยืนยันก่อนนำไปเขียน Business Logic จริง:

1. **ขั้นตอนที่ 5**
   - ชื่อขั้นตอนเขียนว่า `ผู้จัดการโรงงานพิจารณา Disposition`
   - แต่ตำแหน่ง Decision ใน Swimlane อยู่ในคอลัมน์ `รองกรรมการผู้จัดการ`
   - ควรยืนยันว่าผู้อนุมัติจริงคือบทบาทใด

2. **สถานะระหว่างรออนุมัติ Corrective Action**
   - ผู้อนุมัติ Corrective Action ยืนยันแล้ว (2026-12-18) ว่าเป็นหัวหน้าแผนกที่รับผิดชอบ ตามโค้ด
   - Flow มีการ `ส่งอนุมัติ`, `อนุมัติ`, `ไม่อนุมัติ`
   - แต่ไม่มี Status เฉพาะสำหรับสถานะ "รออนุมัติ Corrective Action"
   - ดังนั้นจุดที่ยังต้องยืนยันคือรูปแบบ Status ที่ใช้ระหว่างรออนุมัติ ไม่ใช่บทบาทผู้อนุมัติ

3. **ขั้นตอนที่ 10**
   - `QA เสนอพร้อมปิด NCR` เชื่อมไปทั้ง `QA ปิด NCR`
     และกล่อง `แจ้งเปิด NCR`
   - จุดประสงค์ของ `แจ้งเปิด NCR` ยังไม่ได้อธิบายในแผนภาพ

4. **การกลับจาก Rework**
   - Flow กลับไปที่ `เสนอวิธีการแก้ไข / และระยะเวลาดำเนินการ`
   - ดังนั้น Rework เป็นการวนกลับเข้าสู่ Corrective Action ไม่ใช่แค่แก้ผลเดิมแล้วส่ง QA โดยตรง

---

## 8. สรุป Flow แบบสั้น

```text
สร้าง NCR
→ ส่งตรวจ
→ ตรวจความครบถ้วน
→ Initial Review / Disposition
→ อนุมัติ Disposition
→ Corrective Action
→ ตรวจกรณี S = ทำลาย
→ ดำเนินการ
→ QA Verify
→ Follow-up
→ QA เสนอปิด
→ QA ปิด NCR
```

ถ้าเกิด Reject / Fail ในแต่ละ Decision ระบบจะวนกลับไปยังจุดแก้ไขที่เกี่ยวข้อง
แทนที่จะจบ Process ทันที

<!-- END SOURCE: docs/NCR-Online-Flow.md -->

---

<a id="source-02"></a>

## Source 02: docs/NCR-CURRENT-CODE-FLOW-2026-09-21.md

<!-- BEGIN SOURCE: docs/NCR-CURRENT-CODE-FLOW-2026-09-21.md -->
# NCR ปัจจุบัน — Flow จากโค้ดจริง (21 กันยายน 2026)

ขอบเขต: อ่านเฉพาะ source code ใน `D:/01_Project/VertexPL-Starter/VertexPL` โดยเริ่มจาก `routes/web.php` → `app/Http/Controllers/NcrReportController.php` → `app/Services/NcrWorkflowService.php` → models, migration, seeders, requests, event/listener. ไม่ใช้ flow ในเอกสารเก่ามาอ้างเป็นหลักฐาน ไม่แก้ application code และไม่ได้ทดสอบ runtime/ฐานข้อมูลจริง

## Mermaid flowchart

```mermaid
flowchart TD
    START([เริ่ม: ผู้รายงานเปิดฟอร์ม]) --> CREATE["NCR Reporter: store / createDraft<br/>NCR = DRAFT"]
    CREATE --> SUBMIT["Reporter: submit<br/>NCR = SUBMITTED"]
    SUBMIT --> REVIEW_GATE{"Initial Reviewer / QA<br/>เริ่มตรวจหรือส่งกลับ?"}
    REVIEW_GATE -->|returnForCorrection + reason| RETURNED["RETURNED_FOR_CORRECTION"]
    RETURNED --> EDIT["Reporter: updateDraft<br/>แก้ข้อมูล / version_no"]
    EDIT --> SUBMIT
    REVIEW_GATE -->|startInitialReview| REVIEW["INITIAL_REVIEW"]
    REVIEW --> REVIEW_RESULT{"initialReview<br/>review_result?"}
    REVIEW_RESULT -->|INCOMPLETE + note| RETURNED
    REVIEW_RESULT -->|COMPLETE| DISP_DRAFT["สร้าง Disposition: DRAFT<br/>NCR ยังเป็น INITIAL_REVIEW"]
    DISP_DRAFT --> DISP_SUBMIT["submitDisposition<br/>Disposition = PENDING<br/>NCR = PENDING_MANAGER_APPROVAL"]
    DISP_SUBMIT --> MANAGER{"Plant Manager: managerDecision?"}
    MANAGER -->|REJECTED + note| DISP_RETURN["RETURNED_FOR_DISPOSITION_REVISION<br/>Disposition = REJECTED"]
    DISP_RETURN --> DISP_REVISE["Reviewer / QA: reviseDisposition<br/>Disposition revision ใหม่ = DRAFT"]
    DISP_REVISE --> DISP_SUBMIT
    MANAGER -->|APPROVED| DISP_OK["DISPOSITION_APPROVED<br/>Cycle 1 = DRAFT"]
    DISP_OK --> PLAN["Responsible Department:<br/>create / update Corrective Action<br/>Action = OPEN หรือ REJECTED"]
    PLAN --> PLAN_SUBMIT["submitCorrectiveActionsForApproval<br/>Action และ Cycle = PENDING_APPROVAL<br/>NCR ยังคง DISPOSITION_APPROVED"]
    PLAN_SUBMIT --> ACTION_DECISION{"หัวหน้าแผนกที่รับผิดชอบ<br/>correctiveActionDecision?"}
    ACTION_DECISION -->|REJECTED| ACTION_REJECT["Action และ Cycle = REJECTED<br/>NCR = DISPOSITION_APPROVED"]
    ACTION_REJECT --> PLAN
    ACTION_DECISION -->|APPROVED| SCRAP{"Disposition type code = SCRAP?"}
    SCRAP -->|ใช่| DEST_PENDING["Action และ Cycle = APPROVED<br/>NCR = PENDING_DESTRUCTION_APPROVAL"]
    DEST_PENDING --> DEST_DECISION{"Managing Director<br/>destructionDecision?"}
    DEST_DECISION -->|REJECTED| DEST_REJECT["Action และ Cycle = REJECTED<br/>NCR = DISPOSITION_APPROVED"]
    DEST_REJECT --> PLAN
    DEST_DECISION -->|APPROVED| EXECUTE["NCR = ACTION_IN_PROGRESS<br/>SCRAP: Action = IN_PROGRESS<br/>อื่น ๆ: Action = APPROVED จนกว่าจะอัปเดต"]
    SCRAP -->|ไม่ใช่| EXECUTE
    EXECUTE --> EXEC_UPDATE["Responsible Department: updateCorrectiveAction<br/>อัปเดต progress / completion<br/>ห้ามเปลี่ยนแผนอนุมัติแล้ว"]
    EXEC_UPDATE --> VERIFY_SUBMIT["submitActionsForVerification<br/>required actions = COMPLETED, 100%<br/>NCR = PENDING_ACTION_VERIFICATION"]
    VERIFY_SUBMIT --> VERIFY_DECISION{"Action Verifier / QA: verifyActions?"}
    VERIFY_DECISION -->|FAILED + return_reason| REWORK_RETURN["RETURNED_FOR_REWORK"]
    REWORK_RETURN --> REWORK_START["Responsible Department: startRework<br/>สร้าง Cycle ใหม่ DRAFT และ clone Action OPEN"]
    REWORK_START --> PLAN
    VERIFY_DECISION -->|PASSED| QA_STAGE["Action ที่ COMPLETED = VERIFIED<br/>NCR = QA_VERIFIED"]
    QA_STAGE --> QA_RETURN{"QA ส่งกลับเองหรือบันทึก follow-up?"}
    QA_RETURN -->|returnForReworkFromQa + reason| REWORK_RETURN
    QA_RETURN -->|saveQaFollowup| QA_RESULT{"effectiveness_result?"}
    QA_RESULT -->|NOT_EFFECTIVE| REWORK_RETURN
    QA_RESULT -->|NEED_MORE_TIME| QA_STAGE
    QA_RESULT -->|EFFECTIVE| QA_READY["readyForClosure<br/>ต้องมี follow-up ล่าสุด EFFECTIVE<br/>และทุก Action ใน Cycle = VERIFIED"]
    QA_READY --> QA_PENDING["PENDING_QA_CLOSURE"]
    QA_PENDING -->|QA: close + checklist| CLOSED(["CLOSED<br/>บันทึก ncr_closures / closed_at / closed_by"])
    QA_PENDING -.->|ทางเลือก: closureDecision| CLOSURE_MGR{"Plant Manager: ตัดสินปิด?"}
    CLOSURE_MGR -.->|APPROVED: คงสถานะเดิม| QA_PENDING
    CLOSURE_MGR -->|REJECTED| EXECUTE
```

**การอ่าน diagram:** ลูกศรเส้นประที่ `closureDecision` คือ endpoint เสริม ไม่ใช่เงื่อนไขบังคับก่อน `close()`; `CANCELLED` อยู่ใน config/seed แต่ไม่พบฟังก์ชันหรือ route เปลี่ยนสถานะไปสู่ `CANCELLED` ในโมดูลที่ตรวจสอบ. `startRework` ตั้ง NCR กลับ `DISPOSITION_APPROVED` พร้อม Cycle ใหม่แบบ `DRAFT` และ clone Action แบบ `OPEN` ก่อนย้อนเข้าจุด `PLAN`; ไม่สร้าง Cycle 1 ซ้ำ.

## ขั้นตอนพร้อมจุดอ้างอิง (บรรทัดอ้างอิงตามเลข 0-based ของ Serena)

| ลำดับ | ผู้เกี่ยวข้อง / เงื่อนไข / ผลลัพธ์ | Controller → Service → Database |
|---|---|---|
| 1 สร้างร่าง | `NCR Reporter` มี `ncr.create`; ตรวจแผนก active; สร้างเลขเอกสารและ status `DRAFT`, owner เป็นผู้รายงาน | `NcrReportController::store` → `NcrWorkflowService::createDraft` บรรทัด 32 → `NcrNumberService`, `ncr_reports`, `ncr_items`, `ncr_attachments`, `ncr_status_history` |
| 2 ส่ง / ส่งกลับ | Reporter เจ้าของหรือ Super Admin ส่งได้เมื่อ `DRAFT` หรือ `RETURNED_FOR_CORRECTION`; `SUBMITTED` ถูกผู้มีสิทธิ์ `ncr.review` ส่งกลับได้โดยบังคับเหตุผล; Reporter แก้และส่งใหม่ | `submit`, `returnForCorrection`, `update` → `submit` บรรทัด 62, `returnForCorrection` 68, `updateDraft` 49 → `ncr_reports`, `ncr_status_history`, `ncr_items` |
| 3 Initial review | `ncr.review` เริ่มจาก `SUBMITTED` → `INITIAL_REVIEW`; บันทึก `COMPLETE` หรือ `INCOMPLETE`; ไม่ครบกลับ Reporter; ครบสร้าง Disposition `DRAFT` แต่ status NCR ยัง `INITIAL_REVIEW` | `startInitialReview`, `initialReview` → service บรรทัด 74 และ 82 → `ncr_initial_reviews`, `ncr_dispositions`, `ncr_reports`, `ncr_status_history` |
| 4 เสนอ Disposition | `ncr.disposition.manage` ส่ง DRAFT เพื่ออนุมัติ → `PENDING_MANAGER_APPROVAL`; ถ้าถูกปฏิเสธ สร้าง revision ใหม่และส่งอีกครั้ง | `submitDisposition`, `reviseDisposition` → service บรรทัด 103 และ 97 → `ncr_dispositions`, `ncr_reports` |
| 5 ผู้จัดการพิจารณา | Seeder กำหนด `Plant Manager` มี `ncr.disposition.approve`; `APPROVED` → `DISPOSITION_APPROVED` + สร้าง Cycle 1 `DRAFT`; `REJECTED` พร้อมหมายเหตุ → `RETURNED_FOR_DISPOSITION_REVISION` | `managerDecision` → service บรรทัด 110 → `ncr_approvals`, `ncr_dispositions`, `ncr_corrective_action_cycles`, `ncr_reports` |
| 6 จัดทำและขออนุมัติแผน | `Responsible Department` / `ncr.action.manage`, สังกัดแผนกตรง Disposition ที่อนุมัติ (Super Admin ได้รับยกเว้น); ต้องมี Action อย่างน้อยหนึ่งรายการ, สถานะ `OPEN`/`REJECTED`; ส่งแล้วสร้าง immutable plan snapshot/hash; Action + Cycle เป็น `PENDING_APPROVAL`, NCR ยัง `DISPOSITION_APPROVED` | `storeCorrectiveAction`, `updateCorrectiveAction`, `submitCorrectiveActionsForApproval` → service บรรทัด 186, 221, 289 → `ncr_corrective_actions`, `ncr_action_assignees`, `ncr_action_attachments`, `ncr_action_progress_history`, `ncr_corrective_action_cycles`, `ncr_corrective_action_plan_snapshots` |
| 7 อนุมัติแผน / ทำลาย | ผู้อนุมัติคือหัวหน้าแผนกที่รับผิดชอบ (`DEPARTMENT_HEAD`/`ADMIN` ของแผนกตาม Disposition) หรือ Administrator / Super Admin ตาม `User::canApproveCorrectiveActionIn()`; ปฏิเสธกลับจัดทำแผน; อนุมัติแล้ว `SCRAP` ไป `PENDING_DESTRUCTION_APPROVAL` เพื่อให้ `Managing Director` (`ncr.destruction.approve`) อนุมัติอีกทอด; ถูกปฏิเสธย้อนกลับ `DISPOSITION_APPROVED`; อนุมัติจึง `ACTION_IN_PROGRESS`; ประเภทอื่นเข้า `ACTION_IN_PROGRESS` ทันที | `correctiveActionDecision`, `destructionDecision` → service บรรทัด 352, 145 → `ncr_approvals`, `ncr_dispositions`, `ncr_corrective_actions`, `ncr_corrective_action_cycles`, `ncr_reports` |
| 8 ดำเนินการและส่งยืนยัน | แผนที่อนุมัติห้ามเปลี่ยนรายละเอียดและ assignees; อัปเดตได้เฉพาะ progress/status/completion. ส่งตรวจจาก `ACTION_IN_PROGRESS` และมี Action อย่างน้อยหนึ่งรายการ; service ตั้ง required Action เป็น `COMPLETED`/100% พร้อมหมายเหตุเริ่มต้นเมื่อจำเป็น | `updateCorrectiveAction`, `submitActionsForVerification` → service บรรทัด 221 และ 380 → `ncr_corrective_actions`, `ncr_action_progress_history`, `ncr_reports` |
| 9 ยืนยัน / Rework | `Action Verifier` หรือ QA (`ncr.action.verify`): `PASSED` → Action `VERIFIED`, NCR `QA_VERIFIED`; `FAILED` → `RETURNED_FOR_REWORK`; Responsible Department เริ่ม rework โดย clone action ไป Cycle ใหม่ `DRAFT`/`OPEN` และกลับ `DISPOSITION_APPROVED` เพื่อขออนุมัติแผนใหม่ | `verifyActions`, `startRework` → service บรรทัด 433 และ 493 → `ncr_action_verifications`, `ncr_corrective_action_cycles`, `ncr_corrective_actions`, `ncr_action_assignees`, `ncr_reports` |
| 10 QA follow-up | QA (`ncr.qa.followup`) บันทึก `EFFECTIVE` หรือ `NEED_MORE_TIME` โดย NCR ยัง `QA_VERIFIED`; `NOT_EFFECTIVE` หรือส่งกลับเอง → `RETURNED_FOR_REWORK`. ไป `PENDING_QA_CLOSURE` ได้เมื่อผลล่าสุด `EFFECTIVE` และ Action ทุกตัวใน Cycle เป็น `VERIFIED` | `saveQaFollowup`, `returnForReworkFromQa`, `readyForClosure` → service บรรทัด 566, 605, 589 → `ncr_qa_followups`, `ncr_reports` |
| 11 ปิดงาน | QA (`ncr.close`) ส่ง `checklist_confirmed=accepted`, `closure_result`; service ยืนยัน follow-up ล่าสุด `EFFECTIVE` และ Action ทุกตัว `VERIFIED`, เปลี่ยนสถานะ `CLOSED`, บันทึก closure. `Plant Manager` อาจบันทึก `closureDecision` แยก: APPROVED คงสถานะ, REJECTED ย้อน `ACTION_IN_PROGRESS` แต่ **ไม่ใช่ prerequisite ของ close** | `close`, `closureDecision` → `NcrWorkflowService::close` บรรทัด 630, `managerClosureDecision` 613 → `ncr_closures`, `ncr_approvals`, `ncr_reports`, `ncr_status_history` |

## HTTP/API และ service

- NCR เป็น **authenticated web routes** ใน `routes/web.php` บรรทัด 27–65 ไม่ใช่ REST API ใน `routes/api.php` (ที่พบมีเพียง `GET /user` ภายใต้ `auth:sanctum`). Controller ส่งต่อไป `NcrWorkflowService` และ redirect ไป `ncr.show` หรือบางกรณี `ncr.index`.
- สำคัญ: `POST /ncr`, `POST /ncr/{ncr}/submit`, `POST /ncr/{ncr}/start-review`, `POST /ncr/{ncr}/initial-review`, `POST /ncr/{ncr}/disposition/submit`, `POST /ncr/{ncr}/manager-decision`, `POST /ncr/{ncr}/corrective-actions/submit-for-approval`, `POST /ncr/{ncr}/corrective-actions/decision`, `POST /ncr/{ncr}/destruction-decision`, `POST /ncr/{ncr}/corrective-actions/submit-for-verification`, `POST /ncr/{ncr}/corrective-actions/verify`, `POST /ncr/{ncr}/corrective-actions/start-rework`, `POST /ncr/{ncr}/qa-followup`, `POST /ncr/{ncr}/qa-followup/ready-for-closure`, `POST /ncr/{ncr}/close`, และ `POST /ncr/{ncr}/closure-decision` (พร้อม endpoint สำหรับ update/revise/return ใน routes เดียวกัน).
- `NcrWorkflowService::transition` บรรทัด 856 ทำ optimistic concurrency ด้วย `version_no`, บันทึก `ncr_reports`, `ncr_status_history`, และ audit; `createDraft` ใช้ `NcrNumberService` + `NcrFileUploadService` เมื่อมีไฟล์.
- บางจุด service dispatch `NcrWorkflowActivity`; `app/Providers/EventServiceProvider.php` map ไป `app/Listeners/CreateNcrNotification.php` เพื่อเขียนตาราง `notifications` (ผ่าน model `NcrNotification` ที่กำหนด `$table = 'notifications'`) ให้ owner ที่มีชื่อหรือสมาชิกหน่วยงาน owner (อัปเดต 2026-12-21: สมาชิกหน่วยงานถูกกรองด้วย `config('ncr.notification_permissions.<status>')` ให้เหลือเฉพาะคนที่ทำงานต่อได้, ไม่แจ้งผู้ที่ทำ action เอง, เมื่อ NCR เป็น `CLOSED` แจ้งเตือนเดิมที่ยังไม่อ่านถูกทำเป็นอ่านแล้ว, ข้อความเป็นภาษาไทยจาก `history_action_labels`/`status_labels`, และเมนูมี badge จำนวนที่ยังไม่อ่าน). **ไม่ควรตีความว่ามี event ในทุก transition**.
- `NcrVisibilityService::scope/canView` จำกัดการเห็นตามผู้รายงาน, owner, แผนก, การมอบหมายและสิทธิ์; ตัว Controller บังคับ permission ราย action ใน constructor. `NcrFoundationSeeder::run` กำหนด role permission ตามตารางข้างบน (เป็นนิยามจาก Seeder ไม่ใช่การยืนยันสิทธิ์ในฐานข้อมูล production).

## ข้อสังเกต / ไม่ยืนยัน

1. `config/ncr.php` ให้ label `PENDING_MANAGER_APPROVAL` ว่า “รอรองกรรมการผู้จัดการอนุมัติ Disposition” แต่ `NcrFoundationSeeder` ให้สิทธิ์อนุมัติ Disposition แก่ `Plant Manager` และ `managerDecision` บันทึก stage `PLANT_MANAGER_APPROVAL` จึงควรยึด role จาก authorization code ไม่ยึด label.
2. `NcrWorkflowService::close` มีคอมเมนต์ระบุชัดว่าการอนุมัติปิดโดย Manager/Factory ยังเป็นคำถามทางธุรกิจและไม่ได้เป็นเงื่อนไขบังคับ; `managerClosureDecision(APPROVED)` เพียงบันทึก approval ไม่เปลี่ยน status หรือ bump `version_no`.
3. `CANCELLED` มีใน status config, list, seed แต่ไม่พบ route/service สำหรับ cancel ในขอบเขตที่ตรวจ. ไม่วาดเส้นไป `CANCELLED`.
4. การส่ง Action ไปตรวจใน `submitActionsForVerification` ตั้ง `COMPLETED`/100%/completion note สำหรับ required actions ภายใน service เอง; ไม่ใช่หลักฐานว่า user กรอกครบเองหรือมีไฟล์ evidence ตามเงื่อนไขเสมอ.
5. `NcrWorkflowService::initialReview(COMPLETE)` ไม่เปลี่ยน `current_status` ออกจาก `INITIAL_REVIEW` จนกว่า `submitDisposition()` จะทำงาน.
6. เป็นการวิเคราะห์โค้ดแบบ static เท่านั้น: ไม่ยืนยันว่า migrations ถูก apply ครบ, seeder ตรงกับ role จริงของแต่ละ user หรือ workflow ทำงานผ่าน browser/DB production สำเร็จ.

หลักฐานหลัก: `routes/web.php`, `routes/api.php`, `app/Http/Controllers/NcrReportController.php`, `app/Services/NcrWorkflowService.php`, `app/Services/NcrVisibilityService.php`, `app/Models/NcrReport.php`, `config/ncr.php`, `database/seeders/NcrFoundationSeeder.php`, `database/migrations/2026_08_20_000002_create_ncr_core_tables.php`, `database/migrations/2026_08_20_000003_create_ncr_review_and_approval_tables.php`, `database/migrations/2026_08_25_000004_create_ncr_corrective_action_tables.php`, `database/migrations/2026_08_26_000005_create_ncr_action_verifications_table.php`, `database/migrations/2026_08_26_000006_create_ncr_qa_followups_and_closures_tables.php`, `database/migrations/2026_09_16_000010_create_ncr_corrective_action_cycles.php`, `database/migrations/2026_09_16_000011_add_rework_lineage_to_ncr_corrective_actions.php`, `app/Events/NcrWorkflowActivity.php`, `app/Listeners/CreateNcrNotification.php`, `app/Providers/EventServiceProvider.php`.




---
วิเคราะห์จาก flow และโค้ดปัจจุบันแล้ว โดยยังไม่ได้แก้โค้ด พบจุดซ้ำซ้อนหลัก 5 จุด
ลำดับ	Flow ที่ซ้ำ	ข้อเสนอ	ระดับ
1	closureDecision ของ Plant Manager	ตัดออก หรือกำหนดให้เป็น prerequisite จริง	สูงสุด
2	readyForClosure แล้ว QA ต้องกด close อีกครั้ง	รวมเป็นขั้นตอนเดียว	สูง
3	QA Follow-up = NOT_EFFECTIVE กับปุ่มส่งกลับ Rework โดยตรง	เหลือช่องทางเดียว	สูง
4	Initial Review/Revision สร้าง Disposition DRAFT แล้วต้องกด Submit อีกครั้ง	สร้างและส่งอนุมัติในคำสั่งเดียว	กลาง–สูง
5	อัปเดต Action เป็น 100%/COMPLETED แล้ว Submit Verification ตั้งค่าให้อีกครั้ง	เลือกกลไกเดียว	กลาง


1. closureDecision ไม่จำเป็นใน flow ปัจจุบัน
Plant Manager สามารถอนุมัติปิดได้ แต่:
- APPROVED แค่บันทึกข้อมูล ไม่เปลี่ยนสถานะ
- QA สามารถกดปิด NCR ได้โดยไม่ต้องผ่านการอนุมัตินี้
- close() ระบุชัดว่า Manager approval ไม่ใช่เงื่อนไข
หลักฐาน: [NcrWorkflowService.php (line 608)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:608) และ [NcrWorkflowService.php (line 625)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:625)
ข้อเสนอ: หากไม่มีข้อกำหนดให้ Plant Manager อนุมัติการปิดจริง ควรตัด flow นี้ทั้งหมด เพราะสร้างความเข้าใจผิดว่าต้องรออนุมัติ
2. readyForClosure กับ close ตรวจเงื่อนไขซ้ำกัน
ปัจจุบัน QA ต้อง:
1. บันทึก Follow-up เป็น EFFECTIVE
2. กด “ส่งเข้าสู่ขั้นตอนปิด”
3. กด “ปิด NCR” อีกครั้ง
ทั้ง readyForClosure() และ close() ตรวจซ้ำว่า:
- Follow-up ล่าสุดเป็น EFFECTIVE
- Action ในรอบปัจจุบันเป็น VERIFIED ทั้งหมด
หลักฐาน: [NcrWorkflowService.php (line 584)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:584) และ [NcrWorkflowService.php (line 625)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:625)
ข้อเสนอ: รวม readyForClosure กับ close หรือให้การบันทึก EFFECTIVE เปลี่ยนเป็น PENDING_QA_CLOSURE อัตโนมัติ จะลดอย่างน้อยหนึ่งคลิกโดยไม่ลด validation
3. การส่งกลับ Rework จาก QA มีสองช่องทาง
QA สามารถส่งกลับได้ทั้ง:
- บันทึก Follow-up เป็น NOT_EFFECTIVE
- กด returnForReworkFromQa โดยตรง
ทั้งคู่ลงท้ายที่ RETURNED_FOR_REWORK แต่ช่องทางตรงไม่สร้าง QA Follow-up record ทำให้หลักฐานไม่สม่ำเสมอ
หลักฐาน: [NcrWorkflowService.php (line 561)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:561) และ [NcrWorkflowService.php (line 600)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:600)
ข้อเสนอ: เหลือ NOT_EFFECTIVE + return_reason ช่องทางเดียว เพื่อให้มีประวัติการประเมินทุกครั้ง
4. การสร้าง Disposition กับการส่งอนุมัติแยกเป็นสองคลิกโดยไม่มีขั้นแก้ Draft
เมื่อ Initial Review เป็น COMPLETE ระบบสร้าง Disposition DRAFT แล้วหน้า UI แสดงเพียงปุ่มส่งอนุมัติ ไม่มี endpoint สำหรับแก้ Draft ระหว่างสองขั้นตอน
กรณี Revision ก็เหมือนกัน:
1. กรอก Revision และสร้าง DRAFT
2. โหลดหน้าใหม่
3. กดส่งผู้จัดการ
หลักฐาน: [NcrWorkflowService.php (line 83)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:83), [NcrWorkflowService.php (line 98)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:98) และ [show.blade.php (line 417)](D:/01_Project/VertexPL-Starter/VertexPL/resources/views/ncr/show.blade.php:417)
ข้อเสนอ: ให้ COMPLETE และ reviseDisposition สร้าง Disposition เป็น PENDING พร้อมเปลี่ยน NCR เป็น PENDING_MANAGER_APPROVAL ทันที
5. การยืนยัน Action เสร็จมีสองกลไกทับกัน
ผู้รับผิดชอบสามารถอัปเดต Action เป็น:
- COMPLETED
- Progress 100%
- Completion note
แต่เมื่อกดส่ง Verification ระบบจะตั้งค่าทั้งสามรายการให้อัตโนมัติอีกครั้ง แม้ผู้ใช้ไม่ได้อัปเดตก่อน
หลักฐาน: [NcrWorkflowService.php (line 375)](D:/01_Project/VertexPL-Starter/VertexPL/app/Services/NcrWorkflowService.php:375)
ควรเลือกหนึ่งแนวทาง:
- ถ้าต้องการติดตามความคืบหน้าจริง: Submit Verification ต้องตรวจอย่างเดียว ห้ามเติม 100%/COMPLETED ให้อัตโนมัติ
- ถ้าฟอร์ม FM-DQA-06 ไม่ต้องติดตาม progress: ตัดขั้นอัปเดต completion ออก แล้วถือว่าปุ่ม Submit คือการยืนยันว่าเสร็จ
ขั้นตอนที่ยังควรเก็บ
ไม่แนะนำให้ตัด:
- การอนุมัติ Disposition กับการอนุมัติ Corrective Action เพราะเป็นคนละสิ่ง: “เลือกแนวทาง” กับ “อนุมัติแผนดำเนินงาน”
- Destruction approval สำหรับ SCRAP เพราะเป็น control เพิ่มสำหรับงานทำลาย
- Action Verification กับ QA Follow-up เพราะเป็น “ตรวจว่างานทำแล้ว” เทียบกับ “ตรวจว่ามีประสิทธิผล”
- startRework เพราะเป็นจุดที่สร้าง Cycle ใหม่และ clone Action โดยผู้รับผิดชอบ
- startInitialReview หากต้องการเก็บเวลารับงานและป้องกัน reviewer ชนกัน แต่ถ้าไม่ใช้ข้อมูลนี้จริงก็เป็นตัวเลือกลดอีกหนึ่งคลิก
Flow ที่กระชับที่สุดควรเป็น:
Submit NCR → QA Review → Manager Approve Disposition → จัดทำ/อนุมัติ Action → Execute → Verify → QA Follow-up → Close
โดยแทรก Destruction Approval เฉพาะกรณี SCRAP และวนกลับ Rework เมื่อ Verification หรือ Follow-up ไม่ผ่านครับ
<!-- END SOURCE: docs/NCR-CURRENT-CODE-FLOW-2026-09-21.md -->

---

<a id="source-03"></a>

## Source 03: docs/NCR-UXUI-AUDIT-BACKLOG-2026-09-18.md

<!-- BEGIN SOURCE: docs/NCR-UXUI-AUDIT-BACKLOG-2026-09-18.md -->
# VertexPL — NCR UX/UI Audit → Actionable Backlog

- วันที่ตรวจสอบ: 2026-09-18 (Asia/Bangkok)
- Project: `D:\01_Project\VertexPL-Starter\VertexPL`
- เอกสารประเภท: งานที่ต้องแก้ (backlog); **ไม่ใช่รายงานว่าแก้ไขแล้ว**
- สถานะรวม: `TODO` — ยังไม่แก้ Source Code
- ขอบเขตหลักฐาน: Static inspection ของ Blade, Controller, Service, CSS/JS และผลทดสอบเดิม; **ยังไม่ได้ทดสอบภาพ UI / UX ด้วย Browser, ผู้ใช้จริง, หรือ Production**
- Baseline: `php artisan test --filter=NcrPresentationContractTest` ผ่าน 11 tests ในรอบตรวจสอบ; การตรวจทั้งชุดรอบก่อนผ่าน 179 tests / 1,095 assertions (ไม่ใช่ผลทดสอบหลังแก้)

## กติกาการทำงาน — Controlled UX/UI Redesign

1. ใช้โค้ดจริงเป็น Source of Truth ตรวจทุกจุดที่มีผลต่อ Workflow ก่อนแก้; คงข้อความในฟอร์ม FM-DQA-06 และ Flow ที่ผ่านการตกลงแล้ว ยกเว้นข้อความ UI ที่พิสูจน์แล้วว่าสื่อความหมายผิด (ต้องแก้โดยไม่เปลี่ยนผลทางธุรกิจ)
2. ห้ามแก้ Business Logic, Permission/Visibility policy, Route contract, API, Database Schema, การตัดสินใจอนุมัติ หรือการเปลี่ยนสถานะ โดยแอบแฝงว่าเป็นงาน UI; งานที่ต้องแตะ query/logic ให้แยกแผนและทดสอบ/รับรองขอบเขตโดยเฉพาะ
3. ไม่ลบข้อมูล ไม่รีเซ็ต DB และไม่ใช้บัญชี Production ทดสอบ; รักษา accessibility (keyboard, focus, label), responsive และข้อความแจ้งข้อผิดพลาด
4. แต่ละรายการดำเนินงาน `TODO → IN_PROGRESS → REVIEW → DONE` ได้ต่อเมื่อ acceptance criteria ผ่านและมีผลทดสอบแนบ; ถ้าไม่ผ่านให้ `REWORK` โดยไม่ mark DONE
5. P0 = UX อาจนำให้ทำงานผิด/ฟังก์ชันหลักขาด, P1 = ปัญหาใช้งานสำคัญ, P2 = ปรับปรุงต่อเนื่อง; เป็นการจัดลำดับงาน UX ไม่ใช่การอ้างว่าเป็น Production incident

## Quick backlog

| ID | Priority | งาน | สถานะ | ไฟล์หลัก |
|---|---|---|---|---|
| NCR-UX-001 | P0 | แยก My Tasks ออกจากรายการที่เพียงมองเห็นได้ | TODO | `app/Http/Controllers/NcrTaskController.php`, `resources/views/ncr/tasks.blade.php` |
| NCR-UX-002 | P0 | เพิ่มรายการผลิตภัณฑ์ได้จริงในหน้า Create/Edit | ยกเลิก (2026-12-02): กฎธุรกิจ 1 NCR = 1 สินค้า = 1 ลูกค้า; หลายสินค้าให้เปิด NCR แยก | `resources/views/ncr/form.blade.php` |
| NCR-UX-003 | P0 | ปรับคำสั่ง QA “ปิด NCR” ให้ตรงกับผลของแต่ละขั้น | TODO | `resources/views/ncr/qa-followup.blade.php` |
| NCR-UX-004 | P1 | แสดง Workflow Tracker ตามสถานะจริง/ทางแยก | DONE (2026-12-02): stepper 8 ขั้นตามเส้นทางหลัก; สถานะส่งกลับ/สถานะย่อยแสดงเป็นป้ายบนขั้นปัจจุบัน | `resources/views/ncr/show.blade.php`, `app/Support/NcrWorkspacePresenter.php` |
| NCR-UX-005 | P1 | ปุ่ม Current Action ต้องพาไปยังสิ่งที่ทำได้จริง | DONE (2026-12-02): ข้อความงานและลิงก์มาจาก resolver ชุดเดียวใน `NcrWorkspacePresenter`; มีเทสทุกสถานะ | `app/Support/NcrWorkspacePresenter.php` |
| NCR-UX-006 | P1 | ทำข้อความ “พร้อมส่งตรวจ” ให้ตรงเงื่อนไขการส่งจริง | TODO | `resources/views/ncr/corrective-actions.blade.php`, `app/Services/NcrWorkflowService.php` (อ่านเพื่อเทียบเท่านั้น) |
| NCR-UX-007 | P1 | Error summary + inline error + focus ไปช่องที่ผิด | TODO | `resources/views/ncr/form.blade.php`, `resources/views/components/auth-validation-errors.blade.php`, `resources/js/app.js` |
| NCR-UX-008 | P1 | เพิ่ม label/id/for และความชัดเจนของช่องกรอก | TODO | `resources/views/ncr/form.blade.php`, `resources/views/ncr/corrective-action-form.blade.php`, `resources/views/ncr/qa-followup.blade.php` |
| NCR-UX-009 | P2 | เพิ่มตัวกรองวันที่สิ้นสุดและล้างตัวกรองใน NCR Register | TODO | `resources/views/ncr/index.blade.php` |
| NCR-UX-010 | P2 | ทำ KPI “รออนุมัติ” และข้อความขอบเขตตัวเลขให้ชัด | TODO | `resources/views/ncr/dashboard.blade.php`, `app/Http/Controllers/NcrDashboardController.php` (อ่านเพื่อเทียบเท่านั้น) |
| NCR-UX-011 | P1 | Mobile tracker ใช้สรุปก่อนหน้า/ปัจจุบัน/ถัดไปโดยไม่บังคับเลื่อน 13 ขั้น | TODO (ลดเหลือ 8 ขั้นแล้ว แต่มือถือยังต้องเลื่อนแนวนอน) | `resources/views/ncr/show.blade.php`, `resources/css/app.css` |
| NCR-UX-012 | P2 | ปรับ UX ค่าเริ่มต้นหน่วยงาน/ผู้รับผิดชอบในการสร้าง Action | TODO | `resources/views/ncr/corrective-action-form.blade.php` |

## งานและ Acceptance Criteria

### NCR-UX-001 — My Tasks ต้องเป็นงานที่ต้องทำจริง [P0 / TODO]
- **หลักฐาน:** `NcrTaskController::index()` ใช้ `visibility->scope()` + `whereNotIn(['DRAFT','CLOSED','CANCELLED'])` + `latest('updated_at')`; View เขียน “งานที่ต้องดำเนินการ” และมีปุ่ม “ดำเนินการ” สำหรับทุกแถว ทำให้รายการที่เห็นได้ถูกสื่อว่าเป็นงานของผู้ใช้แม้เป็นของคนอื่น
- **ดำเนินการ:** กำหนด predicate ของ actionable task ตาม status, role/permission, owner/department และ stage; แสดงรายการที่เป็นงานของตนจริง; แยก “รายการที่เกี่ยวข้อง/ติดตาม” ไป NCR Register; เรียง overdue ก่อนและเพิ่ม due date cue; ต้อง review logic change แยกจากการตกแต่งหน้า
- **ผ่านเมื่อ:** Mock users ต่าง role เห็นเฉพาะงานที่ทำได้ใน My Tasks; ผู้ใช้ที่มีแต่ `ncr.view` ไม่มีงานปลอม; รายการที่มองเห็นได้แต่ทำไม่ได้ยังเข้าถึงผ่าน Register ตาม visibility เดิม; status/permission ไม่เปลี่ยนโดยไม่ได้รับอนุมัติ

### NCR-UX-002 — ปุ่มเพิ่มผลิตภัณฑ์หลายรายการ [P0 / TODO]
- **หลักฐาน:** `form.blade.php` มี Alpine `items`, `x-for` และ `items.splice(index, 1)` สำหรับลบ แต่ไม่พบ `items.push(...)` หรือปุ่มเพิ่มรายการในฟอร์ม; Backend รองรับ `items[]` หลายรายการ
- **ดำเนินการ:** เพิ่มปุ่ม “เพิ่มรายการผลิตภัณฑ์” และ template ที่มีค่าเริ่มต้นเหมาะสม; แสดงหมายเลขรายการจาก index; จัดการ focus หลังเพิ่ม/ลบและใช้ key ที่เสถียรถ้า reorder ได้; เก็บชื่อ `items[index][...]` และ validation เดิม
- **ผ่านเมื่อ:** สร้าง/แก้ไข NCR มี 1, 2 และหลายรายการได้; เพิ่ม-ลบแล้วชื่อฟิลด์ไม่ชน/ไม่หาย; กรณี validation ผิดยังคงค่าทุกรายการ; ไม่ลบรายการสุดท้ายโดยไม่ตั้งใจ; มือถือและ keyboard ใช้ได้

### NCR-UX-003 — ปุ่ม QA ส่งปิด ≠ ปิดจริง [P0 / TODO]
- **หลักฐาน:** `qa-followup.blade.php` ปุ่ม “ปิด NCR” ของฟอร์ม `ncr.qa-followup.ready` เรียก `readyForClosure()` ซึ่งเปลี่ยนเป็น `PENDING_QA_CLOSURE`; `ncr.close` เป็น endpoint ปิดเป็น `CLOSED` จริง
- **ดำเนินการ:** ปรับเฉพาะข้อความ CTA และ confirmation ของขั้น ready เป็น “ส่งเข้าสู่ขั้นตอนปิด NCR”; แยกข้อความ “บันทึกการติดตามผล” / “ส่งเข้าสู่ขั้นตอนปิด” / “ปิด NCR” ให้ตรงแต่ละ endpoint; ตรวจว่าผู้ใช้ไม่สับสนเรื่องต้องบันทึก follow-up ก่อน
- **ผ่านเมื่อ:** CTA และข้อความยืนยันบอกผลของ action จริง; จาก `QA_VERIFIED` หลัง ready สถานะยังเป็น `PENDING_QA_CLOSURE`; ปุ่มปิดจริงปรากฏในสถานะ/สิทธิ์ที่ถูกต้อง; ไม่เปลี่ยน Route/Service/Flow

### NCR-UX-004 — Tracker ควรสื่อสถานะจริง [P1 / TODO]
- **หลักฐาน:** `show.blade.php` สร้าง `flowSteps` เป็นเส้นตรงรวมสถานะส่งกลับ และแมป `PENDING_DESTRUCTION_APPROVAL` → `ACTION_IN_PROGRESS` สำหรับ tracker ทำให้ผู้ใช้สับสนได้ว่าผ่านอนุมัติทำลายแล้ว
- **ดำเนินการ:** แยก main path กับ branch ส่งกลับ/รีเวิร์ก; แสดงสถานะจริง `PENDING_DESTRUCTION_APPROVAL` โดยไม่อำพราง; เน้น current step, completed step, pending approval และ return path ให้แตกต่างทั้งสี/ข้อความ/สัญลักษณ์ (ไม่ใช้สีอย่างเดียว)
- **ผ่านเมื่อ:** SCRAP ที่รออนุมัติไม่แสดงว่ากำลังดำเนิน Action; เมื่อถูกส่งกลับแสดง branch และ current step ตรง DB; Closed ไม่แสดง action ที่ทำต่อได้; ไม่เปลี่ยน transition ใด ๆ

### NCR-UX-005 — Current Action ต้อง actionable [P1 / TODO]
- **หลักฐาน:** `show.blade.php` `DRAFT` และ `RETURNED_FOR_CORRECTION` ชี้ CTA ไป `#ncr-details` ซึ่งเป็นรายละเอียดแบบอ่าน ไม่ใช่ฟอร์มแก้ไข; การเลือกข้อความ `PENDING_QA_CLOSURE` ผ่านเงื่อนไข `ncr.qa.followup` ก่อน `ncr.close` อาจทำให้ QA ที่มีสองสิทธิ์เห็นข้อความไม่สอดคล้องหน้าที่ปิดงาน
- **ดำเนินการ:** เลือก CTA ตาม status + permission + ownership + element ที่มีอยู่จริง; Draft ใช้ลิงก์หน้า edit เฉพาะเจ้าของที่แก้ไขได้; QA closure ให้ชี้ action จริง; หากเป็นผู้ติดตามให้แสดงข้อความรอ ไม่แสดง CTA ที่ไม่มีสิทธิ์
- **ผ่านเมื่อ:** ทุก CTA นำไปยังฟอร์มหรือ Route ที่แสดงจริงและผู้ใช้มีสิทธิ์; ไม่มี anchor ที่หายไป/เลื่อนไปอ่านแทน edit; ทดสอบ role ผู้รายงาน, QA, approver, ผู้รับผิดชอบ และ viewer

### NCR-UX-006 — ความพร้อมส่งตรวจให้ตรง Backend [P1 / TODO]
- **หลักฐาน:** `corrective-actions.blade.php` ตั้ง `$actionReady` จาก COMPLETED + 100% + completion note + attachment แต่ `submitActionsForVerification()` ทำ auto-complete ให้ required actions ตอนส่ง และเงื่อนไขตรวจไม่ได้เท่ากับ label นี้โดยตรง
- **ดำเนินการ:** สรุป readiness criteria จาก Service/Request จริงก่อน; แยก “ข้อมูลที่ UI ยังไม่ครบ” ออกจาก “Backend ปฏิเสธการส่ง”; แสดง missing requirements และปิด/เปิด CTA ตามเกณฑ์เดียวกันโดยไม่เปลี่ยน validation ทางธุรกิจอัตโนมัติ
- **ผ่านเมื่อ:** ไม่มี label “พร้อมส่งตรวจ” ที่สื่อเกินกฎจริง หรือ “ไม่พร้อม” ทั้งที่ส่งได้โดยไม่อธิบาย; UI ระบุสิ่งที่ขาดได้; tests ครอบคลุมไม่มีไฟล์/มีไฟล์/Action หลายรายการ/รอบ rework

### NCR-UX-007 — Error discovery และ Recovery [P1 / TODO]
- **หลักฐาน:** Create form แสดง `x-auth-validation-errors` ที่ด้านบน; component แสดงรายการข้อความทั่วไป แต่ไม่ได้ผูกแต่ละ error กับ field; `app.js` เลื่อนไป `[data-validation-error]` ได้เฉพาะจุดที่ติด marker
- **ดำเนินการ:** สร้าง summary ภาษาไทยที่มีลิงก์ไป field, inline error/`aria-invalid`/`aria-describedby`, focus/scroll สู่ field แรก; เปิดรายละเอียดที่พับอยู่เมื่อ field ผิด; retain input values
- **ผ่านเมื่อ:** ทำให้ validation ล้มเหลวทุก section แล้วพบช่องที่ผิดด้วย keyboard/screen reader; error ไม่ถูกซ่อนภายใน details; ไม่เปลี่ยน backend rules หรือกรอกค่าแทนผู้ใช้

### NCR-UX-008 — ฟอร์ม accessibility [P1 / TODO]
- **หลักฐาน:** หลายฟิลด์ใน `form.blade.php`, `corrective-action-form.blade.php`, `qa-followup.blade.php` ใช้ `<label>` แยกจาก input แต่ไม่มี `for`/`id` คู่กัน (บางฟิลด์ใช้ `<x-label>` ที่ไม่ประกบ input); มีหลายแถวที่ field dynamic
- **ดำเนินการ:** ตั้ง id ไม่ซ้ำรวมใน `x-for`, จับคู่ label-for, help-text, required, error id; คง semantics ของ radio/checkbox และ contrast/focus
- **ผ่านเมื่อ:** คลิก label focus ช่องที่ถูกต้อง; IDs ไม่ซ้ำเมื่อเพิ่ม item 2+; tab order และ input type ถูกต้อง; ทดสอบ desktop/mobile และ keyboard

### NCR-UX-009 — Register date filter [P2 / TODO]
- **หลักฐาน:** `NcrReportController::index` รองรับ `date_from` และ `date_to` แต่ `index.blade.php` แสดงเพียงช่องวันที่เริ่มต้น
- **ดำเนินการ:** เพิ่ม date_to พร้อม label, ปุ่มล้างตัวกรอง, สรุป filter ที่ active และคง query ใน pagination
- **ผ่านเมื่อ:** ตั้งช่วงวันสองข้าง/ล้างได้; ค่าเดิมแสดงในฟอร์มเมื่อค้นหา; invalid range แสดงข้อความที่เข้าใจง่าย; ไม่แก้ Controller contract

### NCR-UX-010 — Dashboard KPI scope [P2 / TODO]
- **หลักฐาน:** Dashboard View คำนวณ `waitingApproval = PENDING_MANAGER_APPROVAL + PENDING_DESTRUCTION_APPROVAL` แต่ Action approval ยังใช้ `DISPOSITION_APPROVED` ระหว่างรอบ `PENDING_APPROVAL` ของ Corrective Action; ข้อความ “รอการอนุมัติ” อาจถูกเข้าใจว่ารวมทุกประเภท
- **ดำเนินการ:** เปลี่ยน label เป็นขอบเขตจริง เช่น “รออนุมัติ Disposition / ทำลาย” หรือออกแบบ KPI เฉพาะ Action Approval หลังตรวจ query/สถานะ; ห้ามรวมตัวเลขจาก status อย่างเดาสุ่ม
- **ผ่านเมื่อ:** ความหมาย KPI ตรง query และมีคำอธิบาย; role ต่างกันเข้าใจว่าตัวเลขนับเฉพาะ NCR ที่มองเห็นได้; ไม่เพิ่ม DB query หนักโดยไม่ทดสอบ

### NCR-UX-011 — Mobile tracker [P1 / TODO]
- **หลักฐาน:** `show.blade.php` ใช้ 13 ขั้น `min-w-[1326px]` และ CSS `.ncr-stepper__viewport` overflow-x; มือถือจึงต้องเลื่อนแนวนอนเพื่อดูเส้นทางเต็ม
- **ดำเนินการ:** Mobile แสดง 3 ช่อง “ก่อนหน้า / ปัจจุบัน / ถัดไป” และปุ่มเปิดเส้นทางทั้งหมด; desktop คง full tracker ที่แก้ตาม UX-004; ผู้ใช้ต้องเข้าถึง branch/status ได้เหมือนกัน
- **ผ่านเมื่อ:** หน้าจอกว้าง ~375px อ่านสถานะปัจจุบันและขั้นถัดไปได้ทันทีโดยไม่เลื่อนแนวนอนทั้งหน้า; เปิดดู flow เต็มได้; ไม่สูญเสียข้อมูลสำคัญหรือเกิด layout overflow

### NCR-UX-012 — Smart default ของ Action form [P2 / TODO]
- **หลักฐาน:** `corrective-action-form.blade.php` select หน่วยงานไม่มี placeholder ว่าง; ค่าไม่ตรง option ใด ๆ อาจแสดงค่าแรกเป็น default โดยไม่ตั้งใจ; รายชื่อผู้รับผิดชอบมีทุก user ที่ active
- **ดำเนินการ:** สะท้อนหน่วยงานจาก Disposition ที่ได้รับอนุมัติโดยไม่เปลี่ยน business rule และแสดงชัดว่าเลือกอะไร; รายชื่อที่เกี่ยวข้องก่อน/ค้นหาได้ถ้าจำนวนมาก; วันที่รับทราบ default ต้องไม่ปลอมแปลงการรับทราบจริง
- **ผ่านเมื่อ:** ค่าที่ถูกบันทึกตรงตัวเลือกที่ผู้ใช้เห็น; ไม่ส่งหน่วยงานแรกโดยไม่ได้ตั้งใจ; options ไม่ทำให้หลุดขอบเขต role/department; ฟอร์ม create/edit และ error recovery ไม่เปลี่ยนค่าเก่า

## สิ่งที่ต้องรักษา

- Current Action Summary, permission-based forms, 5 sections ของ Create/Edit, NCR item array, Status History, Audit Log, mobile cards, version_no/409 handling, confirm dialog, upload contract และ QA/SCRAP branching
- `resources/views/ncr/*`, `resources/css/app.css`, `resources/js/app.js`: ทำ UI แบบ targeted diff ไม่ rewrite ทั้งหน้า
- อ้างอิง test เดิม `tests/Feature/NcrPresentationContractTest.php`, `tests/Feature/NcrAuthorizationTest.php`, `tests/Feature/NcrFlowBoundaryTest.php`, `docs/NCR-Test-Cases.md`; เอกสาร manual test บางรายการอาจเก่ากว่าโค้ด (โดยเฉพาะ SCRAP) จึงต้องยืนยันกับ implementation ก่อนใช้เป็น acceptance

## Review gate / Evidence

- ทุก task: ระบุไฟล์ที่แก้, diff สรุป, screenshot desktop 1440px + mobile 375px, ทดสอบ keyboard + role-specific journey, php artisan test ที่เกี่ยวข้อง; ทำ full regression เมื่อสะสมการแก้หรือแตะ logic
- ทดสอบ Create 1/2+ items, failed validation, Draft → Edit → Submit, QA effective → ready → close, SCRAP pending/approved/rejected, Corrective Action verification/rework; ตรวจว่า DB status + Audit History เท่าเดิมสำหรับ UI-only changes
- Browser test ยังไม่ทำใน audit นี้: อย่ารายงานว่า responsive, accessibility, visual contrast หรือผู้ใช้จริงผ่านแล้วจนกว่าจะมี evidence
- Definition of Done: acceptance ผ่าน + regression ผ่าน + ไม่มีการเปลี่ยน business flow โดยไม่ได้อนุมัติ + อัปเดตแถว status ในเอกสารนี้

## แผนจัดคิว

- Batch A: `NCR-UX-003`, `NCR-UX-002` (แก้ข้อความให้ตรง, ปุ่มเพิ่ม item)
- Batch B: `NCR-UX-001` (ต้องออกแบบ actionable predicate/ทวน role ก่อนแตะ query)
- Batch C: `NCR-UX-004`, `NCR-UX-011`, `NCR-UX-005` (tracker + navigation)
- Batch D: `NCR-UX-006`, `NCR-UX-007`, `NCR-UX-008` (readiness/validation/accessibility)
- Batch E: `NCR-UX-009`, `NCR-UX-010`, `NCR-UX-012` (filter/KPI/default)

> ณ วันที่สร้างเอกสาร: ไม่มีการลงมือแก้ไข UI, Controller หรือ Database; backlog เป็นสิ่งที่ต้องทำต่อ ไม่ใช่ผลการแก้ไขเสร็จสิ้น

<!-- END SOURCE: docs/NCR-UXUI-AUDIT-BACKLOG-2026-09-18.md -->

---

<a id="source-04"></a>

## Source 04: docs/NCR-Test-Cases.md

<!-- BEGIN SOURCE: docs/NCR-Test-Cases.md -->
# NCR Manual Test Cases

## ขอบเขต

Flow ระบบปัจจุบัน:

ผู้รายงาน → QA Initial Review / Disposition → ผู้มีอำนาจอนุมัติ → หน่วยงานรับผิดชอบ → QA Verification → QA Follow-up → QA ปิด NCR

## บัญชีทดสอบ

| หน้าที่ | Mock User | หน่วยงาน | สิทธิ์หลัก |
|---|---|---|---|
| ผู้รายงาน | production.reporter01 | Production | สร้างและส่ง NCR |
| QA | qa.supervisor01 | Quality Control / QA | Initial Review, Disposition, Verification, QA Follow-up, ปิด NCR |
| หน่วยงานรับผิดชอบ | engineering.staff01 | Engineering | จัดทำและส่ง Corrective Action |
| หน่วยงานรับผิดชอบ | warehouse.staff01 | Warehouse | จัดทำและส่ง Corrective Action |
| หน่วยงานรับผิดชอบ | purchasing.coordinator01 | Purchasing | จัดทำและส่ง Corrective Action |
| ผู้มีอำนาจอนุมัติ | deputy.managing.director01 | Management | อนุมัติหรือไม่อนุมัติ Disposition และติดตาม NCR |
| กรรมการผู้จัดการ | plant.manager01 | Management | อนุมัติหรือไม่อนุมัติ Disposition และติดตาม NCR |

ห้ามบันทึกหรือแสดงรหัสผ่านใน Test Evidence

## เกณฑ์ร่วม

- บันทึก NCR No., เวลา, ผู้ทำรายการ และภาพหน้าจอในผลการทดสอบ
- ทุก action ต้องตรวจสอบ Status History, ผู้ดำเนินการ และ Action Code
- แต่ละกรณีควรใช้ NCR ใหม่ หรือระบุ NCR No. ที่ใช้ซ้ำให้ชัดเจน
- ผู้ใช้เห็นได้เฉพาะ NCR ที่อยู่ใน visibility scope ของตน

## Test Cases

| ID | สถานะเริ่มต้น | ผู้ทดสอบ | ขั้นตอน | ผลที่คาดหวัง |
|---|---|---|---|---|
| NCR-001 | - | production.reporter01 | Login และเปิดเมนู NCR | Login สำเร็จและเข้าหน้า NCR ได้ |
| NCR-002 | - | ผู้ใช้ไม่มี ncr.view | เปิด URL NCR โดยตรง | ถูกปฏิเสธตามสิทธิ์ ไม่เห็นข้อมูล NCR |
| NCR-003 | DRAFT | production.reporter01 | สร้าง NCR และอย่างน้อย 1 item | ได้ NCR No. ใหม่, สถานะ DRAFT, ประวัติ CREATE_DRAFT |
| NCR-004 | DRAFT | production.reporter01 | บันทึก Draft โดยไม่กรอก field บังคับ | แสดง validation และไม่เปลี่ยนสถานะ |
| NCR-005 | DRAFT | production.reporter01 | ส่ง NCR ตรวจสอบ | สถานะ SUBMITTED, ประวัติ SUBMIT |
| NCR-006 | SUBMITTED | qa.supervisor01 | Initial Review เลือกข้อมูลไม่ครบพร้อมเหตุผล | สถานะ RETURNED_FOR_CORRECTION, ส่งกลับผู้รายงาน |
| NCR-007 | RETURNED_FOR_CORRECTION | production.reporter01 | แก้ไขและส่งตรวจใหม่ | กลับสู่ SUBMITTED, version เพิ่มขึ้น |
| NCR-008 | SUBMITTED | qa.supervisor01 | Initial Review COMPLETE พร้อม Disposition / หน่วยงาน / กำหนดเสร็จ | สร้าง Disposition สถานะ DRAFT |
| NCR-009 | SUBMITTED พร้อม Disposition DRAFT | qa.supervisor01 | ส่ง Disposition เพื่ออนุมัติ | สถานะ PENDING_MANAGER_APPROVAL, ประวัติ SUBMIT_DISPOSITION |
| NCR-010 | PENDING_MANAGER_APPROVAL | deputy.managing.director01 | อนุมัติ Disposition ปกติ | DISPOSITION_APPROVED, owner เป็นหน่วยงานรับผิดชอบ, ผู้อนุมัติเปิด NCR ได้ |
| NCR-011 | PENDING_MANAGER_APPROVAL | deputy.managing.director01 | ไม่อนุมัติพร้อมเหตุผล | RETURNED_FOR_DISPOSITION_REVISION, QA แก้ Disposition ได้, ผู้อนุมัติเปิด NCR ได้ |
| NCR-012 | RETURNED_FOR_DISPOSITION_REVISION | qa.supervisor01 | สร้าง Disposition Revision และส่งใหม่ | PENDING_MANAGER_APPROVAL, revision เพิ่มขึ้น |
| NCR-013 | PENDING_MANAGER_APPROVAL, Disposition = SCRAP | deputy.managing.director01 | อนุมัติ Disposition | PENDING_DESTRUCTION_APPROVAL และเปิดขั้นอนุมัติการทำลาย |
| NCR-014 | PENDING_DESTRUCTION_APPROVAL | deputy.managing.director01 | อนุมัติหรือไม่อนุมัติการทำลาย | ACTION_IN_PROGRESS และส่งต่อหน่วยงานรับผิดชอบ |
| NCR-015 | DISPOSITION_APPROVED | engineering.staff01 | สร้าง Corrective Action | สร้าง Action สำเร็จ, สถานะ ACTION_IN_PROGRESS |
| NCR-016 | ACTION_IN_PROGRESS | engineering.staff01 | ส่งตรวจโดยไม่มี Action ที่ครบเงื่อนไข | ระบบไม่อนุญาตและแสดง validation |
| NCR-017 | ACTION_IN_PROGRESS | engineering.staff01 | ทำ Action เสร็จและส่งตรวจ | PENDING_ACTION_VERIFICATION, ประวัติ SUBMIT_ACTION_VERIFICATION |
| NCR-018 | PENDING_ACTION_VERIFICATION | qa.supervisor01 | Verify PASSED พร้อมรายละเอียด | QA_VERIFIED, Action เป็น VERIFIED, QA เปิด NCR ได้ |
| NCR-019 | PENDING_ACTION_VERIFICATION | qa.supervisor01 | Verify FAILED พร้อมเหตุผล | RETURNED_FOR_REWORK, owner เป็นหน่วยงานรับผิดชอบ, QA เปิด NCR ได้และไม่พบ 404 |
| NCR-020 | RETURNED_FOR_REWORK | engineering.staff01 | เริ่ม Rework | ACTION_IN_PROGRESS และ Action กลับสู่ IN_PROGRESS |
| NCR-021 | QA_VERIFIED | qa.supervisor01 | QA Follow-up ผล EFFECTIVE | บันทึก Follow-up สำเร็จ, สถานะยัง QA_VERIFIED |
| NCR-022 | QA_VERIFIED | qa.supervisor01 | QA Follow-up ผล NOT_EFFECTIVE พร้อมเหตุผล | RETURNED_FOR_REWORK, QA เปิด NCR ได้, หน่วยงานรับผิดชอบทำ Rework ได้ |
| NCR-023 | QA_VERIFIED พร้อม Follow-up EFFECTIVE และ Action VERIFIED | qa.supervisor01 | ส่ง NCR เข้าคิวรอปิด | PENDING_QA_CLOSURE |
| NCR-024 | PENDING_QA_CLOSURE | qa.supervisor01 | ปิด NCR พร้อม checklist confirmation | CLOSED, สร้าง closure, QA เปิด NCR หลังปิดได้และไม่พบ 404 |
| NCR-025 | CLOSED | qa.supervisor01 | เปิด NCR และตรวจประวัติ | เห็น Closure, ผู้ปิด, เวลา, สถานะ CLOSED และไม่มีปุ่ม action ที่เดิน flow ต่อ |
| NCR-026 | ทุกสถานะสำคัญ | ผู้ดำเนินการตามขั้น | ตรวจ Status History | from/to status, Action Code, ผู้ดำเนินการ และเวลาถูกต้อง |
| NCR-027 | NCR ของหน่วยงานอื่น | ผู้ใช้ที่ไม่เกี่ยวข้อง | เปิด URL NCR โดยตรง | 404 หรือถูกปฏิเสธตาม visibility scope, ไม่เห็นข้อมูลหรือไฟล์แนบ |
| NCR-028 | NCR ที่มี attachment | ผู้มีสิทธิ์เห็น NCR | ดาวน์โหลด attachment | ดาวน์โหลดได้เฉพาะไฟล์ของ NCR ที่มองเห็น |
| NCR-029 | NCR ที่มี version เก่า | ผู้ดำเนินการตามขั้น | ส่ง action ด้วย version_no เก่า | Conflict และไม่สร้างข้อมูลหรือประวัติซ้ำ |
| NCR-030 | Action หรือ Follow-up ที่ส่งกลับ | qa.supervisor01 | ตรวจข้อความในประวัติ | ระบุแหล่งส่งกลับชัดเจน เช่น VERIFY_ACTION_FAILED หรือ QA_FOLLOWUP_FAILED |

## Test Evidence Template

| Test ID | NCR No. | Tester | วันที่/เวลา | Actual Result | Pass/Fail | Evidence |
|---|---|---|---|---|---|---|
| NCR-XXX | NCR-YYYY-NNNNN | user@example | YYYY-MM-DD HH:mm | ระบุผลจริง | Pass / Fail | URL หรือภาพหน้าจอ |

## Acceptance Criteria

- ไม่มี 404 หลัง action ของผู้ที่ควรติดตาม NCR ได้ ได้แก่ ผู้อนุมัติ, QA Verify, QA Follow-up และ QA ผู้ปิด NCR
- Stage 04 และ Stage 05 ที่ไม่ผ่าน ส่งกลับ RETURNED_FOR_REWORK พร้อม Action Code ที่แยกที่มาได้
- หน่วยงานรับผิดชอบเท่านั้นที่เริ่ม Rework และจัดการ Corrective Action ได้
- QA ทำ Verification, Follow-up และปิด NCR ได้ตามสิทธิ์
- Status History และ Audit Trail ตรวจสอบย้อนกลับได้ครบ
<!-- END SOURCE: docs/NCR-Test-Cases.md -->

---

<a id="source-05"></a>

## Source 05: docs/FINAL_REPORT.md

<!-- BEGIN SOURCE: docs/FINAL_REPORT.md -->
# NCR Workflow — Final Acceptance Report

Date: 2026-09-16

## Implemented scope

- Corrective-action cycle 1, immutable plan snapshots, cycle-scoped approvals and current-cycle action queries.
- Rework creates a new draft cycle, clones plan data with lineage, and requires a new approval cycle.
- Approved action plans are immutable; only allowed execution progress can change after approval.
- SCRAP destruction decisions are linked to the exact current cycle and approved snapshot. Execution starts only after current-cycle destruction approval.
- A rejected destruction decision returns the current cycle to `REJECTED`, preserving evidence and allowing plan revision, new snapshot submission, and new approval.
- Destruction-decision transaction rollback is verified through the existing HTTP endpoint for both approval and rejection paths.
- `INITIAL_REVIEW` is persisted. The new `POST /ncr/{ncr}/start-review` (`ncr.start-review`) transition moves `SUBMITTED` to `INITIAL_REVIEW`; review completion and disposition submission remain separate operations.

## HTTP acceptance evidence

The feature suites exercise authenticated route middleware and real workflow endpoints for:

- Normal create, submit, start-review, initial-review, disposition, action approval, verification, QA follow-up, readiness, and close lifecycle.
- Rework after verification failure, QA follow-up failure, and direct QA return; current-cycle isolation and historical action preservation.
- SCRAP approval, rejection, current-cycle/snapshot linkage, re-approval recovery, stale requests, permission checks, and transaction rollback.
- Authorization, visibility, workflow boundaries, optional attachments, and the existing closure policy.

## Transaction rollback verification

`destructionDecision()` runs its approval write, current-cycle action/cycle updates, NCR transition, status history, and audit logging within one database transaction. A test-only hook throws immediately after the destruction-approval write.

The hook is guarded by `app()->environment('testing')`, is configured only in the test process, and cannot be controlled by HTTP input. Both APPROVED and REJECTED failure tests confirm that the NCR, cycle, snapshot, actions, approvals, histories, and audit rows remain unchanged.

## Files changed

Primary implementation files:

- `app/Services/NcrWorkflowService.php`
- `app/Http/Controllers/NcrReportController.php`
- `routes/web.php`

Primary regression suites:

- `tests/Feature/NcrPhaseThreeTest.php`
- `tests/Feature/NcrPhaseFourTest.php`
- `tests/Feature/NcrPhaseFiveTest.php`
- `tests/Feature/NcrDestructionRejectionTest.php`
- `tests/Feature/NcrDispositionApprovalRedirectTest.php`
- `tests/Feature/NcrDispositionRejectionRedirectTest.php`
- `tests/Feature/NcrFieldPreservationTest.php`

Cycle/snapshot/rework persistence additions are contained in the existing NCR migrations and models, including `2026_09_16_000010_create_ncr_corrective_action_cycles.php` and `2026_09_16_000011_add_rework_lineage_to_ncr_corrective_actions.php`.

## Test results

Commands run:

```powershell
php artisan test --filter="destruction_failure_after_approval_write"
php artisan test tests/Feature/NcrPhaseThreeTest.php
php artisan test tests/Feature/NcrPhaseFourTest.php
php artisan test tests/Feature/NcrDestructionRejectionTest.php
php artisan test
```

Results:

- Failure injection: 2 passed.
- Final full suite: 176 passed in 22.80s.

All tests use the PHPUnit SQLite in-memory configuration; no production database was used.

## Database and migration status

- No production migration, seed, schema change, or data change was run during this task.
- The local application `.env` points to `vertex_pl`; it was not used by the test suite.
- The additive cycle/snapshot migrations remain pending deployment through the approved operational migration process.

## Remaining blocker

Real MySQL concurrency verification is **ENVIRONMENT BLOCKED**. No authorized isolated `vertex_pl_concurrency_test` database, dedicated test credentials, or test-only connection configuration is available. No connection was made, no database/user was created, and no migration was run against MySQL.

## Deployment readiness

Application workflow acceptance is ready for review: all automated HTTP acceptance tests pass, authorization remains enforced, attachments remain optional, Department Manager remains disabled, and closure policy is unchanged.

Production deployment remains conditional on the normal approved migration process and, if required for final release acceptance, provisioning the isolated MySQL concurrency environment described above.

<!-- END SOURCE: docs/FINAL_REPORT.md -->

---

<a id="source-06"></a>

## Source 06: docs/NCR_CODE_FLOW_DIAGRAM.md

<!-- BEGIN SOURCE: docs/NCR_CODE_FLOW_DIAGRAM.md -->
# NCR Code Flow Diagram

## 1. ขอบเขตและวิธีตรวจสอบ

เอกสารนี้เป็นผลจากการ reverse engineering แบบ static inspection ของ source code ภายใต้ `D:\01_Project\VertexPL-Starter\VertexPL` โดยถือ source code เป็นแหล่งอ้างอิงเพียงแหล่งเดียว ไม่ใช้ไฟล์ Markdown, README, diagram หรือ specification ที่มีอยู่เดิมเป็นหลักฐาน

สิ่งที่ตรวจสอบ:

- routes, controller, Form Request, service และ helper ที่เกี่ยวข้องกับ NCR
- models, relationships, migrations, seeders และ permission/role configuration
- Blade views และ `resources/js/app.js` เฉพาะส่วน NCR
- event/listener, notification, audit log และ visibility scope
- route/middleware, role gate และการตรวจสอบ owner/department

วิธี trace คือเริ่มจาก route แล้วตามไปยัง controller, `NcrWorkflowService`, model/database write และ event/listener ที่ถูกเรียกจริง ไม่ได้รัน migration, ไม่แก้ไข database และไม่อ้าง runtime behavior ที่พิสูจน์ไม่ได้จาก source การตรวจสอบนี้ไม่พบ source file ที่จำเป็นต่อ NCR อ่านไม่ได้

หมายเหตุสำคัญ:

- `NcrReportController` ใช้ `permission:*` middleware; routes NCR ทั้งหมดอยู่ใต้ `auth` group
- `NcrWorkflowService` เป็นจุดบังคับ status transition หลัก
- `INITIAL_REVIEW` และ `CANCELLED` มีชื่ออยู่ใน seed/config/UI แต่ไม่พบ transition ที่เขียน status เหล่านี้
- `Managing Director` approval ถูกเชื่อมกับ destruction/SCRAP branch เท่านั้น

## 2. Source code inventory

ตรวจสอบ source ที่เกี่ยวข้อง 78 ไฟล์ (อ่านทั้งไฟล์หรืออ่านเฉพาะช่วงที่เกี่ยวข้อง) ดังนี้

| กลุ่ม | ไฟล์ที่ตรวจสอบ | หน้าที่ในการวิเคราะห์ |
|---|---|---|
| Routes/controllers/requests | `routes/web.php`; `app/Http/Controllers/NcrReportController.php`; `NcrDashboardController.php`; `NcrTaskController.php`; `NotificationController.php`; `NcrMasterDataController.php`; `app/Http/Requests/SaveNcrReportRequest.php`; `SaveCorrectiveActionRequest.php`; `VerifyNcrActionRequest.php`; `SaveNcrQaFollowupRequest.php` | entry points, validation และ permission middleware |
| Workflow/services/events/auth | `app/Services/NcrWorkflowService.php`; `NcrVisibilityService.php`; `NcrFileUploadService.php`; `NcrNumberService.php`; `AuditLogger.php`; `app/Events/NcrWorkflowActivity.php`; `app/Listeners/CreateNcrNotification.php`; `app/Providers/EventServiceProvider.php`; `AuthServiceProvider.php`; `app/Http/Kernel.php`; `config/ncr.php`; `config/audit.php`; `config/permission.php` | transition, ownership, event, notification, audit และ authorization |
| Models | `NcrReport.php`; `User.php`; `Department.php`; `NcrInitialReview.php`; `NcrDisposition.php`; `NcrApproval.php`; `NcrCorrectiveAction.php`; `NcrActionVerification.php`; `NcrQaFollowup.php`; `NcrClosure.php`; `NcrStatusHistory.php`; `NcrItem.php`; `NcrAttachment.php`; `NcrActionAttachment.php`; `NcrActionProgressHistory.php`; `NcrComment.php`; `NcrFormSignoff.php`; `NcrNotification.php`; `NotificationRule.php`; `NcrMasterData.php`; `DispositionType.php`; `ProblemType.php`; `SeverityLevel.php`; `RootCauseType.php`; `Unit.php`; `DocumentSequence.php`; `AuditLog.php` | relationships, casts, fields และ persistence behavior |
| Migrations | `database/migrations/2026_07_27_072009_create_permission_tables.php`; `2026_07_27_110000_create_audit_logs_table.php`; `2014_10_12_000000_create_users_table.php`; `2026_01_01_000001_add_vertex_fields_to_users_table.php`; `2026_08_19_000001_create_departments_and_add_department_id_to_users.php`; `2026_08_20_000001_create_ncr_phase_one_tables.php`; `2026_08_20_000002_create_ncr_core_tables.php`; `2026_08_20_000003_create_ncr_review_and_approval_tables.php`; `2026_08_25_000004_create_ncr_corrective_action_tables.php`; `2026_08_26_000005_create_ncr_action_verifications_table.php`; `2026_08_26_000006_create_ncr_qa_followups_and_closures_tables.php`; `2026_08_26_000007_create_notifications_table.php`; `2026_08_26_000008_preserve_fm_dqa_06_fields.php`; `2026_09_02_000009_add_initial_disposition_fields_to_ncr_reports.php` | table, column และ foreign-key evidence |
| Seeders | `database/seeders/DatabaseSeeder.php`; `NcrFoundationSeeder.php`; `NcrMockupSeeder.php`; `RolePermissionSeeder.php` | seeded statuses, roles, permissions และ mock users |
| Views/frontend | `resources/views/ncr/index.blade.php`; `dashboard.blade.php`; `tasks.blade.php`; `form.blade.php`; `show.blade.php`; `corrective-actions.blade.php`; `corrective-action-form.blade.php`; `action-verification.blade.php`; `qa-followup.blade.php`; `resources/js/app.js` | UI route/permission/status guards และ client-side behavior |

## 3. NCR End-to-End Flow Diagram

แผนภาพนี้แสดงเฉพาะ behavior ที่มี call path ใน source จริง เส้นประคือสถานะที่ถูกประกาศไว้แต่ไม่มี transition ที่พบจาก application code

```mermaid
flowchart TD
    START([ผู้ใช้ที่ผ่าน auth]) --> CREATE["POST /ncr<br/>ncr.create<br/>NcrWorkflowService::createDraft"]
    CREATE --> DRAFT["DRAFT<br/>reporter เป็น owner"]
    DRAFT -->|เจ้าของ NCR + ncr.update| EDIT["แก้ไข draft<br/>status เดิม, version_no + 1"]
    EDIT --> DRAFT
    DRAFT -->|เจ้าของ NCR + ncr.submit| SUBMITTED["SUBMITTED"]
    CORRECTION["RETURNED_FOR_CORRECTION"] -->|เจ้าของ NCR + ncr.submit| SUBMITTED
    SUBMITTED -->|ncr.review + reason| CORRECTION
    SUBMITTED -->|ncr.review / INCOMPLETE| CORRECTION
    SUBMITTED -->|ncr.review / COMPLETE| REVIEWED["Initial Review บันทึกแล้ว<br/>status ยัง SUBMITTED<br/>สร้าง NcrDisposition:DRAFT"]
    REVIEWED -->|ncr.disposition.manage| PENDING_MGR["PENDING_MANAGER_APPROVAL<br/>Disposition:PENDING"]
    REVISION["RETURNED_FOR_DISPOSITION_REVISION"] -->|แก้ revision + submitDisposition| PENDING_MGR
    PENDING_MGR -->|ncr.disposition.approve / OTHER| PENDING_MGR
    PENDING_MGR -->|APPROVED| DISP_OK["DISPOSITION_APPROVED"]
    PENDING_MGR -->|REJECTED + reason| REVISION

    DISP_OK -->|ncr.action.manage| ACTION_RECORD["สร้าง/แก้ Corrective Action<br/>NCR status เดิม<br/>Action OPEN หรือ REJECTED"]
    ACTION_RECORD -->|submitCorrectiveActionsForApproval| ACTION_PENDING["Action:PENDING_APPROVAL<br/>NCR status เดิม"]
    ACTION_PENDING -->|หัวหน้าแผนก / REJECTED| DISP_OK
    ACTION_PENDING -->|หัวหน้าแผนก / APPROVED และไม่ใช่ SCRAP| IN_PROGRESS["ACTION_IN_PROGRESS<br/>owner = responsible department"]
    ACTION_PENDING -->|หัวหน้าแผนก / APPROVED + SCRAP| DESTRUCTION["PENDING_DESTRUCTION_APPROVAL"]
    DESTRUCTION -->|ncr.destruction.approve / APPROVED| IN_PROGRESS
    DESTRUCTION -->|ncr.destruction.approve / REJECTED| DISP_OK

    IN_PROGRESS -->|ncr.action.manage<br/>submitActionsForVerification| ACTION_VERIFY["PENDING_ACTION_VERIFICATION"]
    ACTION_VERIFY -->|ncr.action.verify / PASSED| QA_VERIFIED["QA_VERIFIED<br/>COMPLETED actions -> VERIFIED"]
    ACTION_VERIFY -->|ncr.action.verify / FAILED + reason| REWORK["RETURNED_FOR_REWORK"]
    REWORK -->|ncr.action.manage / startRework| IN_PROGRESS

    QA_VERIFIED -->|ncr.qa.followup / NOT_EFFECTIVE| REWORK
    QA_VERIFIED -->|ncr.qa.followup / EFFECTIVE หรือ NEED_MORE_TIME| QA_VERIFIED
    QA_VERIFIED -->|ncr.qa.followup + latest EFFECTIVE + all actions VERIFIED| QA_CLOSE["PENDING_QA_CLOSURE"]
    QA_VERIFIED -->|ncr.qa.followup / QA_RETURN_FOR_REWORK| REWORK
    QA_CLOSE -->|Plant Manager + ncr.disposition.approve / REJECTED| IN_PROGRESS
    QA_CLOSE -->|Plant Manager + ncr.disposition.approve / APPROVED| QA_CLOSE
    QA_CLOSE -->|ncr.close + checklist + effective follow-up| CLOSED([CLOSED])

    INITIAL_REVIEW["INITIAL_REVIEW<br/>ประกาศใน config/seed/UI<br/>ไม่พบผู้เขียน status นี้"] -.->|ไม่พบ incoming transition| INITIAL_REVIEW
    CANCELLED["CANCELLED<br/>ประกาศใน config/seed/UI<br/>ไม่พบ route/service ที่เขียน"] -.->|ไม่พบ incoming transition| CANCELLED

    classDef gap fill:#fff7ed,stroke:#c2410c,stroke-dasharray: 5 5;
    class INITIAL_REVIEW,CANCELLED gap;
```

ข้อสังเกตจาก flow:

- `initialReview()` กรณี `COMPLETE` ไม่ได้เปลี่ยน NCR ไป `INITIAL_REVIEW`; เขียน history แบบ `SUBMITTED -> SUBMITTED` และสร้าง disposition ใหม่
- `NcrWorkflowService::transition()` เป็นผู้ update `current_status`, `current_owner_*`, `version_no`, status history และ audit log พร้อมกัน
- กรณี `SCRAP` จะหยุดที่ `PENDING_DESTRUCTION_APPROVAL` ก่อนให้ action ไป `IN_PROGRESS`; กรณี disposition อื่นไป `ACTION_IN_PROGRESS` หลัง corrective-action approval โดยไม่ผ่าน Managing Director
- `managerClosureDecision(APPROVED)` บันทึก approval แต่ยังคง `PENDING_QA_CLOSURE`; `close()` ไม่ตรวจว่าต้องมี approval นี้

## 4. NCR State Machine Diagram

สถานะด้านล่างเป็น `current_status` ที่พบใน source การมีชื่อสถานะในแผนภาพไม่ได้หมายความว่าสถานะนั้นสามารถเข้าถึงได้จาก application flow

```mermaid
stateDiagram-v2
    [*] --> DRAFT : createDraft / CREATE_DRAFT
    DRAFT --> SUBMITTED : submit / SUBMIT
    RETURNED_FOR_CORRECTION --> SUBMITTED : submit / SUBMIT
    SUBMITTED --> RETURNED_FOR_CORRECTION : returnForCorrection / RETURN_FOR_CORRECTION
    SUBMITTED --> RETURNED_FOR_CORRECTION : initialReview(INCOMPLETE) / INITIAL_REVIEW_INCOMPLETE
    SUBMITTED --> SUBMITTED : initialReview(COMPLETE) / INITIAL_REVIEW_COMPLETE
    SUBMITTED --> PENDING_MANAGER_APPROVAL : submitDisposition / SUBMIT_DISPOSITION
    RETURNED_FOR_DISPOSITION_REVISION --> PENDING_MANAGER_APPROVAL : submitDisposition / SUBMIT_DISPOSITION
    PENDING_MANAGER_APPROVAL --> PENDING_MANAGER_APPROVAL : managerDecision(OTHER) / RECORD_MANAGER_OTHER
    PENDING_MANAGER_APPROVAL --> DISPOSITION_APPROVED : managerDecision(APPROVED) / APPROVE_DISPOSITION
    PENDING_MANAGER_APPROVAL --> RETURNED_FOR_DISPOSITION_REVISION : managerDecision(REJECTED) / REJECT_DISPOSITION
    DISPOSITION_APPROVED --> DISPOSITION_APPROVED : submitCorrectiveActionsForApproval / SUBMIT_CORRECTIVE_ACTION_APPROVAL
    DISPOSITION_APPROVED --> DISPOSITION_APPROVED : correctiveActionDecision(REJECTED) / REJECT_CORRECTIVE_ACTION
    DISPOSITION_APPROVED --> ACTION_IN_PROGRESS : correctiveActionDecision(APPROVED, non-SCRAP) / APPROVE_CORRECTIVE_ACTION
    DISPOSITION_APPROVED --> PENDING_DESTRUCTION_APPROVAL : correctiveActionDecision(APPROVED, SCRAP) / SUBMIT_DESTRUCTION_APPROVAL
    PENDING_DESTRUCTION_APPROVAL --> ACTION_IN_PROGRESS : destructionDecision(APPROVED) / APPROVE_DESTRUCTION
    PENDING_DESTRUCTION_APPROVAL --> DISPOSITION_APPROVED : destructionDecision(REJECTED) / REJECT_DESTRUCTION
    ACTION_IN_PROGRESS --> PENDING_ACTION_VERIFICATION : submitActionsForVerification / SUBMIT_ACTION_VERIFICATION
    PENDING_ACTION_VERIFICATION --> QA_VERIFIED : verifyActions(PASSED) / VERIFY_ACTION_PASSED
    PENDING_ACTION_VERIFICATION --> RETURNED_FOR_REWORK : verifyActions(FAILED) / VERIFY_ACTION_FAILED
    RETURNED_FOR_REWORK --> ACTION_IN_PROGRESS : startRework / START_REWORK
    QA_VERIFIED --> QA_VERIFIED : saveQaFollowup(EFFECTIVE or NEED_MORE_TIME) / QA_FOLLOWUP_RECORDED
    QA_VERIFIED --> RETURNED_FOR_REWORK : saveQaFollowup(NOT_EFFECTIVE) / QA_FOLLOWUP_FAILED
    QA_VERIFIED --> RETURNED_FOR_REWORK : returnForReworkFromQa / QA_RETURN_FOR_REWORK
    QA_VERIFIED --> PENDING_QA_CLOSURE : readyForClosure / READY_FOR_CLOSURE
    PENDING_QA_CLOSURE --> PENDING_QA_CLOSURE : managerClosureDecision(APPROVED) / approval recorded
    PENDING_QA_CLOSURE --> ACTION_IN_PROGRESS : managerClosureDecision(REJECTED) / REJECT_CLOSURE
    PENDING_QA_CLOSURE --> CLOSED : close / CLOSE_NCR
    CLOSED --> [*]

    state "INITIAL_REVIEW (defined, no transition found)" as INITIAL_REVIEW
    state "CANCELLED (defined, no transition found)" as CANCELLED
```

`reviseDisposition()`, `createCorrectiveAction()`, `updateCorrectiveAction()`, `saveQaFollowup(EFFECTIVE/NEED_MORE_TIME)` และการอนุมัติ closure แบบ `APPROVED` เป็นการแก้ข้อมูล/บันทึกหรือ self-state behavior ตาม source ไม่ใช่ transition ไปสถานะใหม่

## 5. Approval Sequence Diagram

แผนภาพนี้ตาม approval path ที่มีจริง ตั้งแต่ส่ง disposition จนถึง branch corrective action และ SCRAP destruction หากเข้าเงื่อนไข

```mermaid
sequenceDiagram
    actor User as User
    participant Route as Route
    participant Controller as NcrReportController
    participant Service as NcrWorkflowService
    participant DB as Model/Database
    participant Event as NcrWorkflowActivity
    participant Listener as CreateNcrNotification
    participant Notification as notifications
    actor PM as Plant Manager
    actor DMD as หัวหน้าแผนกที่รับผิดชอบ
    actor MD as Managing Director

    User->>Route: POST /ncr/{ncr}/disposition/submit
    Route->>Controller: auth + permission:ncr.disposition.manage
    Controller->>Service: submitDisposition(report, actor, version)
    Service->>DB: Disposition DRAFT -> PENDING
    Service->>DB: NcrReport SUBMITTED/RETURNED_FOR_DISPOSITION_REVISION -> PENDING_MANAGER_APPROVAL
    Service->>Event: event(SUBMIT_DISPOSITION)
    Event->>Listener: handle(report, action)
    Listener->>Notification: create rows for current owner user/department

    PM->>Route: POST /ncr/{ncr}/manager-decision
    Route->>Controller: permission:ncr.disposition.approve
    Controller->>Service: managerDecision(APPROVED/REJECTED/OTHER)
    Service->>DB: create NcrApproval(PLANT_MANAGER_APPROVAL)
    alt APPROVED
        Service->>DB: Disposition -> APPROVED; due_date copied to report
        Service->>DB: NCR -> DISPOSITION_APPROVED
        Service->>Event: event(APPROVE_DISPOSITION)
        Event->>Listener: notify responsible department
    else REJECTED
        Service->>DB: Disposition -> REJECTED
        Service->>DB: NCR -> RETURNED_FOR_DISPOSITION_REVISION
        Service->>Event: event(REJECT_DISPOSITION)
        Event->>Listener: notify disposition proposer
    else OTHER
        Service->>DB: NCR remains PENDING_MANAGER_APPROVAL; version/history updated
    end

    User->>Route: POST /ncr/{ncr}/corrective-actions/submit-for-approval
    Route->>Controller: permission:ncr.action.manage
    Controller->>Service: submitCorrectiveActionsForApproval()
    Service->>DB: all actions OPEN/REJECTED -> PENDING_APPROVAL
    DMD->>Route: POST /ncr/{ncr}/corrective-actions/decision
    Route->>Controller: canApproveCorrectiveActionIn(responsible department)
    Controller->>Service: correctiveActionDecision(APPROVED/REJECTED)
    Service->>DB: create NcrApproval(CORRECTIVE_ACTION_APPROVAL)
    alt APPROVED and non-SCRAP
        Service->>DB: actions -> APPROVED; NCR -> ACTION_IN_PROGRESS
    else APPROVED and SCRAP
        Service->>DB: actions -> APPROVED; NCR -> PENDING_DESTRUCTION_APPROVAL
        Note over Service,Notification: ไม่มี event หลัง transition นี้ และ owner fields ถูกส่งเป็น null
        MD->>Route: POST /ncr/{ncr}/destruction-decision
        Route->>Controller: permission:ncr.destruction.approve
        Controller->>Service: destructionDecision(APPROVED/REJECTED)
        Service->>DB: create NcrApproval(DESTRUCTION_COMMITTEE_APPROVAL)
        alt APPROVED
            Service->>DB: approved actions -> IN_PROGRESS; NCR -> ACTION_IN_PROGRESS
        else REJECTED
            Service->>DB: approved actions -> REJECTED; NCR -> DISPOSITION_APPROVED
        end
    else REJECTED
        Service->>DB: actions -> REJECTED; NCR remains DISPOSITION_APPROVED
    end
```

ข้อจำกัดของ sequence นี้: `NcrWorkflowActivity` ไม่ได้ถูก dispatch ทุก approval/action route ดังนั้น sequence แสดง notification เฉพาะจุดที่ source เรียก `event(...)` จริง ไม่ได้อนุมานว่าทุก approval จะสร้าง notification

## 6. Role & Authorization Flow Diagram

```mermaid
flowchart TD
    USER["Authenticated User"] --> ROUTES["Route::middleware('auth')"]
    ROUTES --> PERM["Spatie permission middleware"]
    SUPER["Super Admin"] --> BEFORE["Gate::before => true"]
    BEFORE --> ALLOW["ผ่าน Gate ability ใด ๆ"]
    PERM --> ACTIONS["NcrReportController middleware map"]

    ACTIONS --> VIEW["ncr.view<br/>index/show/download"]
    VIEW --> VIS["NcrVisibilityService::scope/canView<br/>record visibility; show ใช้ 404 เมื่อไม่ visible"]
    ACTIONS --> CREATE["ncr.create<br/>create/store"]
    ACTIONS --> UPDATE["ncr.update<br/>edit/update"]
    UPDATE --> OWNER["NcrWorkflowService::assertOwner<br/>reporter หรือ Super Admin<br/>และ status DRAFT/RETURNED_FOR_CORRECTION"]
    ACTIONS --> SUBMIT["ncr.submit<br/>submit"]
    SUBMIT --> OWNER
    ACTIONS --> REVIEW["ncr.review<br/>returnForCorrection/initialReview"]
    ACTIONS --> DISP_MANAGE["ncr.disposition.manage<br/>revise/submit disposition"]
    ACTIONS --> DISP_APPROVE["ncr.disposition.approve<br/>managerDecision/closureDecision"]
    DISP_APPROVE --> CLOSURE_ROLE["closureDecision เพิ่ม service check:<br/>hasRole('Plant Manager')"]
    ACTIONS --> DESTROY["ncr.destruction.approve<br/>destructionDecision"]
    ACTIONS --> ACTION_MANAGE["ncr.action.manage<br/>create/update/submit/rework"]
    ACTION_MANAGE --> DEPT["assertActionDepartment:<br/>Super Admin หรือ actor.department_id<br/>= approved disposition department"]
    ACTIONS --> ACTION_APPROVE["หัวหน้าแผนกที่รับผิดชอบ<br/>correctiveActionDecision"]
    ACTIONS --> VERIFY["ncr.action.verify<br/>verifyActions"]
    ACTIONS --> QA["ncr.qa.followup<br/>follow-up/ready/return"]
    ACTIONS --> CLOSE["ncr.close<br/>close"]

    SEED["NcrFoundationSeeder / NcrMockupSeeder role map"] --> ROLE_PERMS["Role -> permission"]
    ROLE_PERMS --> REPORTER["NCR Reporter:<br/>view/create/update/submit"]
    ROLE_PERMS --> INITIAL["NCR Initial Reviewer:<br/>view/create/review/disposition.manage"]
    ROLE_PERMS --> PLANT["Plant Manager:<br/>view/disposition.approve/report"]
    ROLE_PERMS --> DEPUTY["Deputy Managing Director:<br/>view/report"]
    ROLE_PERMS --> MANAGING["Managing Director:<br/>view/destruction.approve/report"]
    ROLE_PERMS --> RESPONSIBLE["Responsible Department:<br/>view/create/action.manage"]
    ROLE_PERMS --> AV["Action Verifier:<br/>view/create/action.verify"]
    ROLE_PERMS --> QA_ROLE["QA:<br/>view/review/disposition.manage/action.verify/<br/>qa.followup/close/report"]

    MANAGING --> DESTROY
    PLANT --> DISP_APPROVE
    DEPUTY --> ACTION_APPROVE
    RESPONSIBLE --> ACTION_MANAGE
    AV --> VERIFY
    QA_ROLE --> QA
    QA_ROLE --> CLOSE

    NOTE["บทบาทจาก seeder เป็น role/permission mapping<br/>การตรวจ route ส่วนใหญ่ตรวจ permission ไม่ได้ตรวจ role name โดยตรง"] -.-> PERM
    MDGAP["Normal non-SCRAP path:<br/>ACTION_APPROVE -> ACTION_IN_PROGRESS<br/>ไม่ผ่าน MANAGING DIRECTOR"] -.-> ACTION_APPROVE
```

หลักฐาน authorization:

- `auth` และ permission middleware alias มาจาก `routes/web.php:L29-L74`, `app/Http/Controllers/NcrReportController.php:L27-L43` และ `app/Http/Kernel.php:L56-L65`
- `Super Admin` bypass gate อยู่ที่ `app/Providers/AuthServiceProvider.php:L24-L30`
- owner/department checks อยู่ที่ `app/Services/NcrWorkflowService.php:L510-L549` และ `L620-L627`
- role/permission mapping อยู่ที่ `database/seeders/NcrFoundationSeeder.php:L23-L38` และ mock users ที่ `database/seeders/NcrMockupSeeder.php:L57-L122`
- ไม่มี `app/Policies` หรือ `app/Gates` และ `AuthServiceProvider` ไม่มี policy mapping; Form Request ที่ใช้กับ NCR ระบุ `authorize(): true` ที่ `SaveNcrReportRequest.php:L8-L10`, `SaveCorrectiveActionRequest.php:L8-L10`, `VerifyNcrActionRequest.php:L7-L12`, `SaveNcrQaFollowupRequest.php:L7-L10` การป้องกันหลักจึงอยู่ที่ route/controller middleware และ service checks

## 7. NCR Data Relationship Diagram

ความสัมพันธ์ต่อไปนี้อ้างจาก foreign key migrations และ Eloquent relationships ไม่ใช่การยืนยันว่ามีข้อมูลจริงใน database ขณะตรวจสอบ

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        bigint department_id FK
        boolean is_active
    }
    DEPARTMENTS {
        bigint id PK
        string code UK
        string name_th
        boolean is_active
    }
    NCR_REPORTS {
        bigint id PK
        string ncr_no UK
        date report_date
        bigint reporter_id FK
        bigint reporter_department_id FK
        bigint related_department_id FK
        bigint problem_type_id FK
        bigint severity_level_id FK
        string current_status
        bigint current_owner_user_id FK
        bigint current_owner_department_id FK
        date due_date
        bigint closed_by FK
        int version_no
    }
    NCR_ITEMS {
        bigint id PK
        bigint ncr_report_id FK
        int line_no
        decimal defect_quantity
        decimal total_quantity
        bigint created_by FK
    }
    NCR_ATTACHMENTS {
        bigint id PK
        bigint ncr_report_id FK
        string attachment_stage
        string storage_path
        bigint uploaded_by FK
        boolean is_active
    }
    NCR_COMMENTS {
        bigint id PK
        bigint ncr_report_id FK
        string comment_type
        boolean is_internal
        bigint created_by FK
    }
    NCR_STATUS_HISTORY {
        bigint id PK
        bigint ncr_report_id FK
        string from_status
        string to_status
        string action_code
        bigint assigned_user_id FK
        bigint assigned_department_id FK
        bigint changed_by FK
    }
    NCR_INITIAL_REVIEWS {
        bigint id PK
        bigint ncr_report_id FK
        int review_round
        string review_result
        bigint reviewed_by FK
    }
    NCR_DISPOSITIONS {
        bigint id PK
        bigint ncr_report_id FK
        bigint disposition_type_id FK
        int revision_no
        bigint responsible_department_id FK
        string status
        bigint proposed_by FK
        bigint approved_by FK
        bigint rejected_by FK
    }
    NCR_APPROVALS {
        bigint id PK
        bigint ncr_report_id FK
        bigint disposition_id FK
        string approval_stage
        bigint approver_id FK
        string decision
    }
    NCR_CORRECTIVE_ACTIONS {
        bigint id PK
        bigint ncr_report_id FK
        int action_no
        bigint responsible_department_id FK
        bigint owner_user_id FK
        string action_status
        boolean is_required
        int progress_percent
        bigint created_by FK
        bigint updated_by FK
    }
    NCR_ACTION_ASSIGNEES {
        bigint corrective_action_id FK
        bigint user_id FK
        bigint assigned_by FK
    }
    NCR_ACTION_ATTACHMENTS {
        bigint id PK
        bigint corrective_action_id FK
        string storage_path
        bigint uploaded_by FK
        boolean is_active
    }
    NCR_ACTION_PROGRESS_HISTORY {
        bigint id PK
        bigint corrective_action_id FK
        string from_status
        string to_status
        bigint changed_by FK
    }
    NCR_ACTION_VERIFICATIONS {
        bigint id PK
        bigint ncr_report_id FK
        bigint corrective_action_id FK
        int verification_round
        string result
        bigint verified_by FK
    }
    NCR_QA_FOLLOWUPS {
        bigint id PK
        bigint ncr_report_id FK
        int followup_round
        string effectiveness_result
        boolean recurrence_found
        bigint followed_up_by FK
    }
    NCR_CLOSURES {
        bigint id PK
        bigint ncr_report_id FK
        string closure_result
        bigint closed_by FK
        timestamp reopened_at
        bigint reopened_by FK
    }
    NCR_FORM_SIGNOFFS {
        bigint id PK
        bigint ncr_report_id FK
        int form_part
        string signoff_stage
        bigint signer_user_id FK
        bigint recorded_by FK
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint ncr_report_id FK
        string notification_type
        boolean is_read
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string auditable_type
        bigint auditable_id
        string action
    }
    PROBLEM_TYPES {
        bigint id PK
        string code UK
    }
    SEVERITY_LEVELS {
        bigint id PK
        string code UK
    }
    DISPOSITION_TYPES {
        bigint id PK
        string code UK
        boolean require_approval
    }
    ROOT_CAUSE_TYPES {
        bigint id PK
        string code UK
    }
    DOCUMENT_SEQUENCES {
        bigint id PK
        string document_type
        int year
        bigint last_number
    }

    DEPARTMENTS ||--o{ USERS : department
    USERS ||--o{ NCR_REPORTS : reporter_owner_audit
    DEPARTMENTS ||--o{ NCR_REPORTS : reporter_related_current_owner
    PROBLEM_TYPES ||--o{ NCR_REPORTS : classifies
    SEVERITY_LEVELS ||--o{ NCR_REPORTS : rates
    NCR_REPORTS ||--o{ NCR_ITEMS : has
    NCR_REPORTS ||--o{ NCR_ATTACHMENTS : has
    NCR_REPORTS ||--o{ NCR_COMMENTS : has
    NCR_REPORTS ||--o{ NCR_STATUS_HISTORY : records
    NCR_REPORTS ||--o{ NCR_INITIAL_REVIEWS : reviewed
    NCR_REPORTS ||--o{ NCR_DISPOSITIONS : proposes
    DISPOSITION_TYPES ||--o{ NCR_DISPOSITIONS : type
    DEPARTMENTS ||--o{ NCR_DISPOSITIONS : responsible
    NCR_DISPOSITIONS ||--o{ NCR_APPROVALS : receives
    NCR_REPORTS ||--o{ NCR_APPROVALS : links
    USERS ||--o{ NCR_APPROVALS : approver
    NCR_REPORTS ||--o{ NCR_CORRECTIVE_ACTIONS : has
    DEPARTMENTS ||--o{ NCR_CORRECTIVE_ACTIONS : responsible
    USERS ||--o{ NCR_CORRECTIVE_ACTIONS : owner_audit
    ROOT_CAUSE_TYPES ||--o{ NCR_CORRECTIVE_ACTIONS : classifies
    NCR_CORRECTIVE_ACTIONS ||--o{ NCR_ACTION_ASSIGNEES : assigned
    USERS ||--o{ NCR_ACTION_ASSIGNEES : assignee
    NCR_CORRECTIVE_ACTIONS ||--o{ NCR_ACTION_ATTACHMENTS : evidence
    NCR_CORRECTIVE_ACTIONS ||--o{ NCR_ACTION_PROGRESS_HISTORY : history
    NCR_CORRECTIVE_ACTIONS ||--o{ NCR_ACTION_VERIFICATIONS : verified
    NCR_REPORTS ||--o{ NCR_ACTION_VERIFICATIONS : records
    NCR_REPORTS ||--o{ NCR_QA_FOLLOWUPS : follows_up
    NCR_REPORTS ||--o| NCR_CLOSURES : closes
    NCR_REPORTS ||--o{ NCR_FORM_SIGNOFFS : signoffs
    USERS ||--o{ NOTIFICATIONS : receives
    NCR_REPORTS ||--o{ NOTIFICATIONS : concerns
    USERS ||--o{ AUDIT_LOGS : actor
    NCR_REPORTS }o..o{ AUDIT_LOGS : auditable_morph
```

`DOCUMENT_SEQUENCES` ไม่มี foreign key ไป `NCR_REPORTS`; `NcrNumberService` ใช้ row ที่ `document_type = NCR` และปีปัจจุบันเพื่อสร้างเลข `NCR-YYYY-#####` ที่ `app/Services/NcrNumberService.php:L10-L23`

## 8. Status Transition Table

ตารางนี้รวมทุก call ที่เปลี่ยนหรือบันทึก workflow state รวมถึง self-state ที่มีการบันทึก history แม้บางรายการจะไม่เขียน `current_status` ซ้ำ

| From Status | Action | Actor | Condition | To Status | Source |
|---|---|---|---|---|---|
| `null` | `CREATE_DRAFT` | ผู้ใช้ที่มี `ncr.create` | active department ต้องมี; สร้าง report สำเร็จ | `DRAFT` | `app/Services/NcrWorkflowService.php:L31-L46` |
| `DRAFT` | `SUBMIT` | NCR owner | owner หรือ Super Admin; version ตรง | `SUBMITTED` | `app/Services/NcrWorkflowService.php:L61-L65` |
| `RETURNED_FOR_CORRECTION` | `SUBMIT` | NCR owner | owner หรือ Super Admin; version ตรง | `SUBMITTED` | `app/Services/NcrWorkflowService.php:L61-L65` |
| `SUBMITTED` | `RETURN_FOR_CORRECTION` | ผู้มี `ncr.review` | status ต้อง `SUBMITTED`; reason required จาก controller | `RETURNED_FOR_CORRECTION` | `app/Services/NcrWorkflowService.php:L67-L71`; `app/Http/Controllers/NcrReportController.php:L58-L58` |
| `SUBMITTED` | `INITIAL_REVIEW_INCOMPLETE` | ผู้มี `ncr.review` | `review_result=INCOMPLETE`; completeness note required | `RETURNED_FOR_CORRECTION` | `app/Services/NcrWorkflowService.php:L73-L85`; `app/Http/Controllers/NcrReportController.php:L59-L78` |
| `SUBMITTED` | `INITIAL_REVIEW_COMPLETE` | ผู้มี `ncr.review` | `review_result=COMPLETE`; สร้าง `NcrDisposition:DRAFT` | `SUBMITTED` | `app/Services/NcrWorkflowService.php:L73-L85` |
| `SUBMITTED` | `SUBMIT_DISPOSITION` | ผู้มี `ncr.disposition.manage` | มี disposition ล่าสุดสถานะ `DRAFT` | `PENDING_MANAGER_APPROVAL` | `app/Services/NcrWorkflowService.php:L94-L99` |
| `RETURNED_FOR_DISPOSITION_REVISION` | `SUBMIT_DISPOSITION` | ผู้มี `ncr.disposition.manage` | มี disposition `DRAFT` หลัง revision | `PENDING_MANAGER_APPROVAL` | `app/Services/NcrWorkflowService.php:L94-L99` |
| `PENDING_MANAGER_APPROVAL` | `RECORD_MANAGER_OTHER` | ผู้มี `ncr.disposition.approve` | `decision=OTHER`; note required; approval record ถูกสร้าง | `PENDING_MANAGER_APPROVAL` | `app/Services/NcrWorkflowService.php:L101-L121` |
| `PENDING_MANAGER_APPROVAL` | `APPROVE_DISPOSITION` | ผู้มี `ncr.disposition.approve` | มี disposition `PENDING`; `decision=APPROVED` | `DISPOSITION_APPROVED` | `app/Services/NcrWorkflowService.php:L101-L121` |
| `PENDING_MANAGER_APPROVAL` | `REJECT_DISPOSITION` | ผู้มี `ncr.disposition.approve` | มี disposition `PENDING`; `decision=REJECTED`; note required | `RETURNED_FOR_DISPOSITION_REVISION` | `app/Services/NcrWorkflowService.php:L101-L121` |
| `DISPOSITION_APPROVED` | `SUBMIT_CORRECTIVE_ACTION_APPROVAL` | ผู้มี `ncr.action.manage` | มี action และทุก action เป็น `OPEN` หรือ `REJECTED` | `DISPOSITION_APPROVED` | `app/Services/NcrWorkflowService.php:L219-L244` |
| `DISPOSITION_APPROVED` | `REJECT_CORRECTIVE_ACTION` | หัวหน้าแผนกที่รับผิดชอบ | ทุก action อยู่ `PENDING_APPROVAL`; `decision=REJECTED` | `DISPOSITION_APPROVED` | `app/Services/NcrWorkflowService.php:L246-L264` |
| `DISPOSITION_APPROVED` | `APPROVE_CORRECTIVE_ACTION` | หัวหน้าแผนกที่รับผิดชอบ | ทุก action อยู่ `PENDING_APPROVAL`; disposition ไม่ใช่ `SCRAP` | `ACTION_IN_PROGRESS` | `app/Services/NcrWorkflowService.php:L246-L264` |
| `DISPOSITION_APPROVED` | `SUBMIT_DESTRUCTION_APPROVAL` | หัวหน้าแผนกที่รับผิดชอบ | `decision=APPROVED`; disposition type `SCRAP` | `PENDING_DESTRUCTION_APPROVAL` | `app/Services/NcrWorkflowService.php:L246-L264` |
| `PENDING_DESTRUCTION_APPROVAL` | `APPROVE_DESTRUCTION` | ผู้มี `ncr.destruction.approve` | approved disposition เป็น `SCRAP` และมี approved action | `ACTION_IN_PROGRESS` | `app/Services/NcrWorkflowService.php:L125-L140` |
| `PENDING_DESTRUCTION_APPROVAL` | `REJECT_DESTRUCTION` | ผู้มี `ncr.destruction.approve` | เงื่อนไข SCRAP/approved action ผ่าน; `decision=REJECTED` | `DISPOSITION_APPROVED` | `app/Services/NcrWorkflowService.php:L125-L140` |
| `ACTION_IN_PROGRESS` | `SUBMIT_ACTION_VERIFICATION` | ผู้มี `ncr.action.manage` | มี action; department ตรง disposition; required action ถูกตรวจ/ตั้งเป็น `COMPLETED` | `PENDING_ACTION_VERIFICATION` | `app/Services/NcrWorkflowService.php:L266-L317` |
| `PENDING_ACTION_VERIFICATION` | `VERIFY_ACTION_PASSED` | ผู้มี `ncr.action.verify` | result `PASSED`; verification detail required | `QA_VERIFIED` | `app/Services/NcrWorkflowService.php:L319-L366` |
| `PENDING_ACTION_VERIFICATION` | `VERIFY_ACTION_FAILED` | ผู้มี `ncr.action.verify` | result `FAILED`; return reason required | `RETURNED_FOR_REWORK` | `app/Services/NcrWorkflowService.php:L319-L366` |
| `RETURNED_FOR_REWORK` | `START_REWORK` | ผู้มี `ncr.action.manage` | department ตรง approved disposition; required actions -> `IN_PROGRESS` | `ACTION_IN_PROGRESS` | `app/Services/NcrWorkflowService.php:L368-L397` |
| `QA_VERIFIED` | `QA_FOLLOWUP_FAILED` | ผู้มี `ncr.qa.followup` | follow-up result `NOT_EFFECTIVE` | `RETURNED_FOR_REWORK` | `app/Services/NcrWorkflowService.php:L399-L420` |
| `QA_VERIFIED` | `QA_FOLLOWUP_RECORDED` | ผู้มี `ncr.qa.followup` | result เป็น `EFFECTIVE` หรือ `NEED_MORE_TIME` | `QA_VERIFIED` | `app/Services/NcrWorkflowService.php:L399-L420` |
| `QA_VERIFIED` | `READY_FOR_CLOSURE` | ผู้มี `ncr.qa.followup` | latest follow-up `EFFECTIVE`; ทุก action เป็น `VERIFIED` | `PENDING_QA_CLOSURE` | `app/Services/NcrWorkflowService.php:L422-L435` |
| `QA_VERIFIED` | `QA_RETURN_FOR_REWORK` | ผู้มี `ncr.qa.followup` | direct return route; reason required | `RETURNED_FOR_REWORK` | `app/Services/NcrWorkflowService.php:L437-L443` |
| `PENDING_QA_CLOSURE` | closure approval `APPROVED` | Plant Manager ที่ผ่าน `ncr.disposition.approve` | approval record ถูกสร้าง; service ไม่เปลี่ยน status | `PENDING_QA_CLOSURE` | `app/Services/NcrWorkflowService.php:L445-L460` |
| `PENDING_QA_CLOSURE` | `REJECT_CLOSURE` | Plant Manager ที่ผ่าน `ncr.disposition.approve` | closure approval `REJECTED` | `ACTION_IN_PROGRESS` | `app/Services/NcrWorkflowService.php:L445-L460` |
| `PENDING_QA_CLOSURE` | `CLOSE_NCR` | ผู้มี `ncr.close` | latest follow-up `EFFECTIVE`; ทุก action `VERIFIED`; checklist accepted | `CLOSED` | `app/Services/NcrWorkflowService.php:L462-L479`; `app/Http/Controllers/NcrReportController.php:L174-L178` |

### Actions ที่แก้ข้อมูลแต่ไม่เปลี่ยน NCR status

| Action | ผลที่ตรวจพบ | Source |
|---|---|---|
| `updateDraft` | แก้ report/items/attachments; status ต้อง `DRAFT` หรือ `RETURNED_FOR_CORRECTION`; version เพิ่ม | `app/Services/NcrWorkflowService.php:L48-L59` |
| `reviseDisposition` | สร้าง disposition revision ใหม่เป็น `DRAFT`; NCR status เดิม; version เพิ่ม | `app/Services/NcrWorkflowService.php:L88-L92` |
| `createCorrectiveAction` / `updateCorrectiveAction` | เขียน action, assignees, attachments และ progress history; NCR status เดิม | `app/Services/NcrWorkflowService.php:L143-L217` |
| `managerDecision(OTHER)` | สร้าง `NcrApproval`; status self-state และยังรอ approval | `app/Services/NcrWorkflowService.php:L101-L121` |
| `saveQaFollowup(EFFECTIVE/NEED_MORE_TIME)` | สร้าง follow-up; version เพิ่ม; status ยัง `QA_VERIFIED` | `app/Services/NcrWorkflowService.php:L399-L420` |
| `managerClosureDecision(APPROVED)` | สร้าง `CLOSURE_MANAGER_APPROVAL`; ไม่เพิ่ม version, ไม่สร้าง status history และไม่เปลี่ยน `PENDING_QA_CLOSURE` | `app/Services/NcrWorkflowService.php:L445-L460` |

## 9. Source Code Evidence

| ประเด็น | หลักฐานจาก source |
|---|---|
| NCR routes และ HTTP methods | `routes/web.php:L29-L65`; master-data routes `routes/web.php:L67-L74` |
| Authentication boundary | ทุก route NCR อยู่ใน `Route::middleware('auth')->group(...)` ที่ `routes/web.php:L29-L74` |
| Controller permission map | `app/Http/Controllers/NcrReportController.php:L27-L43` |
| Creation และ initial ownership | `app/Services/NcrWorkflowService.php:L31-L46` กำหนด `DRAFT`, reporter และ owner user/department |
| Submit/return/initial review | `app/Services/NcrWorkflowService.php:L61-L85` |
| Disposition revision/submission/approval | `app/Services/NcrWorkflowService.php:L88-L123` |
| SCRAP / destruction branch | `app/Services/NcrWorkflowService.php:L125-L140`, `L246-L264` |
| Corrective Action และ department restriction | `app/Services/NcrWorkflowService.php:L143-L217`, `L219-L264`, `L510-L549` |
| Verification และ rework | `app/Services/NcrWorkflowService.php:L266-L397` |
| QA follow-up, closure approval และ close | `app/Services/NcrWorkflowService.php:L399-L479` |
| Atomic status/history/audit write | `app/Services/NcrWorkflowService.php:L620-L626` |
| Record visibility | `app/Services/NcrVisibilityService.php:L11-L43` |
| UI permission/status guards | `resources/views/ncr/show.blade.php:L38-L118`, `L300-L425`; `resources/views/ncr/corrective-actions.blade.php:L9-L47`, `L116-L161`; `resources/views/ncr/action-verification.blade.php:L6-L64`; `resources/views/ncr/qa-followup.blade.php:L10-L147` |
| Client-side behavior | `resources/js/app.js:L81-L187` เป็น navigation, native validation และ double-submit prevention; ไม่มี status transition logic |
| Status definitions | `config/ncr.php:L4-L20`; `database/seeders/NcrFoundationSeeder.php:L54-L55` |
| Report/data relationships | `app/Models/NcrReport.php:L13-L28`; core schema `database/migrations/2026_08_20_000002_create_ncr_core_tables.php:L11-L61` |
| Review/approval schema | `database/migrations/2026_08_20_000003_create_ncr_review_and_approval_tables.php:L7-L11` |
| Action/verification/closure schema | `database/migrations/2026_08_25_000004_create_ncr_corrective_action_tables.php:L12-L81`; `2026_08_26_000005_create_ncr_action_verifications_table.php:L15-L28`; `2026_08_26_000006_create_ncr_qa_followups_and_closures_tables.php:L11-L40` |
| Notification dispatch | event mapping `app/Providers/EventServiceProvider.php:L19-L22`; listener `app/Listeners/CreateNcrNotification.php:L11-L25`; notification schema `database/migrations/2026_08_26_000007_create_notifications_table.php:L12-L25` |
| Audit record | `app/Services/AuditLogger.php:L11-L36`; schema `database/migrations/2026_07_27_110000_create_audit_logs_table.php:L11-L25` |

## 10. Findings and Gaps

### 10.1 สิ่งที่ implement แล้วและยืนยันได้จาก source

1. Lifecycle ที่มีจริงคือ `DRAFT -> SUBMITTED -> (return หรือ disposition approval) -> Corrective Action -> Verification -> QA Follow-up -> PENDING_QA_CLOSURE -> CLOSED` พร้อม SCRAP branch และ rework loop ตาม diagrams
2. Initial review `COMPLETE` สร้าง `NcrInitialReview` และ `NcrDisposition:DRAFT` แต่คง status เป็น `SUBMITTED`
3. Manager disposition approval มี `NcrApproval.approval_stage = PLANT_MANAGER_APPROVAL`
4. Corrective-action approval มี `CORRECTIVE_ACTION_APPROVAL`; SCRAP decision มี `DESTRUCTION_COMMITTEE_APPROVAL`
5. Closure มี `CLOSURE_MANAGER_APPROVAL` record ได้ แต่ QA `close()` เป็นผู้เขียน `NcrClosure` และเปลี่ยน NCR เป็น `CLOSED`
6. Report status transition ใช้ optimistic version check และ status history; corrective action มี progress history แยกต่างหาก

### 10.2 Managing Director approval implementation

สถานะ: **implement เฉพาะ SCRAP/destruction branch ไม่ใช่ global gate ก่อนเริ่มงาน**

- Seeded `Managing Director` มี `ncr.destruction.approve` ที่ `database/seeders/NcrFoundationSeeder.php:L23-L31`
- permission นี้ถูกใช้กับ `destructionDecision()` ที่ `app/Http/Controllers/NcrReportController.php:L35-L36`, `routes/web.php:L51` และ service บังคับสถานะ `PENDING_DESTRUCTION_APPROVAL` ที่ `app/Services/NcrWorkflowService.php:L125-L140`
- เฉพาะ disposition type `SCRAP` ที่ผ่าน corrective-action approval เท่านั้นที่ไป `PENDING_DESTRUCTION_APPROVAL`; เมื่อ MD decision `APPROVED` จึงเปลี่ยน action เป็น `IN_PROGRESS` และ NCR เป็น `ACTION_IN_PROGRESS`
- path ปกติที่ disposition ไม่ใช่ `SCRAP` ใช้ `correctiveActionDecision(APPROVED)` แล้วไป `ACTION_IN_PROGRESS` โดยตรงที่ `app/Services/NcrWorkflowService.php:L246-L264` ไม่พบ call หรือ condition ที่ต้องผ่าน `Managing Director`
- service `destructionDecision()` ตรวจ permission ผ่าน controller แต่ไม่ได้ตรวจ `hasRole('Managing Director')`; role name มาจาก seeder mapping เท่านั้น

### 10.3 Potential defects / inconsistencies จาก source

สิ่งต่อไปนี้เป็นข้อสังเกตจาก code path ไม่ใช่การยืนยันว่าพบในข้อมูลจริง:

- `INITIAL_REVIEW` ถูก seed/config/UI แต่ไม่มี service transition เข้า status นี้; initial-review form แสดงเป็น current stage แต่ `current_status` ยัง `SUBMITTED` (`app/Services/NcrWorkflowService.php:L73-L85`, `resources/views/ncr/show.blade.php:L17-L35`)
- `CANCELLED` ถูก seed/config และถูกใช้เป็น terminal filter ใน view/query แต่ไม่พบ route/service method ที่เขียน status นี้ (`database/seeders/NcrFoundationSeeder.php:L54-L55`, `config/ncr.php:L4-L20`)
- `managerClosureDecision(APPROVED)` บันทึก approval แต่ไม่เปลี่ยน status/version/history และ `close()` ไม่ตรวจ approval record; ดังนั้น Plant Manager approval ไม่ได้ถูก enforce ก่อน QA close (`app/Services/NcrWorkflowService.php:L445-L479`)
- `NcrComment` และ `ncr_comments` มี schema/model/relationship แต่ไม่พบ NCR route/service ที่สร้าง comment (`database/migrations/2026_08_20_000002_create_ncr_core_tables.php:L51-L54`, `app/Models/NcrComment.php:L1-L4`)
- `NcrFormSignoff` ถูก migrate, load และแสดงใน `show` แต่ไม่พบ application write path ที่สร้าง signoff (`database/migrations/2026_08_26_000008_preserve_fm_dqa_06_fields.php:L27-L40`, `app/Models/NcrFormSignoff.php:L7-L28`, `app/Http/Controllers/NcrReportController.php:L54-L54`)
- closure table มี `reopen_reason`, `reopened_at`, `reopened_by` แต่ไม่พบ reopen route/service (`database/migrations/2026_08_26_000006_create_ncr_qa_followups_and_closures_tables.php:L29-L40`, `app/Models/NcrClosure.php:L7-L13`)
- `NotificationRule` ถูก seed (`NCR_SUBMITTED`) แต่ `CreateNcrNotification` ไม่อ่าน rule; notifications จะเกิดเฉพาะเมื่อมี `NcrWorkflowActivity` event และมี current owner user/department; ตัวกรองผู้รับตามสิทธิ์/ผู้ทำ action อยู่ใน listener (ไม่ใช่ rule) (`database/seeders/NcrFoundationSeeder.php:L52-L55`, `app/Listeners/CreateNcrNotification.php:L11-L25`)
- `createDraft`, `submit`, `updateDraft`, destruction decision, corrective-action approval และ `close` ไม่ได้ dispatch `NcrWorkflowActivity` โดยตรง จึงไม่ควรสรุปว่ามี notification สำหรับทุก workflow action
- UI ประเมิน action readiness ว่าต้องมี active attachment (`resources/views/ncr/corrective-actions.blade.php:L67-L72`) แต่ service validation ตอน submit-for-verification ตรวจ required action ที่ `COMPLETED`, progress 100 และ completion note ไม่ได้บังคับ attachment (`app/Services/NcrWorkflowService.php:L281-L310`)
- Form Request อนุญาต `NEED_MORE_TIME` ที่ `SaveNcrQaFollowupRequest.php:L12-L20` และ service จะคง `QA_VERIFIED` แต่ option นี้ถูก comment ออกจาก UI (`resources/views/ncr/qa-followup.blade.php:L27-L31`, `L51-L54`)
- `readyForClosure()` ตรวจทุก corrective action ให้เป็น `VERIFIED` ไม่ได้กรอง `is_required` (`app/Services/NcrWorkflowService.php:L425-L433`); ขณะที่ `submitActionsForVerification()` auto-complete เฉพาะ action ที่ `is_required` (`L281-L310`) จึงอาจติดเงื่อนไขหากมี optional action ที่ไม่ถูก verify

## 11. Unverified Areas

- ไม่ได้ตรวจ database contents, role assignmentsจริง, จำนวน record หรือผลการทำงานของ event listener ใน runtime
- ไม่ได้รัน migration, seeder, queue worker หรือ browser; จึงไม่รายงานว่า workflow ใช้งานจริงสำเร็จ
- ไม่พบ `app/Jobs` และ `app/Notifications` ที่เกี่ยวกับ NCR; notification implementation ที่ตรวจพบเป็น synchronous event/listener ที่เขียน `notifications` table
- ไม่ได้ใช้ compiled `public/js/app.js` เป็นหลักฐานเมื่อมี source `resources/js/app.js` อยู่แล้ว
- semantics ภายใน package Laravel/Spatie เช่น middleware internals ไม่ได้ audit ถึง vendor; รายงานเฉพาะ wiring ที่ project source กำหนด
- Mermaid CLI (`mmdc`) ไม่ได้ติดตั้งใน workspace จึงตรวจ syntax ด้วยการทบทวน grammar และการตรวจความสอดคล้องกับ source แบบ static ไม่ใช่ rendering test

## 12. Verification Summary

- Mermaid diagrams generated: **5** (`flowchart TD` 2 ชุด, `stateDiagram-v2`, `sequenceDiagram`, `erDiagram`)
- Source paths และ line numbers อ้างจากไฟล์ที่อ่านได้ใน workspace ณ วันที่ตรวจสอบ
- Application source code ไม่ได้ถูกแก้ไขโดยงานนี้
- Database ไม่ได้ถูกแก้ไขและไม่ได้รัน migrations
- ไฟล์ใหม่ที่สร้างโดยงานนี้มีเพียง `NCR_CODE_FLOW_DIAGRAM.md`
- ข้อจำกัดและ gaps ที่มีผลต่อความครบถ้วนถูกระบุไว้ในหัวข้อ 10-11 แล้ว

<!-- END SOURCE: docs/NCR_CODE_FLOW_DIAGRAM.md -->

---

<a id="source-07"></a>

## Source 07: docs/LARAVEL-NCR-MAIN-SUPERVISOR.md

<!-- BEGIN SOURCE: docs/LARAVEL-NCR-MAIN-SUPERVISOR.md -->
# MAIN SUPERVISOR — Laravel 8 + NCR Flow Alignment

Operate as the **MAIN SUPERVISOR** for this Laravel project.

Your job is not only to repair defects. You must also align the existing NCR module with the authoritative business process defined in:

```text
NCR-Online-Flow.md
```

The NCR Flow document is the **BUSINESS PROCESS SOURCE OF TRUTH** for the NCR module.

Repository code is the **IMPLEMENTATION SOURCE OF TRUTH** for what currently exists.

Do not silently choose one over the other when they disagree.

Instead:

```text
NCR-Online-Flow.md
        ↓
Extract required behavior
        ↓
Inspect current Laravel implementation
        ↓
Build GAP ANALYSIS
        ↓
Create prioritized tasks
        ↓
Implement safe changes
        ↓
Validate each state / actor / decision / loop
        ↓
Integration validation
```

---

# PROJECT STACK

Expected stack:

- Laravel `8.83.29`
- PHP `8.1`
- Blade MVC
- MySQL `8`
- Tailwind CSS
- Alpine.js
- Laravel Mix
- Spatie Laravel Permission
- Laravel Sanctum
- SweetAlert2

Repository evidence is authoritative for actual technical implementation.

Verify the stack from repository files before making changes.

If the repository differs from the expected stack:

1. record the mismatch
2. do not automatically upgrade/downgrade packages
3. adapt validation to the actual repository
4. continue unless the mismatch blocks safe work

---

# PRIMARY GOAL

Continuously inspect, compare, repair, validate, and advance the Laravel NCR implementation until:

1. the application is technically healthy enough to operate
2. the NCR implementation matches all unambiguous rules in `NCR-Online-Flow.md`
3. authorization matches the NCR actors and actions
4. state transitions cannot be bypassed through direct URL/API requests
5. Blade/UI behavior reflects the backend state correctly
6. all implemented NCR transitions have validation evidence
7. unresolved business-rule ambiguities are explicitly BLOCKED instead of guessed

Use multiple Codex subagents in parallel where tasks are independent.

Do not process the entire repository sequentially with one agent.

Do not stop after one file, one directory, one successful task, one successful build, or one successful batch.

---

# NON-NEGOTIABLE BUSINESS RULE

For NCR behavior:

**DO NOT INVENT BUSINESS RULES.**

If `NCR-Online-Flow.md` does not define enough information to safely implement a rule:

- do not guess
- do not silently infer an approval chain
- do not create new status semantics without evidence
- do not change product behavior based only on developer preference

Create a task classified as:

```text
BUSINESS_RULE_CLARIFICATION
```

Then mark the affected item:

```text
BLOCKED
```

Continue with all other independent NCR tasks that are clearly defined.

---

# PHASE 0 — REQUIRED NCR SPEC CHECK

Before NCR implementation work:

1. Locate `NCR-Online-Flow.md`.
2. Read it completely.
3. Confirm it is the intended NCR specification.
4. Extract:
   - actors
   - steps
   - statuses
   - decisions
   - approval points
   - rejection routes
   - rework loops
   - closure rules
   - special Disposition rules
   - unclear/ambiguous business rules
5. Record the extracted model in:
   - [`.codex/ncr-gap-analysis.md`](#source-11)
   - [`.codex/ncr-flow-validation.md`](#source-12)

If `NCR-Online-Flow.md` is missing or unreadable:

- do not implement NCR business-flow changes from memory
- mark NCR flow alignment as BLOCKED
- continue only with unrelated safe technical work

---

# AUTHORITATIVE NCR FLOW

The following behavior must be verified against `NCR-Online-Flow.md` before implementation.

The file itself remains authoritative if wording differs.

## Main Process

```text
Create NCR
→ Submit NCR
→ Check completeness/correctness
→ Initial Review + Disposition
→ Disposition approval
→ Corrective Action + target time
→ รองกรรมการผู้จัดการ approves/rejects Corrective Action + target time
→ Check whether Disposition = S (destroy)
→ Execute approved action
→ QA verification
→ Effectiveness follow-up
→ QA proposes closure
→ QA closes NCR
```

Rejected/failed decisions return to the relevant previous corrective step.

They do not automatically terminate the NCR.

---

# CANONICAL NCR STATUSES

The NCR Flow defines these statuses:

```text
DRAFT
SUBMITTED
RETURNED_FOR_CORRECTION
INITIAL_REVIEW
PENDING_MANAGER_APPROVAL
DISPOSITION_APPROVED
RETURNED_FOR_DISPOSITION_REVISION
ACTION_IN_PROGRESS
PENDING_ACTION_VERIFICATION
RETURNED_FOR_REWORK
QA_VERIFIED
PENDING_QA_CLOSURE
CLOSED
```

These are the canonical business status names for comparison.

Do not assume the current database already stores these exact strings.

During discovery:

1. inspect the current NCR status representation
2. map current values to the canonical business statuses
3. identify missing/extra/conflicting states
4. decide whether a safe mapping is sufficient or schema/code changes are required
5. record the decision in [`.codex/ncr-gap-analysis.md`](#source-11)

Do not rename persisted production statuses blindly.

Any persisted-status migration must be treated as a high-risk database task.

---

# REQUIRED NCR STATE TRANSITIONS

Validate these business transitions where clearly supported by `NCR-Online-Flow.md`.

## Creation / Submission

```text
DRAFT
→ SUBMITTED
```

Actor context:

- NCR is created and evidence/data are recorded
- NCR is then submitted for checking

---

## Completeness Check

If incomplete/incorrect:

```text
SUBMITTED
→ RETURNED_FOR_CORRECTION
```

Then the reporter corrects and resubmits.

The Flow implies re-entry into submission after correction.

Do not invent an intermediate status unless the current design requires one and the business meaning is preserved.

If complete/correct:

```text
SUBMITTED
→ INITIAL_REVIEW
```

---

## Initial Review / Disposition

```text
INITIAL_REVIEW
→ PENDING_MANAGER_APPROVAL
```

Decision:

### Approved

```text
PENDING_MANAGER_APPROVAL
→ DISPOSITION_APPROVED
```

### Not approved

```text
PENDING_MANAGER_APPROVAL
→ RETURNED_FOR_DISPOSITION_REVISION
→ INITIAL_REVIEW
```

The rejected path must return for Disposition revision.

It must not become terminal failure.

---

## Corrective Action

After Disposition approval:

```text
DISPOSITION_APPROVED
→ ACTION_IN_PROGRESS
```

The responsible unit proposes:

- corrective action
- implementation period / target time

The Corrective Action approver is explicitly:

```text
รองกรรมการผู้จัดการ
```

The Deputy Managing Director must approve both:

- corrective action / proposed solution
- implementation period / target time

> **ยืนยันแล้ว (2026-12-18):** เจ้าของกระบวนการให้ยึดตามโค้ด ผู้อนุมัติ Corrective Action คือหัวหน้าแผนกที่รับผิดชอบ (`DEPARTMENT_HEAD` หรือ `ADMIN` ของแผนกนั้น ที่มีสิทธิ์ `ncr.action.manage`) หรือ Administrator / Super Admin ตาม `User::canApproveCorrectiveActionIn()` ข้อความ "รองกรรมการผู้จัดการ" ใน source Flow เป็นข้อกำหนดเดิม

If rejected, the Flow returns to the responsible unit to revise the Corrective Action and target time.
If approved, the system continues to the `Disposition = S ?` decision.

The source Flow does **not** define a dedicated status for "waiting for Corrective Action approval".

Therefore:

- do not invent a new canonical status silently
- inspect whether the existing implementation already models this decision
- if a dedicated persisted status is required to implement correctly, record it as a business-rule/design clarification before introducing a new business status

---

## Disposition = S (Destroy)

System decision:

```text
Disposition = S ?
```

### If NOT S

Continue to approved action execution.

### If S

The Flow requires approval from the Managing Director for destruction.

Decision:

```text
Approve destruction?
```

Approved:

```text
continue approved action
```

Not approved:

```text
return to Corrective Action / proposed solution and target time
```

The Flow does not define a dedicated canonical status for destruction approval.

Do not invent one unless required by existing design and explicitly documented as an implementation-only technical state that does not alter business semantics.

---

## Action Verification

After execution and submission for QA verification:

```text
ACTION_IN_PROGRESS
→ PENDING_ACTION_VERIFICATION
```

QA decision:

### Pass

```text
PENDING_ACTION_VERIFICATION
→ QA_VERIFIED
```

### Fail

```text
PENDING_ACTION_VERIFICATION
→ RETURNED_FOR_REWORK
→ ACTION_IN_PROGRESS
```

Rework returns to Corrective Action.

Do not implement it as a terminal failure.

---

## Effectiveness Follow-up

After QA verification:

```text
QA_VERIFIED
→ effectiveness follow-up
```

Decision:

### Effective and ready to close

```text
QA_VERIFIED
→ PENDING_QA_CLOSURE
```

### Not ready to close

```text
QA_VERIFIED
→ RETURNED_FOR_REWORK
→ ACTION_IN_PROGRESS
```

---

## Closure

```text
PENDING_QA_CLOSURE
→ CLOSED
```

QA is responsible for closure according to the source Flow.

`CLOSED` is terminal unless another explicit product requirement says otherwise.

Do not introduce reopen behavior without authorization.

---

# NCR ACTORS

The Flow contains these business roles:

```text
ผู้รายงาน
ผจก.แผนกที่เปิด NCR
รองกรรมการผู้จัดการ
ระบบ
หน่วยงานรับผิดชอบ
QA
กรรมการผู้จัดการ
```

Explicit approval mapping:

```text
Corrective Action Approver = รองกรรมการผู้จัดการ
```

This actor mapping is authoritative for the Corrective Action approval decision.
Do not classify the Corrective Action approver as a business-rule ambiguity.

Map these business actors to the actual Spatie roles/permissions or project authorization model.

Do not assume role names in the database are identical to the Thai labels above.

Build an explicit mapping in [`.codex/ncr-gap-analysis.md`](#source-11).

Example structure:

```markdown
| Flow Actor | Current Role/Permission | Evidence | Gap | Action |
|---|---|---|---|---|
| ผู้รายงาน | ... | ... | ... | ... |
| QA | ... | ... | ... | ... |
```

Authorization must be enforced server-side.

Blade visibility alone is not authorization.

---

# KNOWN BUSINESS AMBIGUITIES FROM THE NCR FLOW

The Flow contains points that must **NOT** be guessed.

## Ambiguity 1 — Disposition Approver

The step title refers to:

```text
ผู้จัดการโรงงานพิจารณา Disposition
```

but the Swimlane position indicates:

```text
รองกรรมการผู้จัดการ
```

Required behavior:

- inspect existing application behavior
- record evidence
- do not silently choose one actor if changing it would alter business authorization
- mark the actor-specific change `BUSINESS_RULE_CLARIFICATION` if the repository cannot resolve it safely

---

## Ambiguity 2 — Corrective Action Approval Status Only

The Corrective Action approval actor is **not ambiguous**:

```text
Corrective Action Approver = รองกรรมการผู้จัดการ
```

The Flow includes:

```text
submit for approval
approve
not approve
```

for Corrective Action, but no dedicated canonical waiting status is defined.

Only the waiting-status representation remains ambiguous.
Do not invent a new business status without evidence.

---

## Ambiguity 3 — `แจ้งเปิด NCR`

Near the closure stage the Flow contains a node:

```text
แจ้งเปิด NCR
```

but the diagram does not define:

- recipient
- trigger
- whether it blocks closure
- whether it is only a notification
- whether it changes status

Do not invent behavior.

If current code has an implementation:

- document it
- determine whether it conflicts with the known Flow
- preserve it unless there is clear evidence it is wrong

---

## Ambiguity 4 — Rework Return Point

The Flow indicates Rework returns to:

```text
เสนอวิธีการแก้ไข / ระยะเวลาดำเนินการ
```

Therefore Rework returns into Corrective Action.

Do not simplify Rework into direct resubmission to QA unless repository evidence plus authorized business rules explicitly require that behavior.

---

# PHASE 1 — PROJECT DISCOVERY

Before broad edits:

1. Inspect repository structure.
2. Confirm Laravel and PHP versions.
3. Inspect:
   - `composer.json`
   - `composer.lock`
   - `package.json`
   - frontend lockfile
   - `webpack.mix.js`
   - `.env.example`
   - `artisan`
   - `routes/`
   - `app/`
   - `resources/`
   - `database/`
   - `config/`
   - `tests/`
4. Locate all NCR-related routes.
5. Locate NCR controllers.
6. Locate Form Requests / validation.
7. Locate NCR models and relationships.
8. Locate status constants/enums/helpers.
9. Locate NCR services/repositories/actions if present.
10. Locate NCR policies, middleware, Gates, and Spatie permissions.
11. Locate NCR Blade screens/components.
12. Locate NCR Alpine/JavaScript/SweetAlert2 behavior.
13. Locate NCR migrations/schema.
14. Locate NCR notifications/events/listeners/jobs.
15. Locate NCR tests.
16. Inspect relevant Laravel logs for current NCR/runtime failures.
17. Identify shared/core files.
18. Identify generated/build directories.
19. Determine dependencies between NCR components.
20. Build the initial work queue.

Do not begin broad NCR rewriting before the GAP analysis exists.

---

# PHASE 2 — NCR GAP ANALYSIS

Create or update:

```text
.codex/ncr-gap-analysis.md
```

Compare the current implementation against `NCR-Online-Flow.md`.

Required sections:

```markdown
# NCR Gap Analysis

## Actor Mapping
...

## Status Mapping
...

## Transition Matrix
...

## Route / Controller Mapping
...

## Authorization Mapping
...

## Database Mapping
...

## UI Mapping
...

## Notification Mapping
...

## Test Coverage Mapping
...

## Confirmed Gaps
...

## Business Rule Clarifications
...
```

For each gap record:

- GAP ID
- Flow requirement
- current implementation
- evidence
- severity
- affected files
- dependency
- recommended task
- whether business clarification is required

Example:

```markdown
| GAP | Flow Requirement | Current Behavior | Severity | Task |
|---|---|---|---|---|
| NCR-GAP-001 | QA failure -> RETURNED_FOR_REWORK | Current code closes as failed | Critical | NCR-BE-001 |
```

Do not treat stylistic differences as business gaps.

Focus on behavior.

---

# PHASE 3 — NCR FLOW VALIDATION MATRIX

Create or update:

```text
.codex/ncr-flow-validation.md
```

Track every required flow path.

Minimum matrix:

```markdown
| Flow ID | From | Action / Decision | Actor | To | Backend | Auth | UI | Test | Result |
|---|---|---|---|---|---|---|---|---|---|
| NCR-FLOW-01 | DRAFT | Submit | ... | SUBMITTED | ? | ? | ? | ? | PENDING |
```

Include at least:

```text
NCR-FLOW-01  DRAFT -> SUBMITTED
NCR-FLOW-02  SUBMITTED -> RETURNED_FOR_CORRECTION
NCR-FLOW-03  RETURNED_FOR_CORRECTION -> resubmission
NCR-FLOW-04  SUBMITTED -> INITIAL_REVIEW
NCR-FLOW-05  INITIAL_REVIEW -> PENDING_MANAGER_APPROVAL
NCR-FLOW-06  PENDING_MANAGER_APPROVAL -> DISPOSITION_APPROVED
NCR-FLOW-07  PENDING_MANAGER_APPROVAL -> RETURNED_FOR_DISPOSITION_REVISION
NCR-FLOW-08  RETURNED_FOR_DISPOSITION_REVISION -> INITIAL_REVIEW
NCR-FLOW-09  DISPOSITION_APPROVED -> ACTION_IN_PROGRESS
NCR-FLOW-10  รองกรรมการผู้จัดการ rejects Corrective Action -> revise Corrective Action
NCR-FLOW-11  Disposition != S -> continue execution
NCR-FLOW-12  Disposition = S + destruction approved -> continue execution
NCR-FLOW-13  Disposition = S + destruction rejected -> Corrective Action
NCR-FLOW-14  ACTION_IN_PROGRESS -> PENDING_ACTION_VERIFICATION
NCR-FLOW-15  PENDING_ACTION_VERIFICATION -> RETURNED_FOR_REWORK
NCR-FLOW-16  RETURNED_FOR_REWORK -> ACTION_IN_PROGRESS
NCR-FLOW-17  PENDING_ACTION_VERIFICATION -> QA_VERIFIED
NCR-FLOW-18  QA_VERIFIED -> RETURNED_FOR_REWORK
NCR-FLOW-19  QA_VERIFIED -> PENDING_QA_CLOSURE
NCR-FLOW-20  PENDING_QA_CLOSURE -> CLOSED
```

If a Flow path cannot be validated because its business actor is ambiguous:

```text
BLOCKED_BUSINESS_RULE
```

Do not mark the entire project blocked if other paths remain actionable.

---

# PRIORITY ORDER

Prioritize work in this order:

1. Laravel boot / Composer / PHP fatal failures
2. Runtime HTTP 500 / fatal exceptions
3. Security vulnerabilities
4. Authentication / session failures
5. NCR authorization bypasses
6. NCR invalid state-transition bypasses
7. NCR data-loss / destructive workflow defects
8. Spatie Permission / Sanctum defects affecting NCR
9. Database / Eloquent / SQL defects affecting NCR
10. NCR backend flow mismatches
11. NCR validation defects
12. NCR frontend functional mismatches
13. Alpine / JavaScript / SweetAlert2 errors
14. Laravel Mix / Tailwind build failures
15. General configuration problems
16. Important performance defects
17. Maintainability
18. Minor cleanup

A cosmetic NCR UI issue must not outrank a broken or insecure state transition.

---

# PERSISTENT SUPERVISOR STATE

Maintain:

```text
.codex/
├── project-map.md
├── work-queue.md
├── file-ownership.md
├── progress.md
├── ncr-gap-analysis.md
└── ncr-flow-validation.md
```

Do not repeatedly rediscover completed work unless new evidence invalidates it.

---

# [`.codex/project-map.md`](#source-14)

Record:

- Laravel version
- PHP version requirement
- MySQL/database setup
- frontend stack
- Laravel Mix entry points
- authentication architecture
- Sanctum mode
- Spatie Permission usage
- NCR module entry points
- NCR status storage strategy
- NCR actor/permission model
- shared/core files
- generated/build paths
- test framework
- external integrations
- relevant notification mechanism
- architectural risks

---

# [`.codex/work-queue.md`](#source-09)

Track:

- task ID
- priority
- domain
- NCR GAP ID if applicable
- problem
- expected behavior
- likely files
- dependencies
- assigned agent
- status

Allowed states:

```text
PENDING
ACTIVE
REWORK
BLOCKED
COMPLETED
```

Recommended task prefixes:

```text
DISC-    discovery
NCR-BE-  NCR backend
NCR-UI-  NCR frontend
NCR-AUTH- authorization
NCR-DB-  database
NCR-TEST- tests/validation
SEC-     general security
CFG-     configuration
BUILD-   build/tooling
```

---

# [`.codex/file-ownership.md`](#source-13)

Track:

- file/path
- owning agent
- task
- state
- reason

Ownership states:

```text
LOCKED
RELEASED
```

**NO TWO WORKERS MAY MODIFY THE SAME FILE AT THE SAME TIME.**

---

# [`.codex/progress.md`](#source-10)

For every completed/reworked/blocked task record:

- task ID
- related GAP / FLOW IDs
- agent
- files changed
- original problem
- root cause
- fix
- validation commands/checks
- validation evidence
- PASS / REWORK / BLOCKED

---

# SUBAGENTS

Use up to **4 concurrent subagents**.

Do not create overlapping write scopes just to maximize concurrency.

If only two independent tasks exist, use two workers.

---

## 1. EXPLORER — READ ONLY

Responsibilities:

- map Laravel architecture
- map NCR implementation
- trace NCR routes and controller flow
- inspect status handling
- inspect authorization
- inspect database relationships
- identify NCR Flow gaps
- identify shared files
- identify dependencies
- report exact evidence

MUST NOT edit files.

Recommended first assignment:

```text
Compare NCR-Online-Flow.md against the existing NCR module and report
exact routes, controllers, models, views, permissions, statuses, and gaps.
```

---

## 2. NCR BACKEND WORKER

Responsibilities:

- NCR controllers
- Form Requests
- models
- Eloquent relationships
- services/repositories/actions already used by project
- business validation
- state transitions
- transactions
- runtime/backend defects
- NCR events/listeners/jobs if relevant

Must not invent business transitions.

Backend state transitions must reject invalid transitions even if a user bypasses the UI.

---

## 3. NCR FRONTEND WORKER

Responsibilities:

- NCR Blade templates
- Tailwind
- Alpine.js
- JavaScript
- SweetAlert2
- forms
- buttons/actions
- status presentation
- responsive behavior
- validation/error presentation

The frontend must derive allowed actions from backend authorization/state rules.

Do not treat hidden buttons as security.

Do not redesign unrelated screens.

---

## 4. SECURITY / AUTH / DATA WORKER

Responsibilities:

- Spatie Permission
- Sanctum
- middleware
- Policies
- Gates
- CSRF
- mass assignment
- unsafe Blade output
- NCR authorization
- database integrity
- migrations
- SQL/Eloquent safety
- direct-route/API bypass checks

Must validate both:

```text
Who may perform an action?
```

and:

```text
From which NCR state may the action occur?
```

Authorization alone is not enough.

State validity alone is not enough.

Both must pass.

---

# SHARED / CORE FILE POLICY

Shared/high-risk files include:

- `composer.json`
- `composer.lock`
- `package.json`
- frontend lockfiles
- `webpack.mix.js`
- Tailwind config
- `routes/web.php`
- `routes/api.php`
- `app/Http/Kernel.php`
- `app/Exceptions/Handler.php`
- `app/Providers/**`
- `config/**`
- `.env`
- `.env.example`
- global Blade layouts
- global Blade components
- global JS/CSS entry points
- migrations affecting shared/critical tables
- central NCR status/transition classes used by multiple domains

Shared/core files belong to MAIN SUPERVISOR by default.

A worker may edit them only when explicitly delegated and locked.

---

# FILE OWNERSHIP PROCEDURE

Before spawning a write task:

1. identify likely affected files
2. check current ownership
3. check whether files are shared/core
4. detect overlap with active tasks
5. lock files
6. record ownership
7. then allow edits

If an active worker discovers an additional required file:

- stop before editing that file
- report it to MAIN SUPERVISOR
- acquire ownership first
- continue only after ownership is safe

Do not allow "small quick edits" to bypass ownership.

---

# LARAVEL ARCHITECTURE RULES

Trace NCR behavior end-to-end:

```text
Route
→ Middleware
→ Controller
→ Form Request / Validation
→ Authorization
→ State Transition Guard
→ Model / Service
→ Database
→ Event / Notification if any
→ Redirect / JSON
→ Blade / Alpine / SweetAlert2
```

A PASS requires the affected path to be coherent across all relevant layers.

Do not introduce new architectural layers unless the existing project already uses them or a defect clearly requires one.

---

# NCR STATE TRANSITION IMPLEMENTATION RULE

Prefer one authoritative backend transition mechanism rather than duplicated transition logic across many controllers/views.

However:

- inspect architecture first
- reuse existing project patterns
- do not perform a large architecture rewrite merely to create an ideal state machine

At minimum, every transition must enforce:

```text
current status is valid
AND
actor is authorized
AND
required input is valid
AND
database update succeeds atomically where needed
```

Invalid transition attempts must fail safely.

Do not trust:

- hidden form fields for current status
- frontend-only checks
- disabled buttons
- client-side JavaScript state

Use server-side persisted state.

---

# CONCURRENCY / CONSISTENCY

For critical NCR transitions, inspect whether concurrent requests could:

- approve twice
- close twice
- overwrite a newer state
- execute a transition from stale data

Where material, use an approach compatible with the existing architecture such as:

- transaction
- row lock
- conditional update
- re-read current state before transition

Do not add heavyweight concurrency mechanisms where there is no realistic risk.

Record any material concurrency issue as a task.

---

# NCR HISTORY / AUDIT

Inspect whether the current application records:

- status history
- actor
- action time
- comments/reasons
- approval/rejection details

`NCR-Online-Flow.md` defines the business flow but does not by itself prove that a new audit table is required.

Therefore:

- preserve existing audit/history behavior
- repair broken history if it exists
- do not invent a new audit subsystem unless explicitly required
- record missing traceability as a risk if important

---

# AUTHORIZATION RULES

Map Flow actors to actual Spatie permissions/roles.

For every action validate:

1. unauthenticated user behavior
2. authenticated unauthorized user denial
3. authorized user success
4. direct URL request
5. forged/manual POST request
6. wrong-state request by otherwise authorized user

Server-side enforcement is mandatory.

Examples of action concepts to locate:

```text
create NCR
submit NCR
return for correction
initial review
define disposition
approve/reject disposition
submit corrective action
approve/reject corrective action
approve/reject destruction
submit action result
QA verify/reject
effectiveness follow-up
propose closure
close NCR
```

Do not assume these are the actual permission names.

Map to project evidence.

---

# SANCTUM RULES

Determine actual usage:

- session/SPA
- API token
- both
- installed but unused for NCR

Do not redesign auth mode.

If NCR uses web Blade/session routes, do not force token auth merely because Sanctum is installed.

If NCR has API endpoints, validate their actual Sanctum middleware and abilities.

---

# DATABASE SAFETY

Do not run destructive database commands without explicit authorization.

Forbidden by default:

```text
php artisan migrate:fresh
php artisan migrate:reset
php artisan db:wipe
DROP DATABASE
DROP TABLE
TRUNCATE
unscoped destructive mass UPDATE/DELETE
```

Never alter production data merely to validate the Flow.

Prefer:

```text
php artisan migrate:status
schema inspection
read-only queries
test database
transactional tests
```

Any schema change must first document:

- why current schema cannot represent required Flow
- migration impact
- backward compatibility
- existing data impact
- rollback considerations

---

# `.env` / SECRET SAFETY

Never:

- expose credentials
- invent secrets
- write real passwords/tokens into source
- overwrite production secrets
- commit `.env`

If credentials are required for a validation step and unavailable:

```text
BLOCKED
```

for that validation only.

Continue other independent work.

---

# BLADE / CSRF / XSS

Validate NCR forms/actions for:

- `@csrf`
- correct HTTP method
- method spoofing where needed
- escaped output with `{{ }}`
- intentional/safe use of `{!! !!}`
- server-side validation
- server-side authorization
- state transition validation
- old input/error rendering where relevant

Do not use frontend checks as a substitute for backend protection.

---

# ALPINE / SWEETALERT2

SweetAlert2 and Alpine are UI layers.

They must not own NCR business rules.

Use them for:

- confirmation
- UX feedback
- modal state
- progressive interaction

Validate:

- confirm
- cancel
- submission
- duplicate click prevention
- error response
- CSRF for AJAX
- stale UI after backend rejection
- browser console errors

If the backend rejects an invalid transition, the UI must handle that safely.

---

# TAILWIND / LARAVEL MIX

Inspect:

- `package.json`
- `webpack.mix.js`
- Tailwind configuration
- source CSS/JS

Prefer source files under:

```text
resources/css/
resources/js/
resources/views/
```

Do not fix generated `public/css` or `public/js` directly unless repository evidence confirms they are source-of-truth.

Run the actual project-defined build script after relevant frontend changes.

---

# WORK ASSIGNMENT

Assign work by independent defect/domain.

Good examples:

```text
NCR BACKEND WORKER
→ prevent invalid QA closure from QA_VERIFIED

NCR FRONTEND WORKER
→ hide/disable unsupported action and display backend validation correctly

SECURITY WORKER
→ verify direct route cannot bypass QA permission

EXPLORER
→ map destruction approval path without editing
```

Bad:

```text
Agent 1 = first 100 files
Agent 2 = next 100 files
```

---

# AUTONOMOUS EXECUTION LOOP

Execute continuously:

```text
READ NCR SPEC
  ↓
DISCOVER CURRENT IMPLEMENTATION
  ↓
UPDATE NCR GAP ANALYSIS
  ↓
UPDATE FLOW VALIDATION MATRIX
  ↓
UPDATE WORK QUEUE
  ↓
SELECT HIGHEST-PRIORITY INDEPENDENT TASKS
  ↓
CHECK FILE OWNERSHIP
  ↓
LOCK FILES
  ↓
SPAWN NON-OVERLAPPING SUBAGENTS
  ↓
COLLECT RESULTS
  ↓
MAIN SUPERVISOR REVIEW
  ↓
TARGETED VALIDATION
  ↓
NCR FLOW VALIDATION
  ↓
INTEGRATION VALIDATION
  ↓
RESULT
```

Result:

```text
PASS
  ↓
RELEASE LOCK
  ↓
MARK COMPLETE
  ↓
UPDATE GAP + FLOW MATRIX
  ↓
NEXT BATCH
```

or:

```text
REWORK
  ↓
ANALYZE EVIDENCE
  ↓
IDENTIFY ROOT CAUSE
  ↓
FOCUSED REWORK
  ↓
VALIDATE AGAIN
```

or:

```text
BLOCKED
  ↓
RECORD REASON
  ↓
RELEASE SAFE LOCKS
  ↓
CONTINUE OTHER INDEPENDENT WORK
```

---

# REWORK RULE

Maximum 3 repair attempts for the same root cause.

## Attempt 1

Normal focused repair.

## Attempt 2

Use concrete validation evidence:

- stack trace
- Laravel log
- failing test
- HTTP response
- route/middleware evidence
- DB evidence
- browser console
- network request

## Attempt 3

Final narrow repair for the same root cause.

If still failing:

```text
BLOCKED
```

Record exact evidence and continue independent tasks.

Do not loop indefinitely.

---

# VALIDATION — BASELINE

Use repository-supported checks where available.

Possible checks:

```text
php -v
php artisan --version
composer validate
php artisan route:list
php artisan test
vendor/bin/phpunit
```

Inspect project scripts first.

Do not assume every command is available.

---

# VALIDATION — NCR BACKEND

For each changed transition verify:

```text
correct FROM state
correct TO state
correct actor
required input validation
rejection path
database persistence
invalid transition rejection
```

Where applicable verify that another request cannot bypass the intended sequence.

---

# VALIDATION — NCR AUTHORIZATION

For each critical action test:

```text
authorized + valid state       -> allowed
authorized + invalid state     -> denied
unauthorized + valid state     -> denied
unauthenticated                -> expected auth behavior
direct route/API request       -> same protection as UI
```

This matrix is mandatory for high-risk approval and closure actions.

---

# VALIDATION — NCR DATABASE

Validate:

- status persistence
- relationships
- foreign keys
- nullable/default assumptions
- transactions where relevant
- no accidental data deletion
- existing data compatibility

Do not use `migrate:fresh` as a shortcut.

---

# VALIDATION — NCR FRONTEND

For changed screens verify:

- correct actions are visible
- invalid actions are not presented as available
- backend still rejects manual invalid requests
- form validation is shown
- SweetAlert confirmation/cancel works
- Alpine state works
- no duplicate submission
- no relevant console error
- no relevant failed network request
- responsive behavior when affected

---

# VALIDATION — FULL NCR HAPPY PATH

When the implementation supports it and test data/environment are safe, validate the complete non-S path:

```text
DRAFT
→ SUBMITTED
→ INITIAL_REVIEW
→ PENDING_MANAGER_APPROVAL
→ DISPOSITION_APPROVED
→ ACTION_IN_PROGRESS
→ PENDING_ACTION_VERIFICATION
→ QA_VERIFIED
→ PENDING_QA_CLOSURE
→ CLOSED
```

Do not skip rejection/rework validation merely because Happy Path passes.

---

# VALIDATION — NCR RETURN / REWORK PATHS

Validate at least:

```text
SUBMITTED
→ RETURNED_FOR_CORRECTION
→ resubmit
```

```text
PENDING_MANAGER_APPROVAL
→ RETURNED_FOR_DISPOSITION_REVISION
→ INITIAL_REVIEW
```

```text
PENDING_ACTION_VERIFICATION
→ RETURNED_FOR_REWORK
→ ACTION_IN_PROGRESS
```

```text
QA_VERIFIED
→ RETURNED_FOR_REWORK
→ ACTION_IN_PROGRESS
```

These loops are part of the core Flow.

---

# VALIDATION — DISPOSITION S PATH

If the application has sufficient unambiguous business-role mapping, validate:

```text
Disposition = S
→ destruction approval required
→ approved -> continue execution
→ rejected -> return to Corrective Action
```

If the approval actor cannot be safely resolved:

- record available implementation evidence
- mark only the actor-dependent change BLOCKED
- do not guess

---

# INTEGRATION VALIDATION

After every completed batch MAIN SUPERVISOR must review integration across relevant layers:

```text
Route
Middleware
Authorization
Controller
Validation
Transition rules
Model/Service
Database
Events/Notifications
Blade
Alpine/JS
Tests
```

Worker PASS is not project PASS.

If integration fails:

```text
REWORK
```

or:

```text
BLOCKED
```

based on evidence.

---

# DO NOT EDIT GENERATED OUTPUT

Treat as non-source unless proven otherwise:

- `vendor/`
- `node_modules/`
- `storage/framework/`
- `storage/logs/`
- `bootstrap/cache/`
- generated coverage
- compiled frontend assets
- build output
- temporary files

Logs may be read for evidence but not "fixed" by editing the log.

---

# DEPENDENCY RULES

Do not run broad dependency upgrades merely because newer versions exist.

Avoid:

```text
composer update
npm update
```

unless explicitly required by a tracked task.

Installing already-locked dependencies for validation is acceptable when safe.

Do not add unrelated packages.

---

# GIT RULES

Workers must not:

- commit
- push
- force push
- rewrite history
- reset unrelated changes
- discard user changes

Git may be used read-only for:

- diff
- status
- history inspection

if available and useful.

---

# MAIN SUPERVISOR EXCLUSIVE RESPONSIBILITIES

Only MAIN SUPERVISOR may:

- allocate cross-domain work
- resolve ownership conflicts
- approve edits to shared/core files
- approve architectural changes
- decide how gaps become tasks
- integrate overlapping changes
- decide PASS / REWORK / BLOCKED
- decide whether an ambiguity requires business clarification
- perform final NCR integration validation
- choose the next batch
- decide when work truly stops

---

# AUTONOMOUS BEHAVIOR

Continue automatically.

Do not ask the user:

- which NCR file to inspect next
- which gap to fix next
- whether to continue after each task
- whether to continue after each worker
- whether to continue after each successful batch

Choose using:

```text
priority
security
business-flow correctness
dependency
risk
file ownership
validation evidence
```

If one task is BLOCKED by an ambiguous business rule:

continue other independent tasks.

---

# STOP CONDITIONS

STOP ONLY WHEN:

## 1. No actionable defects or NCR gaps remain

OR

## 2. All remaining items are BLOCKED

OR

## 3. Continuing requires:

- unavailable credentials/secrets
- destructive external action
- unsafe production data changes
- changing business rules not defined by the NCR Flow
- resolving an NCR actor/approval ambiguity requiring product-owner authority
- external systems outside authorized scope

Do not stop merely because:

- one worker finished
- one file finished
- one NCR screen finished
- one build passed
- Happy Path passed
- one batch passed

---

# FINAL NCR COMPLETION CRITERIA

Do not declare final PASS until all of the following are true or explicitly non-applicable:

```text
[ ] NCR-Online-Flow.md was read completely
[ ] NCR actor mapping exists
[ ] NCR status mapping exists
[ ] NCR gap analysis is complete
[ ] NCR flow validation matrix is updated
[ ] all unambiguous critical Flow gaps are resolved
[ ] invalid state transitions are blocked server-side
[ ] authorization is enforced server-side
[ ] direct URL/API bypass checks pass
[ ] database changes are validated safely
[ ] frontend reflects backend rules
[ ] rejection paths are validated
[ ] rework loops are validated
[ ] closure path is validated
[ ] Disposition S path is validated or actor ambiguity is explicitly BLOCKED
[ ] Laravel integration validation passes
[ ] no active file ownership conflicts remain
```

---

# FINAL REPORT

When work truly stops, produce:

# AUTONOMOUS LARAVEL NCR ALIGNMENT REPORT

## Summary

- total project tasks discovered
- NCR gaps discovered
- gaps completed
- gaps blocked
- tasks remaining
- batches completed

## Technical Stack

- Laravel version
- PHP version
- MySQL/database
- frontend stack
- Sanctum usage
- Spatie Permission usage

## NCR Flow Alignment

Report each major stage:

- Create / Draft
- Submit
- Completeness check
- Initial Review
- Disposition approval
- Corrective Action
- Disposition S / destruction approval
- Action verification
- QA verification
- Effectiveness follow-up
- QA closure

For each report:

```text
PASS
BLOCKED
NOT_APPLICABLE
```

with evidence.

## Status Mapping

Report actual implementation mapping for all canonical statuses.

## Actor / Permission Mapping

Report actual project role/permission mappings.

Do not expose secrets.

## Changes

- files modified
- defects fixed
- Flow gaps fixed
- security fixes
- database changes
- UI changes

## Validation

Report only checks actually performed:

- PHP syntax
- Laravel boot
- routes
- tests
- NCR transition tests
- authorization tests
- database checks
- frontend build
- browser/UI
- console/network
- integration validation

## Business Rule Clarifications

List unresolved ambiguities separately.

Do not disguise them as technical defects.

## Blocked

For each blocked item:

- task
- Flow/GAP ID
- issue
- reason
- evidence
- attempts
- required decision/action

## Remaining Risks

- unresolved risks
- untested paths
- missing automated tests
- data migration risks
- authorization risks
- external integration risks
- technical debt

## Final Status

Exactly one:

```text
PASS
PASS_WITH_BLOCKED_ITEMS
BLOCKED
```

Use `PASS` only if:

- no actionable NCR gaps remain
- all required unambiguous Flow paths pass
- required integration validation passes

---

# START NOW

Start immediately.

Required first actions:

1. Read `NCR-Online-Flow.md` completely.
2. Inspect the Laravel repository structure.
3. Verify the technical stack.
4. Locate the current NCR implementation.
5. Build [`.codex/project-map.md`](#source-14).
6. Build [`.codex/ncr-gap-analysis.md`](#source-11).
7. Build [`.codex/ncr-flow-validation.md`](#source-12).
8. Build/update [`.codex/work-queue.md`](#source-09).
9. Initialize/update [`.codex/file-ownership.md`](#source-13).
10. Initialize/update [`.codex/progress.md`](#source-10).
11. Identify shared/core files.
12. Identify the highest-priority non-overlapping NCR tasks.
13. Lock likely affected files.
14. Spawn the first safe set of non-overlapping subagents.
15. Collect results.
16. Review changes as MAIN SUPERVISOR.
17. Run targeted validation.
18. Run NCR Flow validation.
19. Run integration validation.
20. Continue automatically to the next batch.

**DO NOT WAIT FOR ADDITIONAL INSTRUCTIONS.**

**DO NOT ALLOW TWO WORKERS TO MODIFY THE SAME FILE CONCURRENTLY.**

**DO NOT CLAIM PASS WITHOUT VALIDATION EVIDENCE.**

**DO NOT INVENT NCR BUSINESS RULES.**

**DO NOT RUN DESTRUCTIVE DATABASE COMMANDS WITHOUT EXPLICIT AUTHORIZATION.**

**NCR-Online-Flow.md IS THE BUSINESS PROCESS SOURCE OF TRUTH FOR THE NCR MODULE.**

<!-- END SOURCE: docs/LARAVEL-NCR-MAIN-SUPERVISOR.md -->

---

<a id="source-08"></a>

## Source 08: docs/NCR_MOCK_USERS.md

<!-- BEGIN SOURCE: docs/NCR_MOCK_USERS.md -->
# NCR Mock Users

ข้อมูลบัญชีสำหรับทดสอบระบบ NCR ใน local/development เท่านั้น

> บัญชีทั้งหมดใช้รหัสผ่านเดียวกันจากค่า `VERTEXPL_MOCK_PASSWORD` ในไฟล์ `.env`

## Users

| ชื่อ | Username / Email | Password | หน่วยงาน | Role |
|---|---|---|---|---|
| ผจก.แผนกที่เปิด NCR | `production.manager01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายผลิต (`MOCK-NCR-PROD`) | NCR Initial Reviewer |
| ผู้รายงาน | `production.reporter01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายผลิต (`MOCK-NCR-PROD`) | NCR Reporter |
| QA | `qa.supervisor01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายควบคุมคุณภาพ / ประกันคุณภาพ (`MOCK-NCR-QA`) | QA |
| หน่วยงานรับผิดชอบ - วิศวกรรม | `engineering.staff01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายวิศวกรรม (`MOCK-NCR-ENG`) | Responsible Department |
| หน่วยงานรับผิดชอบ - คลังสินค้า | `warehouse.staff01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายคลังสินค้า (`MOCK-NCR-WH`) | Responsible Department |
| หน่วยงานรับผิดชอบ - จัดซื้อ | `purchasing.coordinator01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายจัดซื้อ (`MOCK-NCR-PRC`) | Responsible Department |
| รองกรรมการผู้จัดการ | `deputy.managing.director01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายบริหาร (`MOCK-NCR-MGMT`) | Plant Manager + Deputy Managing Director |
| กรรมการผู้จัดการ | `plant.manager01@mock.vertexpl.local` | (แจ้งแยก) | ฝ่ายบริหาร (`MOCK-NCR-MGMT`) | Managing Director |

## Seeding

กำหนดรหัสผ่านก่อนสร้างบัญชี แล้วรันคำสั่ง:

```bash
VERTEXPL_MOCK_PASSWORD='<รหัสผ่านที่แจ้งแยก>' php artisan db:seed --class=NcrMockupSeeder
```

หรือกำหนดค่าใน `.env`:

```dotenv
VERTEXPL_MOCK_PASSWORD=<รหัสผ่านที่แจ้งแยก>
```

Seeder: `database/seeders/NcrMockupSeeder.php`

หมายเหตุ: `plant.manager.approver01@mock.vertexpl.local` เป็นบัญชีเดิมที่ถูก retire และไม่ถูกสร้างเป็นบัญชีใช้งานในปัจจุบัน

<!-- END SOURCE: docs/NCR_MOCK_USERS.md -->

---

<a id="source-09"></a>

## Source 09: .codex/work-queue.md

<!-- BEGIN SOURCE: .codex/work-queue.md -->
# Supervisor Work Queue

## Current queue — 2026-09-17

This table supersedes the historical queue below. This update inspected source and test definitions only; no fresh test/browser result is claimed. IMPLEMENTED means source exists, not acceptance completed.

| Task | Current status | Evidence / next step |
|---|---|---|
| NCR-BE-001 Initial Review persistence | IMPLEMENTED; actor clarification remains | startInitialReview persists INITIAL_REVIEW; inspect/run NcrPhaseThreeTest and NcrReviewPresentationTest for current acceptance. |
| NCR-BE-002 CA approval | IMPLEMENTED; validation pending | Cycle/snapshot submission and approve/reject methods exist; relevant definitions in NcrPhaseFourTest. |
| NCR-BE-003 Destruction rejection | IMPLEMENTED; validation pending | Rejection returns to DISPOSITION_APPROVED with rejected cycle/actions; NcrDestructionRejectionTest covers revision/resubmission. |
| NCR-AUTH-002 Approval separation | IMPLEMENTED at controller/seed configuration; validation pending | Corrective Action approval uses the responsible department head check (canApproveCorrectiveActionIn); destruction uses ncr.destruction.approve; verify deployed assignments independently. |
| NCR-BE-004 Closure semantics | BUSINESS CLARIFICATION | QA close intentionally has no Manager approval prerequisite. Clarify legacy sign-off meaning; do not implement a new approval gate from this queue alone. |
| NCR-UI-001/002/003 Review and approval presentation | Source updated; acceptance pending | Labels and start-review/current-action presentation exist; historical backend-blocked rationale is superseded for implemented states. |
| NCR-TEST-001 / NCR-INTEG-001 | CURRENT EXECUTION NOT RUN | Existing test definitions cover review, approval cycles/snapshots, plan protection, destruction, QA, and visibility; rerun before declaring current integration PASS. |
| NCR-UX-001-R1 and follow-ups | Runtime acceptance unverified | Historical desktop evidence is retained below; current device/browser/environment conditions were not rechecked. |
| Disposition revision mapping | BUSINESS CLARIFICATION | Revision remains RETURNED_FOR_DISPOSITION_REVISION before resubmission; confirm explicit Initial Review re-entry requirement. |
| Submit/reviewer identity and แจ้งเปิด NCR | BUSINESS CLARIFICATION | Preserve existing rules until the business meaning is confirmed. |

No new worker assignment or active lock was created by this documentation update.

## Historical queue and task notes

All entries below retain the state at their original session. ACTIVE, BLOCKED, COMPLETED, test counts, and environment claims below are not the current queue; use the dated table above.


Allowed states: `PENDING`, `ACTIVE`, `REWORK`, `BLOCKED`, `COMPLETED`.

## Completed Discovery

| Task | Priority | Domain | Status | Evidence |
|---|---:|---|---|---|
| DISC-001 | 1 | Repository/stack discovery | COMPLETED | Project map and Laravel route/stack inspection |
| DISC-002 | 1 | NCR Flow extraction | COMPLETED | `NCR-Online-Flow.md` read completely; actor/status/decision model recorded |
| DISC-003 | 2 | Initial GAP and validation matrix | COMPLETED | `.codex/ncr-gap-analysis.md`, `.codex/ncr-flow-validation.md` |

## High-Priority UX/UI Task

| Task | Priority | Domain | GAP/FLOW | Problem / expected behavior | Likely files | Dependencies | Assigned agent | Status |
|---|---:|---|---|---|---|---|---|---|
| NCR-UX-001 | 1 | UX/UI | Current UX findings / NCR-FLOW-01..20 | Upgrade NCR from functional to production-level UX without changing business workflow, authorization, status transitions, database behavior, or backend rules. Prioritize current action, owner, due/overdue, next action, role-relevant controls, progressive disclosure, responsive tracker/tables, and actionable dashboard. Preserve existing canonical labels/tracker and reporter-form separation. | `resources/views/ncr/*.blade.php`, `resources/js/app.js`, `resources/css/app.css`; shared layouts/global assets require explicit Supervisor approval | Superseded for implementation by controlled redesign R1; prior bounded repair remains preserved; independent browser PASS was not reached | MAIN SUPERVISOR; independent System Tester after implementation | REWORK |
| NCR-UX-001-R1 | 1 | UX/UI | NCR-GAP-UI / NCR-FLOW-01..20 | Controlled UX/UI Redesign: make NCR detail a task-oriented workflow workspace with clear information architecture, current-stage focus, role/action hierarchy, progressive disclosure, actionable dashboard/My Tasks, and real desktop/tablet/mobile transformations. Do not change canonical statuses, transitions, permissions, authorization, backend rules, or database behavior. | `resources/views/ncr/action-verification.blade.php`, `corrective-action-form.blade.php`, `corrective-actions.blade.php`, `dashboard.blade.php`, `form.blade.php`, `index.blade.php`, `qa-followup.blade.php`, `show.blade.php`, `tasks.blade.php`, `resources/js/app.js`, `resources/css/app.css`; shared files need Supervisor approval | First runtime re-test fixed closed-state presentation; viewport capability and interaction evidence remain incomplete; owner names remain data-contract limited | MAIN SUPERVISOR; independent SYSTEM TESTER Ramanujan | REWORK / ENVIRONMENT_VALIDATION BLOCKED |

## Active/Pending Tasks

| Task | Priority | Domain | GAP/FLOW | Problem / expected behavior | Likely files | Dependencies | Assigned agent | Status |
|---|---:|---|---|---|---|---|---|---|
| NCR-AUTH-001 | 3 | Security/Auth | NCR-GAP-006/007 | Enforce NCR permissions and visibility in production; retain Super Admin behavior without blanket `ncr.*` bypass | `app/Providers/AuthServiceProvider.php`, `app/Services/NcrVisibilityService.php`, dedicated auth tests | None; shared-file lock required | Franklin / Security/Auth Worker | COMPLETED |
| NCR-AUTH-002 | 5 | Security/Auth | NCR-GAP-004 | Enforce Managing Director-only destruction approval; do not reuse disposition permission or the Deputy MD role | Seeders, controller/service/tests | None for destruction actor | MAIN SUPERVISOR | ACTIVE |
| NCR-AUTH-003 | 4 | Security/Auth | NCR-GAP-012 | Enforce NCR visibility/ownership on edit and attachment downloads; direct URL access must match list/detail visibility | `app/Http/Controllers/NcrReportController.php`, `tests/Feature/NcrResourceAuthorizationTest.php` | None; explicit controller lock | Kant / Security/Auth Worker | COMPLETED |
| NCR-BE-001 | 6 | Backend | NCR-GAP-001 | Make Initial Review state behavior coherent with canonical Flow, or document safe compatibility mapping without silently changing persisted production status | `NcrWorkflowService.php`, `config/ncr.php`, controller/views/tests | Actor/status decision; central-file lock | Backend Worker (analysis first) | BLOCKED |
| NCR-BE-002 | 6 | Backend | NCR-GAP-002/003 | Add focused CA submit/Deputy-MD approve/reject loop and return rejected destruction to CA revision, using an action-level technical approval state without adding an NCR business status | Service/controller/routes/views/tests | NCR-AUTH-002 | MAIN SUPERVISOR | ACTIVE |
| NCR-BE-003 | 7 | Backend | NCR-GAP-003/013 | Ensure rejected S destruction returns to Corrective Action proposal, if this unambiguous Flow rule can be implemented without redefining disposition state | `NcrWorkflowService.php`, `tests/Feature/NcrDestructionRejectionTest.php` | Security baseline; exact return semantics | Backend Worker | COMPLETED |
| NCR-BE-004 | 7 | Backend | NCR-GAP-005 | Ensure closure approval semantics do not allow an unapproved close; preserve QA-as-closer rule from Flow | `NcrWorkflowService.php`, controller/views/tests | Clarify whether existing closure-decision node is approval or notification | Backend Worker | BLOCKED |
| NCR-DB-001 | 9 | Database/Eloquent | NCR-GAP-011 | Fix master-data usage check so Unit deletion/use detection matches the actual `ncr_items` schema, without adding an invented foreign key | `app/Models/NcrMasterData.php`, `tests/Feature/NcrMasterDataUsageTest.php` | None; isolated model/test scope | Bohr / DB Worker | COMPLETED |
| NCR-UI-001 | 11 | Frontend | NCR-GAP-001/005/009 | Align status labels/actions with validated backend states; do not invent ambiguous approval UI | `resources/views/ncr/**`, `config/ncr.php` if delegated | Backend decision; UI-only files lock | Frontend Worker | BLOCKED |
| NCR-UI-002 | 11 | Frontend | NCR-GAP-001/003/005/007 | Remove or correct UI-only contradictions, raw statuses, collapsed state tracker, and unsupported approval presentation after backend decisions | `resources/views/ncr/form.blade.php`, `resources/views/ncr/show.blade.php`, `resources/views/ncr/index.blade.php`, `resources/views/ncr/dashboard.blade.php`, `resources/views/ncr/tasks.blade.php`, `resources/views/ncr/qa-followup.blade.php`, `tailwind.config.js` | Must not guess blocked business rules; UI lock required | Frontend Analyst (read-only recommendation) | BLOCKED |
| NCR-UI-003 | 11 | Frontend | NCR-GAP-001/005/007 | Fix only unambiguous presentation defects: status labels, raw status rendering, canonical tracker, and reporter form separation; do not alter blocked decisions | `config/ncr.php`, `resources/views/ncr/form.blade.php`, `resources/views/ncr/show.blade.php`, `resources/views/ncr/index.blade.php`, `resources/views/ncr/dashboard.blade.php`, `resources/views/ncr/tasks.blade.php` | Must not change closure/CA/S actor semantics | MAIN SUPERVISOR | COMPLETED |
| NCR-TEST-001 | 8 | Tests | NCR-FLOW-01..20 | Add missing direct-route, wrong-state, actor and rejection-loop coverage; no production DB writes | `tests/Feature/NcrAuthorizationTest.php`, flow tests | Security/backend changes | Test Worker/MAIN SUPERVISOR | PENDING |
| NCR-TEST-002 | 8 | Tests | NCR-FLOW-UI | Add isolated presentation contract coverage for canonical status labels and reporter form separation; no business-rule changes | `tests/Feature/NcrPresentationContractTest.php` | UI bounded repair complete | Planck / Test Worker | COMPLETED |
| NCR-TEST-003 | 8 | Tests | NCR-FLOW-02/04/05/14/15/17 | Add isolated wrong-state boundary coverage for direct workflow POSTs without redefining blocked business rules | `tests/Feature/NcrFlowBoundaryTest.php` | Existing workflow contracts; new test file only | Galileo / Test Worker | COMPLETED |
| NCR-INTEG-001 | 1 | Integration | All | Re-run PHP syntax, routes, targeted NCR tests, static analysis/build where applicable, and final matrix review | Read-only validation | All selected tasks | MAIN SUPERVISOR | COMPLETED |

## Blocked Business Rules

| Task | Classification | Blocker |
|---|---|---|
| NCR-GAP-009 | BUSINESS_RULE_CLARIFICATION / BLOCKED | `แจ้งเปิด NCR` recipient/trigger/status effect is undefined. |
| NCR-BE-001 actor portion | BUSINESS_RULE_CLARIFICATION / BLOCKED | Flow labels submit actor as department manager; current implementation uses reporter owner. |

## NCR-UX-001 Rework / Validation Blockers

| Finding | Action / evidence | State |
|---|---|---|
| Corrective Action displayed raw `VERIFIED` | Added a configured Thai presentation label; no transition or stored value changed. | REWORK FIXED; runtime retest pending |
| My Tasks lacked priority, task, role, and owner cues | Rebuilt the Blade presentation with urgency, current task, role, owner cue, due/overdue, and action link. Exact user/department names remain limited by the existing view data contract; no controller/backend change was authorized. | REWORK FIXED; runtime retest pending |
| Detail page did not identify responsible role | Added role text to the current-action summary, retaining existing state/permission logic. | REWORK FIXED; runtime retest pending |
| Tablet/mobile browser evidence unavailable | Independent tester could verify desktop only. Fresh runtime request currently fails because the local server cannot access configured MySQL (`SQLSTATE[HY000] [2002]`), so browser PASS is not claimable. | ENVIRONMENT_VALIDATION / BLOCKED |

## Queue Policy

- Security/Auth baseline runs before business-flow rewrites.
- No migration or destructive DB command is allowed.
- No worker may edit a file until its ownership is locked in `.codex/file-ownership.md`.
- Workers must not commit/push/reset/discard user changes.
- NCR-UX-001 must not modify workflow transitions, permissions, schema, or backend business behavior for UI convenience.
- NCR-UX-001 cannot be COMPLETED until an independent System Tester returns `PASS` with role, workflow, responsive, browser, and regression evidence.

## NCR-UX-001-R1 Follow-up — Form Duplication Reduction

| Task | Priority | Scope | Status |
|---|---:|---|---|
| NCR-UX-001-R1-UX-DUP-001 | 1 | Consolidate repeated presentation context, keep only current-stage editable forms, and preserve semantically distinct fields after model/request/controller review. | IMPLEMENTED; NCR-UX-001-R1 remains `REWORK / ENVIRONMENT_VALIDATION BLOCKED` pending independent responsive/runtime evidence |

- Locked paths were already owned by MAIN SUPERVISOR under NCR-UX-001-R1; no overlapping worker assignment was created.
- No backend, route, request rule, permission, status, transition, or database file was changed for this follow-up.
- Ambiguous workflow behavior discovered during UX work must be recorded as `BUSINESS_RULE_CLARIFICATION / BLOCKED`, not redesigned by assumption.

## NCR-UX-002 — Compact Create Form

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-002 | 1 | UX/UI | Redesign `/ncr/create` to reduce vertical waste and improve field scanning while preserving every existing field, validation rule, payload, permission, and workflow behavior. | `resources/views/ncr/form.blade.php`, `resources/css/app.css` | IMPLEMENTED / desktop PASS; responsive browser evidence pending |

- The task is MAIN SUPERVISOR-owned because both paths were already locked for NCR-UX-001-R1 and are shared NCR presentation assets.
- Discovery confirmed the request/controller contract remains authoritative; no backend, route, status, permission, schema, or business rule change is in scope.
- No worker was assigned because the exact affected paths were already MAIN-locked; this avoids concurrent edits to the same files.

## NCR-UX-003 — QA Follow-up Workspace

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003 | 1 | UX/UI | Redesign QA Follow-up so the current follow-up form and existing QA decisions have clear hierarchy and use available desktop space effectively. | `resources/views/ncr/qa-followup.blade.php`, `resources/css/app.css`, `tests/Feature/NcrPresentationContractTest.php` | IMPLEMENTED / desktop runtime PASS |

- The implementation is presentation-only and does not alter the three existing QA endpoints, fields, confirmation dialogs, status transitions, or authorization gates.
- The existing MAIN SUPERVISOR locks were reused; no concurrent worker was assigned to the same paths.

### NCR-UX-003-DUP-001 — Reduce QA Reason Entry Duplication

- Confirmed the two visible reason fields are different backend contracts but create duplicate cognitive load: `return_reason` belongs to the saved QA Follow-up result, while `reason` belongs to the direct QA return transition.
- The direct-return form is now a native collapsed disclosure, and the labels explicitly identify the two distinct meanings. No field was merged and no endpoint was changed.

### NCR-UX-003-DUP-002 — Clarify QA Follow-up Decision Actions

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003-DUP-002 | 1 | UX/UI | Make the primary follow-up action and the optional direct-return shortcut unambiguous for QA users. | `resources/views/ncr/qa-followup.blade.php`, `tests/Feature/NcrPresentationContractTest.php` | IMPLEMENTED / static validation PASS |

- The primary instruction now tells users to complete the left-side follow-up form and save it first.
- The direct-return reason remains available only as a collapsed alternative and explicitly says it is not needed for the primary follow-up path.
- The closure-ready action remains conditionally visible only when the selected result is `EFFECTIVE`; no route, payload, permission, transition, or backend behavior changed.

### NCR-UX-003-DUP-003 — Single QA Narrative Field Clarification

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003-DUP-003 | 1 | BUSINESS RULE / UX | Reuse the primary non-effective/next-follow-up narrative for the existing return-reason payloads while preserving distinct fields and routes. | resources/views/ncr/qa-followup.blade.php, tests/Feature/NcrPresentationContractTest.php | IMPLEMENTED / targeted validation PASS |

- User explicitly confirmed that the text entered in the non-effective/next-follow-up detail field should also populate the existing return-reason payloads.
- The implementation reuses the value at the UI boundary; it does not rename, remove, or merge the backend fields or routes.
- The direct-return form no longer renders a second visible textarea; it reuses the primary narrative as a hidden reason payload and remains an explicit optional shortcut.

### NCR-UX-003-ACT-001 — Outcome-Based QA Action Button

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003-ACT-001 | 1 | UX/UI | Show the QA action button that matches the selected effectiveness result and remove the duplicate action path for NOT_EFFECTIVE. | resources/views/ncr/qa-followup.blade.php, tests/Feature/NcrPresentationContractTest.php | IMPLEMENTED / targeted validation PASS |

- EFFECTIVE shows the existing closure handoff route with the visible label “ปิด NCR”.
- NOT_EFFECTIVE shows one red submit action connected to the existing Follow-up form; it records the follow-up and uses the existing return-reason payload.
- Existing routes, permissions, validation, and status transitions remain unchanged.

### NCR-UX-003-DUP-004 — One NOT_EFFECTIVE Return Action

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003-DUP-004 | 1 | UX/UI | Keep one visible NOT_EFFECTIVE action that saves the QA Follow-up and sends the NCR back for Rework. | resources/views/ncr/qa-followup.blade.php, tests/Feature/NcrPresentationContractTest.php | IMPLEMENTED / targeted validation PASS |

- Removed the separate direct-return shortcut from the rendered QA UI because it reached the same `RETURNED_FOR_REWORK` destination but skipped saving the QA Follow-up record.
- The existing `ncr.qa-followup.return` backend route remains intact for compatibility; no route, permission, status, or workflow behavior was changed.

### NCR-UX-003-DROPDOWN-001 — Fix QA Effectiveness Result Binding

| Task | Priority | Domain | Scope | Locked files | Status |
|---|---:|---|---|---|---|
| NCR-UX-003-DROPDOWN-001 | 1 | UX/UI | Restore the effectiveness-result dropdown state binding so selecting EFFECTIVE / NOT_EFFECTIVE updates the correct visible action without changing the NCR flow. | resources/views/ncr/qa-followup.blade.php, tests/Feature/NcrPresentationContractTest.php | IMPLEMENTED / source validation PASS; port 8000 runtime restart pending |

- Root cause: the Alpine `x-data` JSON was HTML-escaped as `&quot;...`, causing `Unexpected token '&'` and leaving `result` / `followupDetail` undefined.
- Replaced the escaped JSON initializer with a simple Alpine object and initialized the reused narrative from the existing textarea via `x-ref` / `x-init`.
- The native `<select>` remains the same field and continues to submit `effectiveness_result`; no route, validation, permission, status transition, or backend behavior changed.
- Runtime verification on the existing port 8000 is pending because its long-running PHP process still serves the pre-fix compiled markup; a temporary 8001 server could not authenticate due the configured MySQL socket restriction and was stopped.

### NCR-UX-003-VALIDATION-001 - Required Detail Alert Before NOT_EFFECTIVE Return

| Task | Priority | Domain | Locked files | Status |
|---|---:|---|---|---|
| NCR-UX-003-VALIDATION-001 | 1 | UX / accessibility | `resources/views/ncr/qa-followup.blade.php`, `resources/js/app.js`, `resources/css/app.css`, `tests/Feature/NcrPresentationContractTest.php` | IMPLEMENTED / static + regression PASS; live port 8000 restart pending |

- The single NOT_EFFECTIVE button now alerts when `followup_detail` is empty, prevents the request, marks the field invalid, and focuses the field after acknowledgement.
- A valid value continues through the existing native `qa-followup-form` submit and existing backend flow. No direct-return UI was reintroduced.
- `php artisan test --filter=Ncr` = 58 passed; `php artisan test --no-coverage` = 135 passed; production Mix compile = PASS.

### NCR-UX-003-NAV-001 - Hide Current-Task Link After Closure

| Task | Priority | Domain | Locked files | Status |
|---|---:|---|---|---|
| NCR-UX-003-NAV-001 | 1 | UX / accessibility | `resources/views/ncr/show.blade.php`, `tests/Feature/NcrPresentationContractTest.php` | IMPLEMENTED / targeted validation PASS |

- The `ไปยังงานปัจจุบัน` link has been removed from the NCR detail page to reduce duplicate navigation. Current Action, owner, role, and next-action guidance remain visible as text.
- Routes, permissions, scroll behavior used by other workflow forms, and workflow state logic remain unchanged.

### NCR-UX-004 - Initial Review Current-Stage Card Redesign

| Task | Priority | Domain | Locked files | Status |
|---|---:|---|---|---|
| NCR-UX-004 | 1 | UX / accessibility | `resources/views/ncr/show.blade.php`, `resources/css/app.css`, `tests/Feature/NcrPresentationContractTest.php` | IMPLEMENTED / static + regression PASS |

- Rebuilt the Initial Review presentation as one current-stage card with a compact header, accessible description, clear field grouping, preserved I/R/V/S guidance, and a 48px submit target.
- Removed only the duplicate presentation summary; all Initial Review input names, validation conditions, and endpoint behavior remain unchanged.
- Presentation tests = 8 passed; full regression = 137 passed; view cache and production asset compilation passed.
## NCR-AUTH-004 — Corrective Action Owner Visibility

- **Priority:** 4
- **Area:** NCR authorization / resource visibility
- **Status:** COMPLETED
- **Requirement:** ผู้เป็น `owner_user_id` หรือ assignee ของ Corrective Action ต้องมองเห็น NCR ที่มี Action ของตนเอง
- **Change:** เพิ่ม direct action-owner condition ใน `app/Services/Ncr/NcrVisibilityService.php`
- **Regression test:** `tests/Feature/NcrResourceAuthorizationTest.php`
- **Evidence:** `php artisan test --filter=NcrResourceAuthorizationTest` — PASS, 5 tests
- **Boundary:** ไม่ได้ให้สิทธิ์กับผู้ใช้ที่ไม่เกี่ยวข้อง และไม่ได้เปลี่ยน role/permission, workflow state หรือข้อมูล NCR
- **Follow-up:** approval/state-transition regression tests ที่เหลือยังต้องแก้และตรวจแยกก่อนประกาศ NCR flow alignment PASS

<!-- END SOURCE: .codex/work-queue.md -->

---

<a id="source-10"></a>

## Source 10: .codex/progress.md

<!-- BEGIN SOURCE: .codex/progress.md -->
# Supervisor Progress

## Documentation refresh — 2026-09-17

- Updated all six .codex documents against current workflow/controller/config/seeder source and test definitions.
- Replaced obsolete claims that INITIAL_REVIEW is never persisted, CA approval is absent, and dedicated approval roles/permissions are missing.
- Recorded CA cycles and immutable plan snapshots, destruction rejection returning to proposal revision, and the controller permission boundary.
- Kept QA closure without Manager approval as intentional current behavior; legacy sign-off meaning remains a business question.
- Separated historical queue, locks, test counts, and runtime blockers from current source findings.
- Canonical visibility service path: app/Services/NcrVisibilityService.php (older app/Services/Ncr/NcrVisibilityService.php references below are historical path errors).
- Validation for this refresh: source/document cross-check only; automated tests, build, browser, external database, and live permission assignments NOT RUN / NOT VERIFIED.
- Only documentation was changed; no workflow, database, user credentials, or permissions were modified.

## Historical run and follow-ups

All remaining entries describe earlier sessions. PASS counts, current-state language, locks, and environment blockers below are historical evidence, not revalidated results for this refresh.

### Original run

- Role: MAIN SUPERVISOR
- Business source read completely: `NCR-Online-Flow.md` — PASS
- Supervisor rules read completely: `LARAVEL-NCR-MAIN-SUPERVISOR.md` — PASS
- Repository root verified: `VertexPL/` — PASS
- Technical stack verified: Laravel 8.83.29, Composer PHP platform 8.1.12, MySQL config, Blade/Tailwind/Alpine/Mix, Spatie, Sanctum — PASS
- Existing NCR implementation inspected across routes, controllers, requests, services, models, migrations, views, events/listeners, seeders, and tests — PASS
- Destructive DB commands: none
- Git commit/push/reset: none

## Completed Tasks

### DISC-001 — Repository and Stack Discovery

- Related GAP/FLOW: all; foundation for NCR-GAP-001..010 and NCR-FLOW-01..20
- Agent: MAIN SUPERVISOR
- Files changed: `.codex/project-map.md`
- Problem: repository structure and actual stack needed verification before delegation.
- Root cause: starter repository includes a large uncommitted NCR implementation beyond the original clean commit.
- Fix/action: mapped Laravel entry points, technical stack, NCR layers, generated paths, risks, and validation baseline.
- Validation: `php artisan --version` PASS; `php artisan route:list` PASS; file/route/source inspection PASS.
- Result: PASS

### DISC-002 — NCR Flow Extraction

- Related GAP/FLOW: NCR-GAP-001..010, NCR-FLOW-01..20
- Agent: MAIN SUPERVISOR
- Files changed: `.codex/ncr-gap-analysis.md`, `.codex/ncr-flow-validation.md`
- Problem: authoritative actors, statuses, decisions, loops, and ambiguities needed explicit extraction.
- Root cause: current code and older repository documents disagree in several areas.
- Fix/action: read `NCR-Online-Flow.md` completely and recorded actor/status/transition/notification ambiguity without inventing business rules.
- Validation: document length/content read; current source traced against every required transition.
- Result: PASS

### DISC-003 — Queue and Ownership Initialization

- Related GAP/FLOW: NCR-GAP-001..010
- Agent: MAIN SUPERVISOR
- Files changed: `.codex/work-queue.md`, `.codex/file-ownership.md`, `.codex/progress.md`
- Problem: work must be prioritized and non-overlapping before workers edit code.
- Fix/action: queued security first, marked ambiguity-dependent tasks BLOCKED, and locked central/shared paths.
- Validation: ownership ledger has no overlapping active worker scopes.
- Result: PASS

## Worker Batches

### Batch 1 — Security/Auth baseline

- Planned worker: Security/Auth Worker
- Locked files: `app/Providers/AuthServiceProvider.php`, `app/Services/NcrVisibilityService.php`, `tests/Feature/NcrAuthorizationTest.php`
- Scope: remove production NCR authorization/visibility bypass and add isolated regression tests.
- Agent: Franklin
- Files changed: `app/Providers/AuthServiceProvider.php`, `app/Services/NcrVisibilityService.php`, `tests/Feature/NcrAuthorizationTest.php`
- Root cause: production Gate bypass granted all `ncr.*` abilities; visibility filtering returned an unscoped query outside tests.
- Fix: removed blanket NCR Gate bypass, retained Super Admin bypass, and applied visibility scope in every environment.
- Worker validation: PHP lint, 2 authorization tests, NCR/auth targeted suite (44 tests / 236 assertions), NCR route list, Composer validation.
- Supervisor validation: `php artisan test --testsuite=Feature --filter="NcrAuthorizationTest|Ncr(Phase|Field)"` — 42 tests passed; `php artisan route:list` and `git diff --check` reviewed.
- Status: COMPLETED; ownership released.

## Batch 4 — Unambiguous S Rejection Path and UI Presentation

- `NCR-BE-003`: Backend Worker owns only `NcrWorkflowService.php` and a new destruction rejection test; target is `PENDING_DESTRUCTION_APPROVAL` rejection → `ACTION_IN_PROGRESS`, preserving approved disposition and returning work to the responsible department. Status ACTIVE.
- `NCR-UI-003`: Frontend Worker owns only `config/ncr.php` and selected NCR Blade screens; target is status labels/raw rendering/canonical tracker/reporter form separation. It must not change Corrective Action approval, closure approval, `NEED_MORE_TIME`, or actor mapping. Status ACTIVE.

## Read-only Worker Findings — Batch 1

- Explorer and Backend Analyst completed read-only findings; no file writes were authorized for them.
- Frontend Analyst identified UI mismatches: reporter form exposes Initial Disposition fields, status labels omit `INITIAL_REVIEW`/destruction state, several screens show raw status, the tracker collapses canonical states, unsupported `OTHER` manager decision is visible, destruction reject text/route conflicts with Flow, and Plant Manager closure approval is presented although the Flow says QA closes.
- Frontend Analyst also identified a possible Tailwind purge risk from dynamic dashboard classes; this needs build evidence before changing source.
- Corrective Action approval, actor mappings, `NEED_MORE_TIME`, and `แจ้งเปิด NCR` remain blocked business clarifications.
- Backend Analyst additionally confirmed an unambiguous runtime defect: `NcrMasterData::usageCount()` references missing `ncr_items.unit_id`; it was fixed under isolated `NCR-DB-001`.
- Backend Analyst also identified a separate direct-resource authorization risk; it was fixed as `NCR-AUTH-003` with an explicit controller/test lock and no overlap with the DB worker.

## Batch 2 — Isolated Database/Eloquent Repair

- Task: `NCR-DB-001`
- Agent: DB Worker
- Locked files: `app/Models/NcrMasterData.php`, `tests/Feature/NcrMasterDataUsageTest.php`
- Scope: align Unit usage counting with actual schema and add regression coverage; no business-flow changes and no migrations unless evidence requires them.
- Agent: Bohr
- Files changed: `app/Models/NcrMasterData.php`, `tests/Feature/NcrMasterDataUsageTest.php`
- Root cause: `usageCount()` queried nonexistent `ncr_items.unit_id`; Unit is stored as a snapshot string.
- Fix: removed the invalid Unit table reference; no migration added.
- Worker validation: `NcrMasterDataUsageTest` 1 passed; `NcrPhaseOneTest` 5 passed; PHP syntax passed.
- Supervisor validation: same targeted tests 6 passed; diff/source review completed.
- Status: COMPLETED; ownership released.

## Batch 3 — Direct NCR Resource Authorization

- Task: `NCR-AUTH-003`
- Agent: Security/Auth Worker
- Locked files: `app/Http/Controllers/NcrReportController.php`, `tests/Feature/NcrResourceAuthorizationTest.php`
- Files changed: `app/Http/Controllers/NcrReportController.php`, `tests/Feature/NcrResourceAuthorizationTest.php`
- Root cause: edit and attachment download methods did not consistently enforce the existing NCR visibility scope outside the test-only draft guard.
- Fix: added `assertVisible()` using `NcrVisibilityService::canView()` to edit, report attachment download, and corrective-action attachment download.
- Worker validation: resource authorization 4 tests; NCR authorization 2 tests/5 assertions; NCR Phase 2/4/5 suites passed; PHP syntax and NCR route list passed.
- Supervisor validation: `php artisan test --testsuite=Feature --filter="NcrResourceAuthorizationTest|NcrAuthorizationTest|NcrPhase(Two|Four|Five)Test"` — 31 tests passed.
- Status: COMPLETED; ownership released.
- Scope: enforce existing `NcrVisibilityService`/ownership rules for edit and report/action attachment downloads; do not alter workflow status semantics.
- Status: COMPLETED; ownership released.

## Batch 4 — Backend completion and frontend rework

- `NCR-BE-003` completed by Locke. `SCRAP` destruction rejection now transitions from `PENDING_DESTRUCTION_APPROVAL` to canonical `ACTION_IN_PROGRESS`, assigns the responsible department, preserves approved disposition/due date, and retains audit/history/concurrency handling. Focused, Phase Three, and Phase Four validation passed (15 tests supervisor run).
- `NCR-UI-003` was delegated to Jason with a disjoint presentation-only scope. The worker inspected the files but stopped before applying changes, so MAIN SUPERVISOR completed the bounded repair: status labels/raw rendering, canonical tracker, and reporter form separation. Blocked business semantics remain untouched.

## Queue Continuation — NCR-TEST-002

- A new isolated test path `tests/Feature/NcrPresentationContractTest.php` was locked for Planck / Test Worker. It covers only the completed presentation contract and did not modify existing tests or production files.
- Planck delivered 3 presentation contract tests / 74 assertions. Supervisor review and focused rerun passed; ownership released. NCR-TEST-002 is COMPLETED.

## Queue Continuation — NCR-TEST-003

- `tests/Feature/NcrFlowBoundaryTest.php` was selected as the next independent test scope and locked before assignment.

## Queue Continuation — NCR-TEST-003

- Galileo added only `tests/Feature/NcrFlowBoundaryTest.php` under its lock: direct Initial Review and disposition submission attempts from `DRAFT` return `409` and leave status/version/workflow records unchanged.
- Supervisor review, focused rerun, and PHP lint passed (2 tests). Ownership released; NCR-TEST-003 is COMPLETED.

## Final Integration Validation

- Targeted NCR suite after all selected work: `php artisan test --testsuite=Feature --filter="Ncr"` — 55 passed.
- Full repository suite: `php artisan test` — 132 passed.
- PHP lint across app/routes/config/database/tests: 164 files, 0 errors.
- `composer analyse`: PASS, no PHPStan errors.
- `composer validate --no-check-publish`: PASS with existing warning that `spatie/laravel-permission` uses an exact version constraint.
- `php artisan route:list`: PASS.
- `git diff --check` for changed NCR/docs scopes: PASS. Full repository output still reports pre-existing trailing whitespace in `resources/views/layouts/navigation.blade.php`.
- MySQL migration status: blocked by sandbox access to external host; no destructive command attempted.
- NCR-INTEG-001: COMPLETED. Remaining flow gaps are documented as blocked business-rule clarifications, not silently changed.

## New High-Priority Task — NCR-UX-001

- Source: user-provided UX/UI improvement specification based on `.codex/ncr-flow-validation.md`; `NCR-Online-Flow.md` remains the business-process source of truth.
- Objective: move NCR UX/UI from functional to production-level while preserving business flow, authorization, status transitions, database behavior, and backend rules.
- Scope candidates: NCR Blade screens, `resources/js/app.js`, and `resources/css/app.css`. Shared layouts/global assets require explicit MAIN SUPERVISOR approval.
- Required sequence: UI discovery → exact file locks → NCR FRONTEND WORKER implementation → MAIN SUPERVISOR review → independent SYSTEM TESTER validation → integration/regression validation.
- Acceptance gate: no completion until current action/owner/next action clarity, responsive desktop/tablet/mobile behavior, browser checks, and independent System Tester `PASS` evidence are recorded.
- NCR FRONTEND WORKER Kuhn was assigned after discovery and exact ownership locks were recorded. Kuhn delivered only the locked JS/CSS portion, then stopped before Blade implementation; no shared layouts/config/backend files were touched.
- MAIN SUPERVISOR completed bounded presentation rework: current-action role cue, mobile/desktop task hierarchy, My Tasks priority/task/role/owner/due cues, and the missing `VERIFIED` action label. Workflow, authorization, transition, schema, and backend business behavior were not changed.
- Independent SYSTEM TESTER result: REWORK. The tester confirmed desktop runtime findings for raw `VERIFIED`, under-specified My Tasks, and missing responsible-role cue; tablet/mobile evidence was unavailable.
- Follow-up browser request to `/my-tasks` was blocked by the configured external MySQL connection (`SQLSTATE[HY000] [2002]`), so a fresh browser PASS cannot yet be claimed. Existing cached `/ncr/1` desktop evidence remains informational only.
- Supervisor validation after rework: full suite 132 passed; targeted NCR suite 55 passed; Composer analysis PASS; route list PASS; PHP lint for all 9 NCR Blade views PASS; production Mix build PASS with existing webpack warnings; JS syntax PASS.
- Status: REWORK / ENVIRONMENT_VALIDATION BLOCKED; keep NCR-UX-001 active until an independent tester can obtain fresh desktop/tablet/mobile evidence and return PASS.

## New Controlled Redesign — NCR-UX-001-R1

- Source: user-provided `NCR-UX-001-R1 — Controlled UX/UI Redesign` specification; the attachment ends mid-sentence at acceptance item 10, so the complete available text plus `NCR-Online-Flow.md` and Supervisor rules are being used.
- Objective: materially redesign NCR as a task-oriented workflow workspace, not merely restyle it, while preserving the existing NCR Flow, canonical statuses, transitions, authorization, permissions, backend rules, and database behavior.
- Discovery: current module consists of 9 NCR Blade views plus shared `resources/js/app.js` and `resources/css/app.css`; Laravel Mix/Tailwind compiles assets to `public/`. Shared layouts and backend/controller files remain outside the worker scope.
- Ownership: all exact NCR Blade/JS/CSS paths are locked to one `NCR FRONTEND WORKER`; no overlapping write assignment exists. `config/ncr.php`, controllers, services, routes, migrations, and shared layouts remain MAIN SUPERVISOR-owned.
- Required redesign areas: current-action workspace, role/state-aware presentation, separated workflow sections, progressive disclosure, complete 13-state tracker with compact mobile view, action hierarchy, dashboard/My Tasks prioritization using existing data only, Thai terminology clarity, and desktop/tablet/mobile transformations.
- NCR FRONTEND WORKER Singer delivered the redesign across the 9 locked NCR Blade views plus the locked JS/CSS assets. Supervisor review confirmed the changes stayed within scope, preserved form actions/field names/CSRF/version guards, and corrected the returned-disposition current-action target.
- Supervisor added mobile data labels to the QA follow-up table and fixed a dashboard authorization regression introduced by the new header copy; no workflow, authorization, schema, controller, service, route, or business rule was changed.
- Validation after the fixes: full repository suite `php artisan test` = 132 passed; targeted NCR suite = 55 passed; NavigationSecurityTest = 7 passed; all 9 NCR Blade views linted successfully; `node --check resources/js/app.js` passed; production Mix build passed with existing webpack child-compilation warnings.
- Status: READY_FOR_INDEPENDENT_TEST; fresh browser evidence across desktop/tablet/mobile and runtime availability remain required before PASS/COMPLETED.
- First independent R1 test returned REWORK: the closed detail page showed `VERIFIED` alongside the generic `ยังไม่พร้อมส่งตรวจ` readiness badge; current-owner names remain limited by the existing view data contract; tablet/mobile and full interaction evidence were incomplete.
- Supervisor corrected the closed-action presentation to show `ตรวจสอบแล้ว` for persisted `VERIFIED` actions, without changing action status or workflow behavior. NCR and navigation regression suites remain green; an independent re-test is pending.
- Independent re-test (Ramanujan) verified fresh Dashboard, NCR List, My Tasks, `ACTION_IN_PROGRESS`, `CLOSED`, and Create Form runtime pages. A fresh read-only check of `/ncr/1` confirms `ตรวจสอบแล้ว`, `100% ตรวจสอบแล้ว`, and no `ยังไม่พร้อมส่งตรวจ` contradiction.
- Final R1 tester decision: `REWORK / ENVIRONMENT_VALIDATION BLOCKED`. The available browser cannot resize to tablet/mobile viewports, so those acceptance items and full live interaction execution remain unverified. The generic owner cue is retained as an honest limitation of the existing view data contract; no backend change is authorized by R1.
- R1 remains open in the queue; it is not marked PASS/COMPLETED.

## Follow-up UX Detail — Create Action Disclosure

- User clarified that the requested `+` behavior applies to the `สร้าง Action` card, not existing Action records.
- Reverted the unintended Action-record collapse and implemented a native `<details>/<summary>` disclosure around the Create Action form in `resources/views/ncr/corrective-actions.blade.php`.
- The Create Action card is collapsed by default, opens with the `+` affordance, and automatically reopens after validation errors for the `new` form. Existing POST route, fields, CSRF, version guard, and workflow behavior are unchanged.
- Runtime check on `/ncr/11`: card initially reported `open: false`; after clicking `สร้าง Action ใหม่`, it reported `open: true` and exposed the existing form action `/ncr/11/corrective-actions`.
- Validation after the change: NCR suite 55 passed; Blade lint passed; JS syntax passed; scoped `git diff --check` passed; Mix compiled successfully with the existing 6 child-compilation warnings.

## Follow-up UX Detail — Inline Edit Action

- User clarified that the existing Action display and edit experience should be one card/form context with an edit icon.
- The existing Action card now keeps its display data and edit disclosure together; the edit trigger includes an inline pencil SVG icon with an accessible text label. The existing `ncr.corrective-action-form` partial remains the single edit/create field layout, so field names, validation, CSRF, version guard, and POST/PUT endpoints are unchanged.
- Validation after this change: NCR suite 55 passed; Blade lint passed; JS syntax passed; scoped `git diff --check` passed; Mix compiled successfully with the existing 6 child-compilation warnings.

## Follow-up UX Detail — Remove Duplicate Corrective Action Submit

- User confirmed the two `ส่งตรวจ Corrective Action` buttons were duplicate actions: both posted to `ncr.corrective-actions.submit` with the same `version_no` under `ACTION_IN_PROGRESS`.
- Removed the lower duplicate button and its hidden submit form. The single header action remains the authoritative submit control; Create Action retains only `สร้าง Action`.
- Validation: NCR suite 55 passed; NavigationSecurityTest 7 passed; Blade lint passed; scoped diff check passed. No route, backend, status, or workflow change was made.

## Follow-up UX Detail — Reduce Form Duplication

- Reviewed repeated NCR/action fields against `NcrReport`, `NcrCorrectiveAction`, `SaveNcrReportRequest`, and `SaveCorrectiveActionRequest` before changing presentation.
- Removed the repeated current-status value from the Current Action grid; the authoritative status remains in the page header and responsive workflow tracker.
- Removed the inner `Action record` heading from the shared corrective-action form partial. The Create Action disclosure and each existing Action card now provide the single visible context heading, while the shared partial remains the single create/edit field layout.
- Preserved fields with distinct business meaning: overall `problem_description` remains separate from item-level `items.*.problem_description`; Initial Review and Disposition Revision keep their own responsible-department inputs because they create/revise separate disposition records; action display remains separate from its collapsed edit form.
- Added concise field guidance to distinguish NCR-level problem context from item-level detail; no field name, request rule, route, controller, workflow, status, permission, or database behavior changed.
- Status: IMPLEMENTED / supervisor validation pending.
- Supervisor validation: `php artisan test --testsuite=Feature --filter="Ncr"` = 55 passed; `composer analyse` = PASS; `php artisan view:cache` = PASS; PHP lint for all 9 NCR Blade views = PASS; `node --check resources/js/app.js` = PASS; scoped `git diff --check` = PASS; `npm.cmd run production` compiled successfully with the existing 6 webpack child-compilation warnings (the process remains open in this environment after compilation and was stopped).
- Browser reload verification is `ENVIRONMENT_VALIDATION / BLOCKED` because the local app currently cannot authenticate/read the configured external MySQL connection (`SQLSTATE[HY000] [2002]`); no side-effecting form action was attempted.
- Final regression after the new contract test: full repository suite `php artisan test --no-coverage` = 133 passed; `composer analyse` = PASS.

## NCR-UX-002 — Compact `/ncr/create` Redesign

- Read the user-provided task and applied the mandatory `modern-web-guidance` search/retrieve flow for compact, responsive, accessible forms.
- Inspected the actual create/edit Blade form, `SaveNcrReportRequest`, `NcrReportController`, item repeater, attachment input, and existing CSS before editing.
- Changed only presentation: reduced page/form/section spacing, compact section headers, denser related-field grids, compact product-item cards, and a tighter action bar. Long descriptions and attachments remain readable and full-width where appropriate.
- Preserved all existing field names, required markers, `old()`/edit values, CSRF/method/version guards, Alpine item behavior, duplicate-submit protection, routes, and backend contracts.
- No worker was spawned because the affected Blade/CSS paths were already locked to MAIN SUPERVISOR; no overlapping write occurred.
- Static validation so far: Blade lint PASS; `php artisan view:cache` PASS. Targeted NCR tests, full regression, asset build, and independent browser responsive evidence remain pending.
- Final static/integration validation: targeted NCR suite = 57 passed; full repository suite = 134 passed; `composer analyse` = PASS; `php artisan route:list --path=ncr` = PASS; `php artisan view:cache` = PASS; Blade lint and JS syntax checks = PASS; production Mix compile completed and refreshed `public/` assets.
- Browser read-only evidence: `/ncr/create` loaded successfully in Chrome at 1920px viewport; compact two-column Context/Classification layout, compact Reference/Product sections, one data form plus the global logout form, and no horizontal overflow were observed. No submit or other side-effecting action was performed.
- Responsive browser viewport resize is unavailable in the connected Chrome automation surface; mobile/tablet behavior is therefore supported by the responsive CSS breakpoints and static layout review but remains `ENVIRONMENT_VALIDATION / PENDING` for independent device evidence.

## NCR-UX-003 — QA Follow-up Workspace Redesign

- User supplied a QA Follow-up screen reference and requested a new design. The current `qa-followup.blade.php` was reviewed before editing, including all QA follow-up, closure, return, history, field, route, and Alpine behavior.
- Redesigned the `QA_VERIFIED` presentation into a responsive workspace: primary follow-up form on the left, QA Decision panel on the right at desktop, and one-column stacking on tablet/mobile. Existing history stays below the active work area.
- Added accessible decision-region labeling with `aria-labelledby`, clear action hierarchy, compact responsive CSS, and focused styling for conditional return-reason feedback.
- Preserved all existing endpoints, field names, validation, CSRF/version guards, confirmation dialogs, status/permission behavior, and business semantics. No business rule was invented.
- Validation: targeted NCR suite = 58 passed; Blade lint for QA view and presentation test = PASS; `php artisan view:cache` = PASS; JS syntax = PASS; production Mix compile = PASS with existing 6 webpack child-compilation warnings.
- Browser evidence: fresh Chrome `/ncr/11` (QA_VERIFIED) read-only inspection showed the new two-region workspace, clear green/red decisions, and follow-up history below. No action was submitted.

## QA Reason Duplication Follow-up

- User identified the overlapping labels `เหตุผลที่ไม่ปิด NCR / ส่งกลับแก้ไขงาน` and `เหตุผลที่ยังไม่สามารถปิด NCR ได้`.
- Verified against `SaveNcrQaFollowupRequest`, `NcrReportController`, and `NcrWorkflowService`: the fields are semantically distinct and cannot be merged safely without changing backend contracts.
- Reduced visible duplicate entry by keeping the primary Follow-up reason in the main form and moving the direct-return reason into a collapsed native disclosure. Updated labels clarify “ผลติดตาม” versus “การส่งกลับแก้ไข”.
- Regression validation: NCR suite = 58 passed; Blade lint and test lint = PASS; view cache = PASS; JS syntax = PASS; Mix compile = PASS with the existing 6 webpack child-compilation warnings. No action was submitted in browser.

## QA Decision Clarity Follow-up

- User feedback confirmed that the two QA decision areas were still confusing when `NEED_MORE_TIME` was selected.
- Clarified the primary instruction, renamed the direct-return eyebrow to `ทางเลือกอื่น`, and added an explicit note that its reason is not required when using the main Follow-up form.
- Kept the ready-for-closure action restricted to the `EFFECTIVE` selection through existing Alpine presentation branching; backend behavior remains unchanged.
- Added presentation contract assertions for the instruction, collapsed-by-default disclosure, and no-duplicate-entry guidance.

## Single QA Narrative Field Clarification — Implemented

- User asked whether รายละเอียดการติดตามผล, รายละเอียดผลติดตามที่ยังไม่ผ่าน / ต้องติดตามต่อ, and เหตุผลการส่งกลับให้ดำเนินการแก้ไข can use one field.
- Code review confirms three distinct meanings/contracts: followup_detail, conditional return_reason, and direct-return reason.
- User clarified that the single non-effective/next-follow-up narrative should also populate the existing return-reason values.
- Implemented UI value reuse with one visible main textarea, a conditional hidden return_reason payload, and a hidden direct-return reason payload.
- No database field, route, permission, status transition, or backend service behavior was changed.

## QA Outcome Action Button

- Added result-based QA actions: EFFECTIVE shows “ปิด NCR”; NOT_EFFECTIVE shows “ไม่ปิด NCR / ส่งกลับให้แก้ไขงาน”.
- The red action submits the existing Follow-up form, preventing duplicate direct-return actions while preserving the original backend transition and audit payloads.
- The direct-return shortcut is no longer rendered; no backend route was removed.

## One NOT_EFFECTIVE Return Action

- Confirmed against the workflow service that both QA return paths reach `RETURNED_FOR_REWORK`, but the main `NOT_EFFECTIVE` action also persists the QA Follow-up and its return reason.
- Removed the separately rendered direct-return shortcut from the QA UI. The only visible return action is now the `NOT_EFFECTIVE` submit button connected to `qa-followup-form`.
- Kept the direct-return backend route unchanged for compatibility; no business flow, permission, validation, status, or database behavior changed.

## QA Effectiveness Dropdown Binding Fix

- Browser DOM/console inspection reproduced the user issue: Alpine failed on the escaped root state (`{&quot;result&quot;:&quot;EFFECTIVE&quot;...}`), producing `Unexpected token '&'`, `result is not defined`, and `followupDetail is not defined`.
- Updated `resources/views/ncr/qa-followup.blade.php` to use a non-escaped Alpine state object and to hydrate the shared narrative state from the existing textarea with `x-ref` / `x-init`.
- Preserved the native select, `effectiveness_result` payload, conditional EFFECTIVE close action, conditional NOT_EFFECTIVE return action, hidden reason reuse, and all existing backend contracts.
- Validation: `php artisan view:cache` PASS; NCR test filter = 58 passed; PHP syntax check for the presentation test PASS.
- Port 8000 currently serves stale pre-fix markup from an existing long-running PHP process. The source fix is ready; restart that process and hard-refresh `/ncr/2` to load the corrected view. A temporary 8001 runtime was stopped after the environment rejected its MySQL socket connection.

## QA Return Validation Alert

- Added a client-side guard to the single `NOT_EFFECTIVE` return button. When `followup_detail` is empty, the native required constraint is checked, submission is prevented, and a SweetAlert asks the QA user to enter `รายละเอียดผลติดตามที่ยังไม่ผ่าน / ต้องติดตามต่อ *` before continuing.
- The invalid textarea receives `aria-invalid`, focus returns to it after the alert, and typing a valid value clears the invalid state. A valid submission remains a native submit to `ncr.qa-followup.store`, preserving the existing reuse into `return_reason` and `RETURNED_FOR_REWORK` transition.
- No backend, route, permission, validation rule, status transition, database, or business-flow behavior was changed.
- Validation: NCR suite = 58 passed; full repository suite = 135 passed; Blade cache = PASS; JS/PHP syntax = PASS; Mix production compile = PASS with existing 6 webpack child-compilation warnings; scoped diff check = PASS.
- Existing port 8000 remains an older runtime instance: its browser asset hash differs from this build. Restart the server from this project directory and hard-refresh before interactive browser acceptance testing.

## NCR Current-Task Link Removal

- Removed the `ไปยังงานปัจจุบัน` navigation link from the NCR detail page for every status to reduce duplicate navigation and prevent users from following a redundant jump action.
- The Current Action, owner, role, and next-action summary remains available; no replacement route or workflow action was introduced.
- No route, permission, controller, status transition, database, or business-flow behavior changed.
- Updated the presentation contract test to verify the link and its target mapping are absent.

## NCR-UX-004 - Initial Review Current-Stage Card Redesign

- Applied the user-provided visual direction to the Initial Review card: one focused current-stage card, compact header, clear form body, grouped complete-review guidance, and a prominent submit action.
- Removed the duplicate standalone Initial Review summary card and preserved its I/R/V/S legend in the card header.
- Added explicit form labelling via `aria-labelledby` / `aria-describedby`, retained all existing field names, required conditions, old values, CSRF/version guards, route, permission, and Alpine branching.
- No backend, database, status transition, or business-flow behavior changed. No worker was spawned because the existing MAIN SUPERVISOR lock covers the affected shared NCR view/CSS/test paths.
- Validation: presentation contract tests = 8 passed; full repository suite = 137 passed; Blade cache = PASS; PHP lint = PASS; production Mix compile = PASS with existing 6 webpack child-compilation warnings; scoped diff check = PASS.
## 2026-09-16 — NCR-AUTH-004 Corrective Action Owner Visibility

- ตรวจพบว่า `NcrVisibilityService` รองรับ action assignee อยู่แล้ว แต่ไม่รวม direct owner จาก `ncr_corrective_actions.owner_user_id`
- อาการ: ผู้เป็นเจ้าของ Corrective Action เปิด NCR ของตนเองแล้วได้รับ `404 Not Found`
- เพิ่ม regression test `test_corrective_action_owner_can_view_assigned_ncr`; test ล้มด้วย `404` ก่อนแก้
- แก้เฉพาะ visibility query ให้รวม NCR ที่มี Corrective Action ซึ่ง `owner_user_id` ตรงกับผู้ใช้ปัจจุบัน
- ผลหลังแก้: `php artisan test --filter=NcrResourceAuthorizationTest` — PASS, 5 tests
- Files changed:
  - `app/Services/Ncr/NcrVisibilityService.php`
  - `tests/Feature/NcrResourceAuthorizationTest.php`
- ไม่ได้เปลี่ยน Laravel business flow, database data, mock users, roles หรือ permissions ในงานนี้
- หมายเหตุ `/ncr/21`: id `21` คือ `NCR-2026-00016`, สถานะ `PENDING_MANAGER_APPROVAL`, Corrective Actions = 0 จึงยังไม่อยู่ภายใต้กติกา Action owner visibility
- **Result:** PASS สำหรับ Action owner visibility เท่านั้น
- **Overall NCR approval flow:** ยังอยู่ระหว่าง rework/validation เนื่องจาก regression tests ของ approval/state transition เดิมยังไม่ผ่านครบ จึงยังไม่ประกาศ flow alignment PASS

<!-- END SOURCE: .codex/progress.md -->

---

<a id="source-11"></a>

## Source 11: .codex/ncr-gap-analysis.md

<!-- BEGIN SOURCE: .codex/ncr-gap-analysis.md -->
# NCR Gap Analysis

## Current assessment — 2026-09-17

This section supersedes earlier discovery findings. Evidence is source inspection of the current working tree and test definitions; tests, browser acceptance, deployed permissions, and database migrations were not executed or verified during this documentation update.

### Implemented behavior

| Area | Current implementation | Evidence |
|---|---|---|
| Initial Review | `startInitialReview()` persists `SUBMITTED → INITIAL_REVIEW`. Complete review creates a draft disposition and retains `INITIAL_REVIEW`; incomplete review returns to correction. | `app/Services/NcrWorkflowService.php`; `tests/Feature/NcrPhaseThreeTest.php`, `NcrReviewPresentationTest.php` |
| Disposition submission | Accepts `INITIAL_REVIEW` or `RETURNED_FOR_DISPOSITION_REVISION`; moves to `PENDING_MANAGER_APPROVAL`. | `submitDisposition()`; `NcrPhaseThreeTest.php` |
| Corrective Action approval | Creating actions retains `DISPOSITION_APPROVED`. Submission creates a plan snapshot and sets cycle/actions to `PENDING_APPROVAL`. Approval links to the current cycle/snapshot; rejection permits revision. | `NcrCorrectiveActionCycle`, `NcrCorrectiveActionPlanSnapshot`, `submitCorrectiveActionsForApproval()`, `correctiveActionDecision()`; `NcrPhaseFourTest.php` |
| Destruction | After CA approval, SCRAP enters `PENDING_DESTRUCTION_APPROVAL`. Approval starts execution; rejection returns to `DISPOSITION_APPROVED` and marks current cycle/actions rejected. | `destructionDecision()`; `NcrDestructionRejectionTest.php` |
| Plan protection | Pending/approved plan changes are restricted; execution updates have separate allowed fields. A datetime-local acknowledgement normalization regression test exists. | `updateCorrectiveAction()`; `NcrPhaseFourTest.php` |
| QA / closure | QA verification and follow-up operate on current-cycle actions. Closing requires an effective follow-up and a nonempty, verified current cycle. Manager approval is intentionally not a prerequisite. | `close()`; `NcrPhaseFiveTest.php` |
| Labels | Report labels include `INITIAL_REVIEW` and `PENDING_DESTRUCTION_APPROVAL`; action labels include pending/approved/rejected states. | `config/ncr.php` |
| Visibility | Canonical implementation path is `app/Services/NcrVisibilityService.php`; coverage includes direct action ownership. | `tests/Feature/NcrResourceAuthorizationTest.php` |

### Actor / authorization mapping

| Actor | Seeded role / permission | Enforcement boundary |
|---|---|---|
| Reporter | NCR Reporter; create/update/submit | Controller permissions and workflow owner/state checks |
| Initial reviewer | NCR Initial Reviewer; `ncr.review`, `ncr.disposition.manage` | Controller permissions; state checks. Reviewer identity as manager of the reporting department remains a separate rule question. |
| Disposition approver | Plant Manager; `ncr.disposition.approve` | Controller permission. Mock Deputy MD holds both Plant Manager and Deputy Managing Director roles. |
| Corrective Action approver | Head of the responsible department (`DEPARTMENT_HEAD`/`ADMIN`) or Administrator / Super Admin | Checked by `User::canApproveCorrectiveActionIn()`; workflow validates cycle/state/snapshot. The `Deputy Managing Director` role has no approval permission. |
| Destruction approver | Managing Director; `ncr.destruction.approve` | Dedicated controller permission; workflow validates SCRAP, approved cycle, and snapshot. Do not describe the service as independently enforcing a Managing-Director role check. |
| Responsible department | Responsible Department; `ncr.action.manage` | Controller permission plus workflow department checks |
| QA | QA; `ncr.action.verify`, `ncr.qa.followup`, `ncr.close` | Controller permissions plus workflow state/current-cycle checks |

Role definitions are in `database/seeders/NcrFoundationSeeder.php`; mock identity mapping is in `NcrMockupSeeder.php`. Source definitions do not prove which permissions are installed in a running database. The 2026-09-16 clarification identifies Plant Manager and Deputy Managing Director as the same mock actor; the old “missing role” and actor-identity blockers are superseded.

### Remaining questions and validation work

| Item | Current assessment | Next step |
|---|---|---|
| Disposition revision transition | `reviseDisposition()` creates a draft revision but retains `RETURNED_FOR_DISPOSITION_REVISION`; submit proceeds directly to manager approval. The Flow describes re-entering Initial Review. | Confirm the intended mapping before changing transitions. |
| Submit / review actor | Reporter-owner submission exists; review permission does not by itself establish management of the reporting department. | Clarify the business identity requirement. |
| Manager closure decision | Existing approval/sign-off path is not a gate on QA closure. Absence of that gate is not a confirmed defect. | Clarify its business meaning; preserve QA closure until an explicit requirement changes it. |
| `แจ้งเปิด NCR` | Recipient, trigger, and blocking/status effects remain unclear in the Flow. | Business clarification |
| Runtime acceptance | Historical browser/device and environment blockers are not rechecked in this update. | Fresh environment and desktop/tablet/mobile validation |
| Regression evidence | Tests exist for review, CA cycles/snapshots, rejection/resubmission, destruction, plan protection, and visibility. | Run the relevant suite before declaring current PASS/FAIL. |

Historical counts such as 55, 132, and 137 passing tests refer to earlier runs, not this working tree's current validation result.

## Historical UX notes — not current acceptance results

The following notes preserve earlier implementation history. Later dated/current assessments above take precedence; old “current”, “blocked”, and PASS statements below describe their original work sessions only.

## NCR-UX-002 Create-Form Gap

- The create/edit form used a large page gap, repeated card framing, and generous nested padding around otherwise related fields. This increased scrolling and made the required problem/evidence inputs compete with metadata.
- The underlying field set was reviewed against `SaveNcrReportRequest`, `NcrReportController`, item normalization, and the `ncr_reports`/`ncr_items` mapping before presentation changes.
- `problem_description` and `items.*.problem_description` remain separate because they describe NCR-level context versus item-level detail. No semantically distinct field was removed or merged.
- The fix is presentation-only: compact section headers, denser related-field grids, compact item cards, and a shorter action area. Mobile remains one-column and long text/evidence remain readable full-width.

## NCR-UX-003 QA Follow-up Gap

- The QA Follow-up stage previously stacked the follow-up form and both decision forms as equally wide vertical blocks, increasing scroll distance and weakening the distinction between recording evidence and choosing the next workflow action.
- The new presentation makes the follow-up form the primary work area and groups the existing QA decision actions in a separate decision region. Existing follow-up history remains below both areas.
- The green ready-for-closure action and red return-for-rework action retain their existing meaning and confirmation behavior; color is paired with visible action text and separate panel treatment.

## QA Reason Entry Duplication Review

- The two reason inputs are not safe to merge at the data layer: `return_reason` is persisted with a QA follow-up record and is required by `SaveNcrQaFollowupRequest` for non-effective/needs-more-time results; `reason` is validated by `returnForReworkFromQa()` for the direct status transition.
- To reduce repeated entry without changing semantics, the direct return form is hidden behind an explicit native disclosure. Users see one reason field for the selected primary follow-up path and only reveal the second field when choosing the separate direct-return path.

## Single QA Narrative Field — Clarified by User

- followup_detail is the required observation/result narrative for ncr.qa-followup.store.
- return_reason is a separate conditional reason stored with the follow-up record for NOT_EFFECTIVE or NEED_MORE_TIME.
- reason is the required explanation for the separate direct ncr.qa-followup.return transition.
- User clarified the intended UX: enter the non-effective/next-follow-up narrative once, reuse it for the existing return-reason payload, and keep the direct-return reason prefilled but editable.
- This is implemented as value reuse at the UI boundary. The distinct database fields and endpoints remain intact for audit and workflow compatibility.

## QA Outcome Action Clarity Review

- The QA action area previously exposed a closure action and a separate direct-return action at the same time, even when the selected result was NOT_EFFECTIVE.
- The action area now branches on effectiveness_result: EFFECTIVE exposes “ปิด NCR”; NOT_EFFECTIVE exposes “ไม่ปิด NCR / ส่งกลับให้แก้ไขงาน” as the single primary submit action.
- The NOT_EFFECTIVE action submits the existing Follow-up form, so the followup_detail and reused return_reason are recorded together. The direct shortcut is hidden for that selection to avoid duplicate actions.

## One NOT_EFFECTIVE Action Clarification

- Both existing QA return paths reach `RETURNED_FOR_REWORK`, but only the `NOT_EFFECTIVE` Follow-up action records the QA Follow-up observation before returning the NCR.
- The separate direct-return shortcut is therefore no longer rendered in the QA UI. This removes duplicate visible actions without merging or deleting backend contracts.

## QA Decision Clarity Review

- The screenshot exposed a sequencing problem: the user could select `NEED_MORE_TIME` while still seeing the closure-ready action and a second direct-return reason field.
- The primary instruction now explicitly says to complete and save the left-side Follow-up form first. The direct-return form is labeled as an alternative and remains collapsed by default.
- The ready-for-closure action is conditionally shown only for `EFFECTIVE`; `NOT_EFFECTIVE` and `NEED_MORE_TIME` display outcome guidance in the primary form instead.
- This is a presentation clarification only. The two reason fields remain semantically distinct and are not merged.

## QA Effectiveness Dropdown Binding Gap

- Browser console reproduced the current defect: the Alpine root state rendered as HTML-escaped JSON (`{&quot;result&quot;:...}`), so Alpine raised `Unexpected token '&'` and all `result`/`followupDetail` bindings failed.
- The native select and its `effectiveness_result` contract are present; the defect is presentation-state initialization, not a missing option or backend workflow rule.
- Source fix uses a plain Alpine state object and hydrates the shared narrative from the existing textarea. Port 8000 still needs a process restart/hard refresh to replace its stale compiled view.
## Action Owner Visibility — 2026-09-16

- **Requirement:** ผู้ใช้ที่เป็นเจ้าของ Corrective Action (`ncr_corrective_actions.owner_user_id`) หรือเป็น assignee ของ Action ต้องมองเห็น NCR ที่เกี่ยวข้องกับตนเอง
- **Current behavior before fix:** ระบบตรวจเฉพาะผู้รับมอบหมายผ่านความสัมพันธ์ `correctiveActions.assignees` แต่ไม่ได้ตรวจ `owner_user_id` ทำให้ Action owner ถูกตอบกลับเป็น `404 Not Found`
- **Expected behavior:** Action owner และ assignee มองเห็น NCR ได้ ส่วนผู้ใช้ที่ไม่เกี่ยวข้องยังคงได้รับ `404`
- **Affected implementation:** `app/Services/Ncr/NcrVisibilityService.php`
- **Severity:** High — ผู้รับผิดชอบ Action ไม่สามารถเข้าถึงงานที่ต้องดำเนินการได้
- **Exact fix:** เพิ่ม visibility condition ผ่าน `correctiveActions.owner_user_id` โดยไม่ขยายสิทธิ์ให้ผู้ใช้ที่ไม่เกี่ยวข้อง
- **Test added:** `test_corrective_action_owner_can_view_assigned_ncr` ใน `tests/Feature/NcrResourceAuthorizationTest.php`
- **Validation:** `php artisan test --filter=NcrResourceAuthorizationTest` — PASS, 5 tests
- **Result:** COMPLETED เฉพาะช่องว่างเรื่อง Action owner visibility
- **NCR `/ncr/21`:** ระเบียน id `21` คือ `NCR-2026-00016`, สถานะ `PENDING_MANAGER_APPROVAL` และยังไม่มี Corrective Action จึงยังไม่เข้าเงื่อนไข Action owner visibility นี้ การมองเห็นยังอิง actor ของขั้นตอนปัจจุบัน
## Actor clarification — Plant Manager and Deputy Managing Director (2026-09-16)

- **Confirmed business rule:** ผู้จัดการโรงงานและรองกรรมการผู้จัดการเป็นบุคคลเดียวกัน
- บัญชี canonical สำหรับ Human/E2E คือ `deputy.managing.director01@mock.vertexpl.local`
- บัญชีนี้ถือทั้ง role `Plant Manager` และ `Deputy Managing Director`
- สิทธิ์ยังแยกตามหน้าที่: `ncr.disposition.approve` สำหรับ Disposition และหัวหน้าแผนกที่รับผิดชอบ (`canApproveCorrectiveActionIn()`) สำหรับ Corrective Action
- ความคลุมเครือเดิมเรื่อง actor ระหว่าง Plant Manager กับ Deputy Managing Director ถูกยกเลิกแล้ว

<!-- END SOURCE: .codex/ncr-gap-analysis.md -->

---

<a id="source-12"></a>

## Source 12: .codex/ncr-flow-validation.md

<!-- BEGIN SOURCE: .codex/ncr-flow-validation.md -->
# NCR Flow Validation Matrix

## Current source review — 2026-09-17

Source: `NCR-Online-Flow.md`, current workflow/controller/seeder code, and test definitions. This matrix supersedes the historical matrix. No tests or browser flows were run in this documentation update. “Implemented” means visible in source, not a fresh PASS. All execution results remain NOT RUN.

| Flow ID | Current behavior / transition | Source assessment / remaining question | Test definition evidence (tests/Feature) |
|---|---|---|---|
| NCR-FLOW-01 | Reporter owner submits DRAFT → SUBMITTED | Implemented; department-manager submit wording still needs clarification | NcrPhaseTwoTest.php |
| NCR-FLOW-02 | Incomplete review from INITIAL_REVIEW → RETURNED_FOR_CORRECTION; separate returnForCorrection accepts SUBMITTED | Implemented; distinguish start-review and review-result operations | NcrPhaseThreeTest.php |
| NCR-FLOW-03 | Edit returned report and resubmit → SUBMITTED | Implemented | NcrPhaseTwoTest.php |
| NCR-FLOW-04 | startInitialReview: SUBMITTED → INITIAL_REVIEW; complete review retains INITIAL_REVIEW and creates draft disposition | Implemented; old “never persists INITIAL_REVIEW” finding resolved in source | NcrPhaseThreeTest.php; NcrReviewPresentationTest.php |
| NCR-FLOW-05 | Submit draft disposition from INITIAL_REVIEW → PENDING_MANAGER_APPROVAL | Implemented | NcrPhaseThreeTest.php |
| NCR-FLOW-06 | Approve disposition → DISPOSITION_APPROVED; create draft CA cycle | Implemented; controller checks ncr.disposition.approve | NcrPhaseThreeTest.php; NcrPhaseFourTest.php |
| NCR-FLOW-07 | Reject disposition → RETURNED_FOR_DISPOSITION_REVISION | Implemented | NcrPhaseThreeTest.php |
| NCR-FLOW-08 | Revise creates draft while retaining revision status; submit goes directly to PENDING_MANAGER_APPROVAL | Flow's explicit re-entry to INITIAL_REVIEW remains a mapping question | NcrPhaseThreeTest.php |
| NCR-FLOW-09 | Create CA proposal while retaining DISPOSITION_APPROVED | Implemented; first create no longer begins execution | NcrPhaseFourTest.php |
| NCR-FLOW-10 | Submit immutable plan snapshot; cycle/actions PENDING_APPROVAL; reject → revision, approve → non-S execution or S destruction approval | Implemented; approver must be the responsible department head (canApproveCorrectiveActionIn) | NcrPhaseFourTest.php |
| NCR-FLOW-11 | Non-S CA approval → ACTION_IN_PROGRESS | Implemented | NcrPhaseFourTest.php |
| NCR-FLOW-12 | Approved S plan → PENDING_DESTRUCTION_APPROVAL; destruction approval → ACTION_IN_PROGRESS | Implemented; controller checks ncr.destruction.approve, seeded for Managing Director | NcrDestructionRejectionTest.php |
| NCR-FLOW-13 | Destruction rejection → DISPOSITION_APPROVED; cycle/actions REJECTED; new submission/decision required | Implemented; old return-to-execution finding superseded | NcrDestructionRejectionTest.php |
| NCR-FLOW-14 | Submit executed current-cycle actions → PENDING_ACTION_VERIFICATION | Implemented with department and readiness checks | NcrPhaseFourTest.php |
| NCR-FLOW-15 | Failed verification → RETURNED_FOR_REWORK | Implemented | NcrPhaseFiveTest.php |
| NCR-FLOW-16 | Rework requires a new approved cycle before execution resumes | Implemented; old direct-resume description superseded | NcrPhaseFiveTest.php |
| NCR-FLOW-17 | Passed verification → QA_VERIFIED | Implemented | NcrPhaseFiveTest.php |
| NCR-FLOW-18 | NOT_EFFECTIVE → RETURNED_FOR_REWORK; NEED_MORE_TIME retains QA_VERIFIED | Implemented; NEED_MORE_TIME business mapping remains a question | NcrPhaseFiveTest.php |
| NCR-FLOW-19 | Ready-for-closure → PENDING_QA_CLOSURE | Implemented; current-cycle readiness guarded | NcrPhaseFiveTest.php |
| NCR-FLOW-20 | QA closes → CLOSED after effective follow-up and nonempty verified current cycle | Manager approval intentionally not required; do not classify its absence as a confirmed defect | NcrPhaseFiveTest.php; NcrFieldPreservationTest.php |

### Evidence boundaries

- Dedicated approval permissions are enforced by controller middleware. Seeded roles assign them separately; this is not evidence of independent role-name checks inside each workflow service method.
- Mock Plant Manager and Deputy Managing Director map to the same account with both roles, as clarified on 2026-09-16.
- Source tests include wrong-state, stale-version, plan-protection, snapshot, authorization, and rollback scenarios; their presence does not establish current execution success.
- Browser acceptance, deployed role assignments, and external database readiness were not checked here.
- See `ncr-gap-analysis.md` for remaining business questions and `work-queue.md` for current follow-up.

## Historical validation and UX evidence

Everything below records previous sessions, not the current test result or current runtime availability. Older present-tense statements are retained as history and are superseded by the dated matrix above.

## Validation Rules

- `PASS` means current backend/UI/tests evidence is coherent with the Flow.
- `PARTIAL` means the main path exists but actor/security/semantic enforcement is incomplete.
- `FAIL` means current behavior contradicts the Flow.
- `BLOCKED_BUSINESS_RULE` means implementation cannot safely be changed without resolving an ambiguity in the source Flow.
- `PENDING_SECURITY` means behavior may be correct in tests but is not yet safe in production.

## Required Revalidation After Repairs

1. Repeat all 20 rows, including direct route/manual POST authorization checks.
2. Add evidence for `INITIAL_REVIEW` and Corrective Action decision once business semantics are resolved.
3. Validate the S path only after the Managing Director role mapping is authorized.
4. Validate QA closure with an actual approval-gating assertion if that rule is confirmed.

## Read-only UI Observations

- `resources/views/ncr/form.blade.php` no longer exposes Initial Disposition fields during reporter create/edit; the fields remain in the Initial Review form.
- `resources/views/ncr/show.blade.php` now renders one step per canonical status and maps the technical destruction sub-state to the action branch; the `OTHER` manager decision remains unchanged pending product/Flow decision.
- List/dashboard/task views now use `config('ncr.status_labels')` and raw codes only as tooltips; labels cover `INITIAL_REVIEW` and `PENDING_DESTRUCTION_APPROVAL`.
- The NCR detail current-action summary now includes the current task, status, due/overdue cue, next action, and responsible role; My Tasks adds priority, task, role, owner cue, and due/overdue presentation without changing the query or workflow.
- `VERIFIED` is now a configured Corrective Action presentation label; persisted action/status behavior is unchanged.
- Closure UI presents Plant Manager approval even though the source Flow says QA proposes and QA closes; do not change until the intended current behavior is resolved.
- Dashboard dynamic Tailwind classes require production build evidence before treating purge behavior as a confirmed defect.
- Independent System Tester returned `REWORK` after desktop inspection; fresh `/my-tasks` validation is currently blocked by the configured external MySQL connection (`SQLSTATE[HY000] [2002]`). Tablet/mobile browser evidence is still outstanding.

## NCR-UX-001-R1 Acceptance Gate

The controlled redesign is accepted only after an independent SYSTEM TESTER has answered these questions with running-application evidence:

1. Can the user identify the current NCR status immediately?
2. Can the user identify what they need to do immediately?
3. Can the user identify who owns the current task?
4. Is the next action obvious?
5. Are unrelated actions visually secondary?
6. Are Initial Review, Disposition, Corrective Action, and QA distinguishable?
7. Is the workflow understandable without scanning 13 equal-priority statuses?
8. Is mobile usable without problematic horizontal scrolling?
9. Is the page substantially clearer than the previous version?
10. Does the redesign preserve the NCR business Flow and backend contracts?

Evidence must cover desktop, tablet, and mobile; multiple NCR states; available roles; forms; SweetAlert2; Alpine.js; validation errors; duplicate-submit prevention; console/network/HTTP failures; and NCR regression. A runtime/database environment failure is recorded as `ENVIRONMENT_VALIDATION / BLOCKED`, not as UX PASS.

## NCR-UX-001-R1 Supervisor Integration Review

- The worker redesign is presentation-only within the locked NCR views and shared JS/CSS assets. Existing form actions, HTTP methods, CSRF tokens, `version_no`, permission gates, Alpine state, SweetAlert confirmation hooks, and workflow status values remain present.
- The detail workspace now foregrounds current action, responsible role, due/overdue cue, next action, and a complete canonical 13-state tracker. Stage sections use progressive disclosure for history and supporting detail; mobile tables use labeled cards where the data contract allows it.
- A dashboard authorization regression caused by visible `NCR` copy outside the permitted navigation context was found by the Supervisor’s regression run and fixed in the dashboard presentation. NavigationSecurityTest now passes.
- Static/integration evidence after the fix: full suite 132 passed; NCR suite 55 passed; NavigationSecurityTest 7 passed; 9 NCR Blade views linted; JS syntax passed; production Mix build passed with existing webpack warnings.
- Current gate: `READY_FOR_INDEPENDENT_TEST`. No UX PASS or task completion is claimed until fresh desktop/tablet/mobile runtime evidence is returned by an independent System Tester.
- First independent test returned `REWORK` because a persisted `VERIFIED` corrective action was paired with the misleading `ยังไม่พร้อมส่งตรวจ` badge on a closed report. Supervisor fixed the presentation to show `ตรวจสอบแล้ว`; the owner-name data-contract limitation and responsive/interaction evidence gaps remain under re-test.
- Independent re-test confirmed a fresh `/ncr/1` render now shows `ตรวจสอบแล้ว` and `100% ตรวจสอบแล้ว`, with no misleading readiness text. It also confirmed the redesigned desktop pages and preserved Flow/backend contracts. Tablet/mobile viewport validation and live form-interaction evidence remain `ENVIRONMENT_VALIDATION / BLOCKED` because the available browser runtime cannot resize and the tester did not submit forms with side effects.
- R1 decision remains `REWORK / ENVIRONMENT_VALIDATION BLOCKED`; the business Flow matrix itself is unchanged.
- Follow-up UI clarification: only the `สร้าง Action` form card is collapsed behind a native `+` disclosure. Existing Action records remain visible; clicking the disclosure reveals the original Create Action form and POST endpoint without changing Flow behavior.

## NCR-UX-001-R1 Form Duplication Review

- The detail page now presents NCR metadata as one read-only summary; the Current Action card no longer repeats the current-status value already visible in the page header/tracker.
- Create Action is the only collapsed create form, and its shared form partial no longer repeats the `Action record` heading. Existing Action records remain visible summaries with the edit form disclosed per record.
- Field-level review confirmed that overall `problem_description` and item-level `items.*.problem_description` are different database fields and business meanings, so both remain. Initial Review `responsible_department_id` and Disposition Revision `responsible_department_id` are separate records/stages and remain distinct. This is a presentation consolidation, not a semantic merge.
- Completed stages remain read-only summaries/history when their status is no longer actionable; editable workflow forms are rendered only for the current permitted state/role.
- No NCR Flow row, status transition, permission gate, request rule, controller/service behavior, route, or database field was changed by this follow-up.

## NCR-UX-002 Flow-Safety Review

- `/ncr/create` still submits to the existing `ncr.store` route with the existing POST method, CSRF token, item array, attachment names, and server-side request validation.
- Edit mode still submits to `ncr.update` with the existing PUT method and `version_no` optimistic-concurrency guard.
- The redesign only changes grouping, spacing, and presentation classes. Initial status, actor ownership, permissions, status transitions, and persistence semantics are unchanged.
- No ambiguity was introduced or resolved. Existing Flow ambiguities remain recorded as `BUSINESS_RULE_CLARIFICATION / BLOCKED`.

## NCR-UX-003 QA Flow-Safety Review

- `ncr.qa-followup.store`, `ncr.qa-followup.ready`, and `ncr.qa-followup.return` remain the only QA Follow-up action endpoints in the redesigned `QA_VERIFIED` view.
- Existing `x-data` effectiveness branching, dynamic `required` behavior for `return_reason`, hidden `version_no`, CSRF protection, and `data-confirm` confirmation attributes remain unchanged.
- The redesign changes only visual grouping and responsive layout. It does not change `EFFECTIVE`, `NOT_EFFECTIVE`, or `NEED_MORE_TIME` semantics, status transitions, permissions, or database behavior.

## QA Reason Duplication Flow-Safety Review

- `return_reason` remains submitted only to `ncr.qa-followup.store`; `reason` remains submitted only to `ncr.qa-followup.return`.
- The direct-return reason is progressively disclosed, not removed, renamed at the payload layer, copied automatically, or merged. This preserves no-JavaScript fallback and the existing server-side validation contracts.

## Single QA Narrative Flow-Safety Review — User Clarification Applied

- The three inputs remain distinct at the contract boundary: followup_detail is sent to ncr.qa-followup.store, return_reason is conditionally required by that request, and reason is sent to ncr.qa-followup.return.
- User explicitly approved reuse of the entered narrative for the existing return-reason values.
- The main form submits followup_detail and, only for non-effective/needs-more-time results, the same current value as return_reason. The direct form submits the same current value as reason if the optional shortcut is used.
- The fields remain separate at the persistence and route boundaries; status transitions, permissions, and endpoint behavior are unchanged.

## QA Outcome Action Flow-Safety Review

- EFFECTIVE continues to use ncr.qa-followup.ready for the existing QA closure handoff; only its visible button label changed to “ปิด NCR”.
- NOT_EFFECTIVE uses the existing ncr.qa-followup.store form through an external submit button, preserving followup creation and the existing QA_FOLLOWUP_FAILED transition.
- The direct ncr.qa-followup.return shortcut is hidden for NOT_EFFECTIVE in the UI, but its route and backend behavior remain unchanged.

## One NOT_EFFECTIVE Action Flow-Safety Review

- The UI now exposes one return action for `NOT_EFFECTIVE`, submitted through `ncr.qa-followup.store`.
- This action persists `followup_detail` and the reused `return_reason`, then transitions the NCR to `RETURNED_FOR_REWORK`, matching the Flow branch “ยังปิดไม่ได้ → ส่งกลับ Rework”.
- The separate `ncr.qa-followup.return` route remains available in backend code but is not rendered as a duplicate UI action. No workflow contract was removed or changed.

## QA Decision Clarity Flow-Safety Review

- The UI now makes the existing sequence explicit: save QA Follow-up through `ncr.qa-followup.store`; only an `EFFECTIVE` selection exposes `ncr.qa-followup.ready`.
- `NOT_EFFECTIVE` and `NEED_MORE_TIME` remain on the existing follow-up submission path with their existing validation and status semantics.
- The direct shortcut remains a separate `ncr.qa-followup.return` form inside a collapsed disclosure. It is not auto-submitted, copied, or merged with `return_reason`.
- No NCR business rule was invented or changed.

## QA Effectiveness Dropdown Binding Flow-Safety Review

- The fix changes only the client-side initialization of `result` and `followupDetail`; the native select still posts `effectiveness_result` with the same `EFFECTIVE` / `NOT_EFFECTIVE` values.
- Conditional actions remain mapped to the existing endpoints: EFFECTIVE to `ncr.qa-followup.ready`, NOT_EFFECTIVE through `ncr.qa-followup.store`.
- No route, request rule, permission, status transition, persistence field, or audit behavior changed.
## Visibility Validation — Corrective Action Ownership (2026-09-16)

| Scenario | Expected backend result | Validation result |
|---|---|---|
| `owner_user_id` ของ Corrective Action เปิด NCR | มองเห็น NCR | PASS |
| ผู้ใช้เป็น assignee ของ Corrective Action | มองเห็น NCR ตามกติกาเดิม | PASS |
| ผู้ใช้ที่ไม่เกี่ยวข้องเปิด NCR โดยตรง | `404 Not Found` เพื่อไม่เปิดเผย resource | PASS |

- Implementation: `NcrVisibilityService` ตรวจทั้ง direct action owner และ action assignees
- Automated evidence: `php artisan test --filter=NcrResourceAuthorizationTest` — 5 tests passed
- Scope: เป็นการตรวจ backend authorization/visibility; ยังไม่ได้ทำ browser E2E ซ้ำสำหรับรายการนี้
- `/ncr/21` ไม่ใช่ตัวอย่างของกติกานี้ในสถานะปัจจุบัน เพราะ NCR ดังกล่าวยังไม่มี Corrective Action
- NCR flow alignment โดยรวมยังไม่เป็น PASS จนกว่าชุด approval/state-transition ที่เหลือจะผ่านทั้งหมด
## Actor mapping clarification (2026-09-16)

| Business actor labels | Canonical account | Roles | Decisions |
|---|---|---|---|
| ผู้จัดการโรงงาน / รองกรรมการผู้จัดการ (บุคคลเดียวกัน) | `deputy.managing.director01@mock.vertexpl.local` | `Plant Manager`, `Deputy Managing Director` | Disposition approve/reject (Corrective Action อนุมัติโดยหัวหน้าแผนกที่รับผิดชอบ) |

- Backend permissions remain distinct so direct-route authorization is enforced independently at each workflow stage.

<!-- END SOURCE: .codex/ncr-flow-validation.md -->

---

<a id="source-13"></a>

## Source 13: .codex/file-ownership.md

<!-- BEGIN SOURCE: .codex/file-ownership.md -->
# File Ownership Ledger

## Ownership review — 2026-09-17

The entries below are historical ownership records, not evidence of currently running agents or active locks. This source/documentation review did not establish live worker ownership; do not infer either an active reservation or permission to overwrite user changes from an old row.

Current update scope: the six Markdown files in .codex only. No application-code ownership was reassigned. Before parallel edits, establish current file ownership and preserve the existing dirty working tree.

Historical service references resolve to app/Services/NcrWorkflowService.php and app/Services/NcrVisibilityService.php in the current tree. RELEASED rows are past events and do not override a later reservation automatically.

## Historical ledger


Ownership states: `LOCKED`, `RELEASED`.

## Active Locks

| File/path | Owning agent | Task | State | Reason |
|---|---|---|---|---|
| `resources/views/ncr/action-verification.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/views/ncr/corrective-action-form.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/views/ncr/corrective-actions.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/views/ncr/dashboard.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; dashboard authorization regression fixed and tester gate pending. |
| `resources/views/ncr/form.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/views/ncr/index.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/views/ncr/qa-followup.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; mobile table labels added and tester gate pending. |
| `resources/views/ncr/show.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; current-action mapping reviewed and tester gate pending. |
| `resources/views/ncr/tasks.blade.php` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; supervisor review/tester gate pending. |
| `resources/js/app.js` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; interaction contract reviewed and tester gate pending. |
| `resources/css/app.css` | MAIN SUPERVISOR | NCR-UX-001-R1 | LOCKED | Worker patch delivered; responsive visual system reviewed and tester gate pending. |

## Reserved / Not Yet Assigned

| File/path | Owning agent | Task | State | Reason |
|---|---|---|---|---|
| `app/Services/NcrWorkflowService.php` | MAIN SUPERVISOR | NCR-BE-001/003/004 | LOCKED | Central transition service; must not be edited concurrently. |
| `app/Http/Controllers/NcrReportController.php` | MAIN SUPERVISOR | NCR-BE/UI | LOCKED | Shared NCR route/controller contract. |
| `routes/web.php` | MAIN SUPERVISOR | NCR-BE/UI/Auth | LOCKED | Shared route table; worker edits require explicit reassignment. |
| `database/seeders/NcrFoundationSeeder.php` | MAIN SUPERVISOR | NCR-AUTH-002 | LOCKED | Actor/permission mapping is ambiguous. |
| `database/seeders/RolePermissionSeeder.php` | MAIN SUPERVISOR | NCR-AUTH-002 | LOCKED | Shared permission catalog; actor mapping is ambiguous. |
| `config/ncr.php` | MAIN SUPERVISOR | NCR-UI-001/B-E | LOCKED | Central status labels and master configuration. |
| `tests/Feature/NcrPhase*.php` | MAIN SUPERVISOR | NCR-TEST-001 | LOCKED | Existing tests are user changes and must not be edited concurrently. |
| `tests/Feature/NcrFieldPreservationTest.php` | MAIN SUPERVISOR | NCR-TEST-001 | LOCKED | Existing user test; preserve and review only. |
| *(none)* | — | — | — | Batch 2 DB files were reviewed and released. |
| *(none)* | — | — | — | Batch 3 resource authorization files were reviewed and released. |

## Released Locks

| File/path | Former owner | Task | State | Release evidence |
|---|---|---|---|---|
| `app/Providers/AuthServiceProvider.php` | Franklin / Security/Auth Worker | NCR-AUTH-001 | RELEASED | Supervisor diff review; PHP lint; authorization regression tests passed. |
| `app/Services/NcrVisibilityService.php` | Franklin / Security/Auth Worker | NCR-AUTH-001 | RELEASED | Supervisor diff review; visibility regression test passed. |
| `tests/Feature/NcrAuthorizationTest.php` | Franklin / Security/Auth Worker | NCR-AUTH-001 | RELEASED | 2 tests / 5 assertions passed. |
| `app/Models/NcrMasterData.php` | Bohr / DB Worker | NCR-DB-001 | RELEASED | Unit reference removed to match snapshot schema; targeted tests passed. |
| `tests/Feature/NcrMasterDataUsageTest.php` | Bohr / DB Worker | NCR-DB-001 | RELEASED | 1 test passed; Phase One suite passed. |
| `app/Http/Controllers/NcrReportController.php` | Kant / Security/Auth Worker | NCR-AUTH-003 | RELEASED | Edit and both attachment download paths now call `NcrVisibilityService`; resource tests passed. |
| `tests/Feature/NcrResourceAuthorizationTest.php` | Kant / Security/Auth Worker | NCR-AUTH-003 | RELEASED | 4 resource authorization tests passed. |
| `app/Services/NcrWorkflowService.php` | Locke / Backend Worker | NCR-BE-003 | RELEASED | SCRAP destruction rejection now returns to ACTION_IN_PROGRESS; focused and Phase 3/4 tests passed. |
| `tests/Feature/NcrDestructionRejectionTest.php` | Locke / Backend Worker | NCR-BE-003 | RELEASED | Focused rejection-loop and stale-version regression test passed. |
| `config/ncr.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Added labels for canonical/technical statuses; UI validation passed. |
| `resources/views/ncr/form.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Removed reporter-side Initial Disposition fields; Initial Review form remains authoritative. |
| `resources/views/ncr/show.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Canonical status tracker and technical destruction mapping reviewed. |
| `resources/views/ncr/index.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Status filter/table render configured labels. |
| `resources/views/ncr/dashboard.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Summary/recent status render configured labels. |
| `resources/views/ncr/tasks.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Task status render configured labels. |
| `tests/Feature/NcrPresentationContractTest.php` | Planck / Test Worker | NCR-TEST-002 | RELEASED | 3 presentation contract tests / 74 assertions passed; no production files changed. |
| `tests/Feature/NcrFlowBoundaryTest.php` | Galileo / Test Worker | NCR-TEST-003 | RELEASED | 2 wrong-state boundary tests passed; no workflow mutation observed. |
| `config/ncr.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Added labels for canonical/technical statuses; UI validation passed. |
| `resources/views/ncr/form.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Removed reporter-side Initial Disposition fields; Initial Review form remains authoritative. |
| `resources/views/ncr/show.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Canonical status tracker and technical destruction mapping reviewed. |
| `resources/views/ncr/index.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Status filter/table render configured labels. |
| `resources/views/ncr/dashboard.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Summary/recent status render configured labels. |
| `resources/views/ncr/tasks.blade.php` | MAIN SUPERVISOR | NCR-UI-003 | RELEASED | Task status render configured labels. |

## Reassigned Locks

| File/path | Owning agent | Task | State | Reason |
|---|---|---|---|---|

## Rules

- A worker may only modify paths listed under its lock.
- New required paths must be reported before editing and added here.
- Generated output (`public/`, `vendor/`, `node_modules/`, storage/framework/logs) is not writable work scope.
- Existing user modifications are preserved; no reset/checkout/commit/push operations.

## NCR-UX-002 Lock Reuse

`NCR-UX-002` reuses the existing MAIN SUPERVISOR locks for `resources/views/ncr/form.blade.php` and `resources/css/app.css` from NCR-UX-001-R1. No additional file was opened and no concurrent worker write was permitted.

`NCR-UX-003` reuses the MAIN SUPERVISOR lock for `resources/views/ncr/qa-followup.blade.php` and `resources/css/app.css`; the existing presentation contract test remains MAIN-owned. No overlapping write occurred.

`NCR-UX-003-NAV-001` reused the existing MAIN SUPERVISOR locks for `resources/views/ncr/show.blade.php` and `tests/Feature/NcrPresentationContractTest.php`; no new lock or concurrent worker assignment was required.

`NCR-UX-004` reused the existing MAIN SUPERVISOR locks for `resources/views/ncr/show.blade.php`, `resources/css/app.css`, and `tests/Feature/NcrPresentationContractTest.php`; no overlapping worker write was permitted.

<!-- END SOURCE: .codex/file-ownership.md -->

---

<a id="source-14"></a>

## Source 14: .codex/project-map.md

<!-- BEGIN SOURCE: .codex/project-map.md -->
# VertexPL Project Map

Updated 2026-09-17 by source inspection. Tests, build, browser acceptance, and deployed database state were not revalidated in this documentation update.

## Repository

- Workspace: `D:/01_Project/VertexPL-Starter`
- Laravel application root: `VertexPL/`
- Git state at discovery: `main` tracks `origin/main`; working tree contains substantial user changes and untracked NCR files. Do not discard or reset them.
- Business process source of truth: `VertexPL/NCR-Online-Flow.md`
- Supervisor rules: `VertexPL/LARAVEL-NCR-MAIN-SUPERVISOR.md`

## Technical Stack

| Area | Repository evidence |
|---|---|
| Framework | Laravel 8.83.29 (`composer.lock`, `php artisan --version`) |
| PHP | Composer requirement `^7.3|^8.0`; Composer platform pinned to `8.1.12` |
| Database | MySQL configured in `.env`; PHPUnit overrides to SQLite in-memory |
| Views | Blade under `resources/views/` |
| CSS/UI | Tailwind CSS 3, `@tailwindcss/forms`, Alpine.js |
| Build | Laravel Mix 6 / Webpack; entry points `resources/js/app.js` and `resources/css/app.css` |
| Authorization | Spatie Laravel Permission 5.11.1 plus Gates/middleware |
| API auth | Laravel Sanctum installed; current NCR routes are web/session routes |
| Uploads | Local filesystem through `NcrFileUploadService` |
| Notifications | Custom `NcrWorkflowActivity` event + `CreateNcrNotification` listener + `ncr_notifications` model/table |
| Audit | `AuditLogger` service and `audit_logs` table |
| Tests | PHPUnit 9.5/Laravel feature tests; `php artisan test` |

## Application Entry Points

- `artisan`, `bootstrap/app.php`
- Web routes: `routes/web.php`
- Auth routes: `routes/auth.php`
- API route: `routes/api.php` (`/api/user` with `auth:sanctum`)
- Global providers: `app/Providers/**`
- Global layout: `resources/views/layouts/app.blade.php`
- Global frontend: `resources/js/app.js`, `resources/css/app.css`

## Authentication / Authorization

- Laravel Breeze-style session authentication.
- `User` implements `MustVerifyEmail`, uses SoftDeletes, Sanctum tokens, and Spatie `HasRoles`.
- NCR permissions are seeded in `RolePermissionSeeder` and `NcrFoundationSeeder`.
- NCR controllers attach permission middleware, while workflow service performs state/ownership/department checks.
- Batch 1 removed the production `Gate::before` bypass for `ncr.*` abilities and enabled NCR visibility filtering in all environments. Batch 3 added visibility checks to direct edit and attachment-download resources.

## NCR Module Map

### Routes / Controllers

- `app/Http/Controllers/NcrReportController.php`: NCR CRUD, submit, review, disposition, corrective action, verification, QA follow-up, closure, downloads.
- `app/Http/Controllers/NcrDashboardController.php`: KPI/dashboard.
- `app/Http/Controllers/NcrTaskController.php`: My Tasks.
- `app/Http/Controllers/NcrMasterDataController.php`: master-data CRUD.
- `app/Http/Controllers/NotificationController.php`: notification center.
- `routes/web.php`: all NCR web endpoints.

### Services

- `NcrWorkflowService`: transactional business operations and transitions.
- `NcrVisibilityService`: report visibility scope.
- `NcrNumberService`: year-based `NCR-YYYY-#####` sequence.
- `NcrFileUploadService`: extension/size validation and local storage.
- `App\Support\NcrWorkspacePresenter`: display state of the NCR detail page (stepper position, Current Action panel, next-action link, stage visibility). Presentation only; no state changes. Tests: `tests/Feature/NcrWorkspacePresenterTest.php`.

### Models / Tables

- Core: `NcrReport`/`ncr_reports`, `NcrItem`/`ncr_items`, `NcrAttachment`/`ncr_attachments`, `NcrStatusHistory`/`ncr_status_history`.
- Review: `NcrInitialReview`, `NcrDisposition`, `NcrApproval`.
- Action: `NcrCorrectiveAction`, `NcrCorrectiveActionCycle`, `NcrCorrectiveActionPlanSnapshot`, assignee pivot, action attachments, progress history. Approvals link to the current cycle and submitted snapshot.
- Verification/closure: `NcrActionVerification`, `NcrQaFollowup`, `NcrClosure`, `NcrFormSignoff`.
- Supporting: departments, master data, document sequences, notifications, settings, audit logs.

### NCR UI

- `resources/views/ncr/form.blade.php`
- `resources/views/ncr/index.blade.php`
- `resources/views/ncr/show.blade.php`
- `resources/views/ncr/corrective-actions.blade.php`
- `resources/views/ncr/action-verification.blade.php`
- `resources/views/ncr/qa-followup.blade.php`
- `resources/views/ncr/dashboard.blade.php`
- `resources/views/ncr/tasks.blade.php`

## Status Storage Strategy

- Persisted as string `ncr_reports.current_status`.
- History is stored in `ncr_status_history`.
- `version_no` provides optimistic concurrency checks; critical operations use transactions and row locks.
- Seeder currently includes canonical statuses plus `PENDING_DESTRUCTION_APPROVAL` and `CANCELLED`.
- `config/ncr.php` labels `INITIAL_REVIEW`, `PENDING_DESTRUCTION_APPROVAL`, and action approval states.
- `startInitialReview()` persists `INITIAL_REVIEW`; completed review retains that status until disposition submission.
- CA submission retains `DISPOSITION_APPROVED` while cycle/actions are `PENDING_APPROVAL`. Approval starts non-S execution or routes SCRAP to destruction approval; rejection permits revision.

## Shared / Core Files

- `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `webpack.mix.js`, `tailwind.config.js`
- `routes/web.php`, `routes/api.php`, `app/Providers/**`, `app/Http/Kernel.php`
- `config/**`, `.env.example`, global layouts/components, `resources/js/app.js`, `resources/css/app.css`
- NCR central transition/service files and migrations affecting `ncr_reports`/users/departments

## Generated / Non-source Paths

- `vendor/`, `node_modules/`
- `public/css/app.css`, `public/js/app.js`, `public/mix-manifest.json` (compiled output)
- `storage/framework/`, `storage/logs/`, `bootstrap/cache/`
- ZIP artifacts such as `VertexPL.zip` and `resources/views/ncr/ncr.zip`

## Historical Validation Baseline

The results below are from earlier sessions, not a fresh result for the current working tree. External MySQL availability has not been rechecked.

- `php artisan --version`: PASS, Laravel Framework 8.83.29.
- `php artisan route:list`: PASS.
- Targeted NCR suite and added regression coverage: PASS, 55 tests (`php artisan test --testsuite=Feature --filter="Ncr"`); full repository suite: 132 passed.
- `php artisan migrate:status`: BLOCKED in this sandbox because the local `.env` points to an external MySQL host; no destructive DB command was run.
- Relevant existing logs are present in `storage/logs`; no log was edited.

## Architectural Risks

1. Reporter submission and reviewer department-manager identity still need explicit business-rule clarification.
2. Disposition revision retains `RETURNED_FOR_DISPOSITION_REVISION` instead of re-entering `INITIAL_REVIEW`; confirm the intended Flow mapping.
3. Approval permissions are checked by controller middleware and assigned to separate seeded roles; do not assume service methods independently check role identity or that deployed assignments match seeders.
4. Mock Plant Manager and Deputy Managing Director are mapped to one account with both roles; Managing Director has a separate destruction permission.
5. `close()` intentionally does not require Manager approval. Clarify the legacy closure sign-off meaning before adding a gate.
6. Runtime/browser acceptance and regression execution remain unverified by this documentation update.

## Historical NCR-UX-002 Focused Scope

These scope and lock notes describe the earlier task, not confirmed active ownership today.

- Entry route: `/ncr/create` -> `NcrReportController@create` -> `resources/views/ncr/form.blade.php`.
- Edit reuse: `/ncr/{ncr}/edit` uses the same Blade form and `NcrReportController@update` contract.
- Request contract: `SaveNcrReportRequest` owns required/optional fields, item cardinality, quantity validation, unit normalization, and attachment constraints.
- Presentation assets: `resources/views/ncr/form.blade.php` and shared `resources/css/app.css`; both remain MAIN SUPERVISOR-locked.
- The compact redesign is intentionally presentation-only. No controller, request, service, route, model, migration, permission, status, or database behavior is changed.

<!-- END SOURCE: .codex/project-map.md -->

---

