<x-app-layout>
    <div class="ncr-page ncr-detail flex w-full max-w-6xl flex-col space-y-6 px-4 py-5 sm:px-6 sm:py-7">
        <div class="ncr-flow-header ncr-page-header">
            <div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h1 class="ncr-page-title">{{ $ncr->ncr_no }}</h1>
                    <span class="ncr-status-chip" title="{{ $ncr->current_status }}">{{ config('ncr.status_labels.'.$ncr->current_status, $ncr->current_status) }}</span>                </div>
                <p class="mt-1 text-xs text-slate-500"><span class="ncr-eyebrow">Non-Conformance Report · Workspace</span></p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('ncr.update')
                @if($canEditDraft)
                <a href="{{ route('ncr.edit', $ncr) }}" class="ncr-action-link ncr-action-link--secondary">แก้ไขข้อมูล</a>
                @endif
                @endcan
                @can('ncr.submit')
                @if($canSubmitNcr)
                <form method="POST" action="{{ route('ncr.submit', $ncr) }}">@csrf<input type="hidden" name="version_no" value="{{ $ncr->version_no }}"><button class="ncr-action-link">ส่งตรวจ</button></form>
                @endif
                @endcan
            </div>
        </div>
        <section class="ncr-workflow-overview {{ $ncr->is_overdue ? 'is-overdue' : '' }}" aria-labelledby="workflow-progress-heading">
            @if($ncr->current_status !== 'CLOSED')
            <div class="ncr-current-action">
                <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="ncr-current-action__label">Current Action · งานที่ต้องทำตอนนี้</p>
                    <h2 id="current-action-heading" class="ncr-current-action__title mt-1">{{ $currentAction }}</h2>
                </div>
                @if($ncr->is_overdue)
                <span class="ncr-overdue-badge rounded-full px-3 py-1 text-xs font-bold">เกินกำหนด</span>
                @endif
                </div>
                <div class="ncr-current-action__grid">
                <div>
                    <p class="ncr-data-label">ผู้รับผิดชอบงานปัจจุบัน</p>
                    <p class="ncr-data-value mt-1">{{ $currentOwnerLabel }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $currentActionRole }}</p>
                </div>
                <div>
                    <p class="ncr-data-label">กำหนดเสร็จ NCR</p>
                    <p class="ncr-data-value mt-1 {{ $ncr->is_overdue ? 'ncr-danger-text' : '' }}">{{ \App\Support\ThaiDateFormatter::formatDate($ncr->due_date) ?: 'ยังไม่กำหนด' }}</p>
                </div>
                <div>
                    <p class="ncr-data-label">ขั้นตอนถัดไป</p>
                    @if($nextActionHref)
                    <a href="{{ $nextActionHref }}" class="ncr-data-value mt-1 inline-block underline decoration-indigo-400 underline-offset-2 hover:decoration-indigo-700">{{ $nextAction }}</a>
                    @else
                    <p class="ncr-data-value mt-1">{{ $nextAction }}</p>
                    @endif
                </div>
                </div>
                @if($returnReason !== '')
                <p class="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950"><strong>เหตุผลที่ส่งกลับ:</strong> {{ $returnReason }}</p>
                @elseif($actionPlanReturnReason !== '')
                <p class="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950"><strong>เหตุผลที่ส่งกลับแก้ไข Corrective Action:</strong> {{ $actionPlanReturnReason }}</p>
                @endif
            </div>
            @endif
            <div class="ncr-stepper ncr-progress-static" aria-labelledby="workflow-progress-heading">
            <div class="ncr-stepper__bar">
                <div>
                    <h2 id="workflow-progress-heading" class="ncr-section-title">เส้นทาง Workflow</h2>
                </div>
                <span class="ncr-progress-details__status">
                    <small>ขั้นที่ {{ $currentFlowStep >= 0 ? $currentFlowStep + 1 : '-' }} / {{ count($flowSteps) }}</small>
                    @if($ncr->current_status === 'CLOSED' && $ncr->closure?->closed_at)
                    <small>ปิดเมื่อ {{ \App\Support\ThaiDateFormatter::formatDateTime($ncr->closure->closed_at, config('app.display_timezone')) }}</small>
                    @endif
                </span>
            </div>
            <nav class="ncr-stepper__viewport" aria-label="ขั้นตอน Workflow">
                <ol class="grid" style="grid-template-columns: repeat({{ count($flowSteps) }}, minmax(102px, 1fr)); min-width: {{ count($flowSteps) * 102 }}px;">
                    @foreach($flowSteps as $index => $step)
                    <li class="relative flex flex-col items-center px-2 text-center">
                        @if(! $loop->last)
                        <span class="absolute left-1/2 top-4 h-0.5 w-full {{ $index < $currentFlowStep ? 'bg-indigo-500' : 'bg-slate-200' }}" aria-hidden="true"></span>
                        @endif
                        @php($isCurrentStep = $index === $currentFlowStep)
                        <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold {{ $index < $currentFlowStep ? 'bg-indigo-600 text-white' : ($isCurrentStep ? ($isReturnedStatus ? 'bg-amber-100 text-amber-800 ring-2 ring-amber-500 ring-offset-2' : 'bg-indigo-100 text-indigo-700 ring-2 ring-indigo-500 ring-offset-2') : 'bg-slate-100 text-slate-500') }}" @if($isCurrentStep) aria-current="step" @endif>
                            {{ $index + 1 }}
                        </span>
                        <span class="sr-only">{{ $index < $currentFlowStep ? 'เสร็จแล้ว:' : ($isCurrentStep ? 'ขั้นปัจจุบัน:' : 'ยังไม่ถึง:') }}</span>
                        <span class="mt-2 text-xs font-semibold {{ $isCurrentStep ? ($isReturnedStatus ? 'text-amber-800' : 'text-indigo-700') : 'text-slate-600' }}">{{ $step['label'] }}</span>
                        @if($isCurrentStep && $trackerStatus !== $ncr->current_status)
                        <span class="mt-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isReturnedStatus ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">{{ config('ncr.status_labels.'.$ncr->current_status, $ncr->current_status) }}</span>
                        @endif
                    </li>
                    @endforeach
                </ol>
            </nav>
            </div>
        </section>
        <div class="ncr-flow-main space-y-6">
            <div id="ncr-details" class="ncr-stage-card ncr-panel ncr-report-stage min-w-0 space-y-4 p-4 sm:p-5">
                <div class="ncr-stage-card__header -mx-4 -mt-4 sm:-mx-5 sm:-mt-5">
                    <div>
                        <p class="ncr-stage-kicker">Stage 01 · Report</p>
                        <h2 class="ncr-section-title mt-1">การแจ้ง / รายละเอียดผลิตภัณฑ์ที่ไม่เป็นไปตามข้อกำหนด</h2>
                        <p class="ncr-section-description mt-1">รายละเอียด NCR รายการผลิตภัณฑ์ ปัญหา และข้อมูลที่เกี่ยวข้อง</p>
                    </div>
                </div>
                <dl class="ncr-report-summary" aria-label="ข้อมูลสำคัญของรายงาน">
                    <div><dt>เลขที่ NCR</dt><dd>{{ $ncr->ncr_no }}</dd></div>
                    <div><dt>วันที่ออก</dt><dd>{{ \App\Support\ThaiDateFormatter::formatDate($ncr->report_date) }}</dd></div>
                    <div><dt>ผู้แจ้ง</dt><dd><span class="block">{{ $ncr->reporter->name }}</span><span class="mt-1 block text-xs font-normal text-slate-500">หน่วยงานผู้รายงาน: {{ optional($ncr->reporterDepartment)->name_th ?: '-' }}</span></dd></div>
                    <div><dt>หน่วยงานที่พบปัญหา</dt><dd>{{ $ncr->relatedDepartment?->name_th ?: '-' }}</dd></div>
                    <div><dt>ประเภท</dt><dd>{{ optional($ncr->problemType)->name_th ?: '-' }}</dd></div>
                </dl>
                <div>
                    <div class="ncr-report-section-heading">
                        <h3 class="ncr-section-title">ข้อมูลผลิตภัณฑ์ / รายงาน</h3>
                        <span>{{ $ncr->items->isNotEmpty() ? 1 : 0 }} รายการ</span>
                    </div>
                    @foreach($ncr->items->take(1) as $item)
                    <article class="ncr-report-product" aria-labelledby="ncr-product-title-{{ $item->id }}">
                        <header class="ncr-report-product__header">
                            <div class="min-w-0">
                                <h4 id="ncr-product-title-{{ $item->id }}" class="ncr-report-product__name">{{ $item->product_name ?: '-' }}</h4>
                                <p class="ncr-report-product__code">รหัสสินค้า {{ $item->product_code ?: '-' }}</p>
                            </div>
                            <button type="button" class="ncr-item-dialog-trigger" data-ncr-dialog-open="ncr-item-details-{{ $item->id }}" aria-haspopup="dialog">
                                รายละเอียด NCR ทั้งหมด
                            </button>
                        </header>
                        <dl class="ncr-report-summary ncr-report-summary--product" aria-label="ข้อมูลผลิตภัณฑ์ที่เกี่ยวข้องกับ NCR">
                            <div><dt>Lot No.</dt><dd>{{ $item->lot_no ?: '-' }}</dd></div>
                            <div><dt>Batch No.</dt><dd>{{ $item->batch_no ?: '-' }}</dd></div>
                            <div><dt>PO No.</dt><dd>{{ $item->po_no ?: '-' }}</dd></div>
                            <div><dt>คิดเป็นร้อยละ (%)</dt><dd class="tabular-nums">{{ $item->defect_percentage===null?'-':number_format($item->defect_percentage,2).'%' }}</dd></div>
                            <div><dt>จำนวนที่พบ</dt><dd class="tabular-nums">{{ $item->defect_quantity }} {{ $item->defect_unit_name ?: $item->unit_name }}</dd></div>
                            <div><dt>จากจำนวนทั้งหมด</dt><dd class="tabular-nums">{{ $item->total_quantity }} {{ $item->total_unit_name ?: $item->unit_name }}</dd></div>
                            <div class="ncr-report-summary__wide"><dt>ลักษณะผิดปกติที่พบ / รายละเอียด</dt><dd>{{ $item->problem_description ?: '-' }}</dd></div>
                        </dl>
                        <dialog id="ncr-item-details-{{ $item->id }}" class="ncr-item-dialog" aria-labelledby="ncr-item-details-title-{{ $item->id }}">
                                            <div class="ncr-item-dialog__header">
                                                <div>
                                                    <p class="ncr-stage-kicker">รายละเอียดของรายการ {{ $item->line_no }}</p>
                                                    <h3 id="ncr-item-details-title-{{ $item->id }}" class="ncr-section-title mt-1">{{ $item->product_name ?: 'รายละเอียด NCR ทั้งหมด' }}</h3>
                                                </div>
                                                <form method="dialog"><button type="submit" class="ncr-item-dialog__close" aria-label="ปิดรายละเอียด"><i class="ph ph-x" aria-hidden="true"></i></button></form>
                                            </div>
                                            <div class="ncr-item-dialog__body">
                                                <section>
                                                    <h4 class="ncr-item-dialog__section-title">ข้อมูล NCR</h4>
                                                    @if($ncr->problem_description)
                                                    <div class="ncr-item-dialog__summary"><strong>สรุปเหตุการณ์ NCR (ภาพรวม)</strong><p>{{ $ncr->problem_description }}</p></div>
                                                    @endif
                                                    <dl class="ncr-item-dialog__grid">
                                                        @foreach(['ขอบเขตแบบฟอร์ม'=>optional($ncr->formScope)->name_th ?: ($ncr->legacy_form_scope_code ?: 'ยังไม่ได้เลือก'),'เลขที่ NCR'=>$ncr->ncr_no,'วันที่ออก'=>\App\Support\ThaiDateFormatter::formatDate($ncr->report_date),'วันที่/เวลาที่พบ'=>\App\Support\ThaiDateFormatter::formatDate($ncr->found_date).($ncr->found_time?' '.$ncr->found_time:''),'ผู้พบ / ผู้แจ้ง'=>optional($ncr->reporter)->name,'หน่วยงานผู้รายงาน'=>optional($ncr->reporterDepartment)->name_th,'หน่วยงานที่พบปัญหา'=>optional($ncr->relatedDepartment)->name_th,'ประเภทที่พบ'=>optional($ncr->problemType)->name_th,'ระดับความรุนแรง'=>optional($ncr->severityLevel)->name_th,'บริษัท'=>$ncr->company_name,'ชื่อสามัญ'=>$ncr->generic_name,'ผู้ผลิต/ผู้ขาย'=>$ncr->supplier_name,'พื้นที่ที่พบ'=>$ncr->found_location] as $label => $value)
                                                            @if(filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                                                        @endforeach
                                                    </dl>
                                                </section>
                                                <section>
                                                    <h4 class="ncr-item-dialog__section-title">ข้อมูลผลิตภัณฑ์ / รายงาน — รายการ {{ $item->line_no }}</h4>
                                                    <dl class="ncr-item-dialog__grid">
                                                        @foreach(['รหัสสินค้า'=>$item->product_code,'ชื่อสินค้า'=>$item->product_name,'PO No.'=>$item->po_no,'Lot No.'=>$item->lot_no,'Batch No.'=>$item->batch_no,'จำนวนที่พบ'=>trim($item->defect_quantity.' '.($item->defect_unit_name ?: $item->unit_name)),'จากจำนวนทั้งหมด'=>trim($item->total_quantity.' '.($item->total_unit_name ?: $item->unit_name)),'คิดเป็นร้อยละ (%)'=>$item->defect_percentage===null?null:number_format($item->defect_percentage,2).'%','ลักษณะผิดปกติที่พบ / รายละเอียด'=>$item->problem_description] as $label => $value)
                                                            @if(filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                                                        @endforeach
                                                    </dl>
                                                </section>
                                            </div>
                                        </dialog>
                    </article>
                    @endforeach
                </div>
                <div class="ncr-report-attachments">
                    <h3 class="ncr-section-title">ไฟล์แนบ <span>{{ $ncr->attachments->count() }} ไฟล์</span></h3>
                    <div class="ncr-report-attachment-list">@foreach($ncr->attachments as $attachment)
                        @php($previewUrl = route('ncr.attachments.download', [$ncr, $attachment, 'preview' => 1]))
                        @php($isImage = in_array($attachment->mime_type, ['image/jpeg','image/png','image/gif','image/webp'], true))
                        @php($isPreviewable = $isImage || $attachment->mime_type === 'application/pdf')
                        <div class="ncr-report-attachment">
                            @php($fileExt = strtoupper(pathinfo($attachment->original_filename, PATHINFO_EXTENSION)) ?: 'FILE')
                            @php($previewDialogId = 'attachment-preview-'.$attachment->id)
                            @if($isImage)
                                <button type="button" class="ncr-report-attachment__thumb" data-ncr-dialog-open="{{ $previewDialogId }}" aria-haspopup="dialog" aria-label="ดูตัวอย่าง {{ $attachment->original_filename }}"><img src="{{ $previewUrl }}" alt="" loading="lazy"></button>
                            @else
                                <span class="ncr-report-attachment__thumb ncr-report-attachment__thumb--icon" aria-hidden="true"><i class="ph {{ $attachment->mime_type === 'application/pdf' ? 'ph-file-pdf' : 'ph-file-text' }}"></i></span>
                            @endif
                            <div class="ncr-report-attachment__meta"><span title="{{ $attachment->original_filename }}">{{ $attachment->original_filename }}</span><small><b>{{ $fileExt }}</b> · {{ number_format($attachment->file_size / 1024, 1) }} KB</small></div>
                            <div class="ncr-pdf-actions">
                                @if($isPreviewable)
                                <button type="button" data-ncr-dialog-open="{{ $previewDialogId }}" aria-haspopup="dialog" title="ดูตัวอย่าง" aria-label="ดูตัวอย่าง {{ $attachment->original_filename }}"><i class="ph ph-eye h-4 w-4 text-base leading-none" aria-hidden="true"></i></button>
                                @endif
                                <a href="{{ route('ncr.attachments.download', [$ncr, $attachment]) }}" title="ดาวน์โหลด" aria-label="ดาวน์โหลด {{ $attachment->original_filename }}"><i class="ph ph-download-simple h-4 w-4 text-base leading-none" aria-hidden="true"></i></a>
                            </div>
                        </div>
                        @if($isPreviewable)
                        <dialog id="{{ $previewDialogId }}" class="ncr-item-dialog ncr-attachment-dialog" aria-labelledby="{{ $previewDialogId }}-title" closedby="any">
                            <div class="ncr-item-dialog__header">
                                <div class="min-w-0">
                                    <p class="ncr-stage-kicker">ไฟล์แนบ · {{ $fileExt }} · {{ number_format($attachment->file_size / 1024, 1) }} KB</p>
                                    <h2 id="{{ $previewDialogId }}-title" class="mt-1 truncate text-lg font-bold" title="{{ $attachment->original_filename }}">{{ $attachment->original_filename }}</h2>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <div class="ncr-pdf-actions">
                                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener" title="เปิดในแท็บใหม่" aria-label="เปิด {{ $attachment->original_filename }} ในแท็บใหม่"><i class="ph ph-arrow-square-out h-4 w-4 text-base leading-none" aria-hidden="true"></i></a>
                                        <a href="{{ route('ncr.attachments.download', [$ncr, $attachment]) }}" title="ดาวน์โหลด" aria-label="ดาวน์โหลด {{ $attachment->original_filename }}"><i class="ph ph-download-simple h-4 w-4 text-base leading-none" aria-hidden="true"></i></a>
                                    </div>
                                    <form method="dialog"><button type="submit" class="ncr-item-dialog__close" aria-label="ปิดหน้าต่างตัวอย่างไฟล์">×</button></form>
                                </div>
                            </div>
                            <div class="ncr-attachment-dialog__body">
                                @if($isImage)
                                    <img src="{{ $previewUrl }}" alt="{{ $attachment->original_filename }}" loading="lazy">
                                @else
                                    <iframe src="{{ $previewUrl }}" title="ตัวอย่าง {{ $attachment->original_filename }}" loading="lazy"></iframe>
                                @endif
                            </div>
                        </dialog>
                        @endif
                    @endforeach</div>
                </div>
            </div>
            <section class="space-y-6" aria-label="NCR workflow">
                @if($showStageTwo)
                <div id="ncr-stage-actions" class="ncr-flow-part-two ncr-part-heading">
                    <p class="ncr-stage-kicker">ส่วนที่ 2</p>
                    <h2 class="ncr-section-title mt-1">การจัดการกับผลิตภัณฑ์ที่ไม่เป็นไปตามข้อกำหนด</h2>
                    <p class="ncr-section-description mt-1">Initial Review และ Disposition</p>
                </div>
                @if($latestInitialReview || $currentDisposition)
                <div data-stage-two-summary class="ncr-stage-card overflow-hidden" aria-labelledby="stage-two-summary-heading">
                    <div class="ncr-stage-card__header">
                        <div>
                            <p class="ncr-stage-kicker">Stage 02 · Control</p>
                            <h3 id="stage-two-summary-heading" class="ncr-section-title mt-1">ผลการตรวจสอบและข้อเสนอแนะที่บันทึกไว้</h3>
                        </div>
                    </div>
                    <div class="ncr-stage-card__body grid gap-5 lg:grid-cols-2">
                        @if($latestInitialReview)
                        <section aria-labelledby="initial-review-summary-heading">
                            <h4 id="initial-review-summary-heading" class="font-bold text-slate-900">Initial Review รอบที่ {{ $latestInitialReview->review_round }}</h4>
                            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                <div><dt class="text-slate-500">ผลการตรวจสอบ</dt><dd class="mt-1 font-semibold">{{ $reviewResultLabels[$latestInitialReview->review_result] ?? $latestInitialReview->review_result }}</dd></div>
                                <div><dt class="text-slate-500">ผู้ตรวจสอบ</dt><dd class="mt-1 font-semibold">{{ $latestInitialReview->reviewer?->name ?: '-' }}</dd></div>
                    <div><dt class="text-slate-500">วันที่ตรวจสอบ</dt><dd class="mt-1 font-semibold">{{ \App\Support\ThaiDateFormatter::formatDateTime($latestInitialReview->reviewed_at, config('app.display_timezone')) ?: '-' }}</dd></div>
                                <div class="sm:col-span-2"><dt class="text-slate-500">หมายเหตุ</dt><dd class="mt-1 whitespace-pre-line">{{ $latestInitialReview->completeness_note ?: '-' }}</dd></div>
                            </dl>
                        </section>
                        @endif
                        @if($currentDisposition)
                        <section aria-labelledby="disposition-summary-heading">
                            <h4 id="disposition-summary-heading" class="font-bold text-slate-900">Disposition Revision {{ $currentDisposition->revision_no }}</h4>
                            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                <div><dt class="text-slate-500">ข้อเสนอแนะ</dt><dd class="mt-1 font-semibold">{{ $fmDispositionLabels[$currentDisposition->type->code] ?? $currentDisposition->type->name_th }}</dd></div>
                                <div><dt class="text-slate-500">สถานะ</dt><dd class="mt-1 font-semibold">{{ $dispositionStatusLabels[$currentDisposition->status] ?? $currentDisposition->status }}</dd></div>
                                <div><dt class="text-slate-500">หน่วยงานรับผิดชอบ</dt><dd class="mt-1 font-semibold">{{ $currentDisposition->responsibleDepartment->code }} - {{ $currentDisposition->responsibleDepartment->name_th }}</dd></div>
                                <div><dt class="text-slate-500">กำหนดเสร็จตามข้อเสนอ Disposition</dt><dd class="mt-1 font-semibold">{{ \App\Support\ThaiDateFormatter::formatDate($currentDisposition->proposed_due_date) ?: 'ยังไม่กำหนด' }}</dd></div>
                                <div class="sm:col-span-2"><dt class="text-slate-500">รายละเอียด</dt><dd class="mt-1 whitespace-pre-line">{{ $currentDisposition->disposition_detail }}</dd></div>
                            </dl>
                        </section>
                        @endif
                    </div>
                </div>
                @else
                <div class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-4 text-sm text-slate-600">
                    ยังไม่มีผลการตรวจสอบหรือข้อเสนอแนะที่บันทึกไว้
                </div>
                @endif
                @can('ncr.review')
                @if($ncr->current_status === 'INITIAL_REVIEW' && ! $ncr->dispositions->where('status', 'DRAFT')->count())

                <form id="initial-review"
                    method="POST"
                    action="{{ route('ncr.initial-review', $ncr) }}"
                    class="ncr-stage-card ncr-initial-review-card ncr-workflow-form xl:col-span-2"
                    aria-labelledby="initial-review-heading"
                    aria-describedby="initial-review-description"
                    x-data="{ reviewResult: '{{ old('review_result', 'COMPLETE') }}' }">
                    @csrf
                    <input type="hidden" name="version_no" value="{{ $ncr->version_no }}">

                    <div class="ncr-stage-card__header ncr-initial-review-card__header">
                        <div>
                            <p class="ncr-stage-kicker">Current stage · Initial Review</p>
                            <h3 id="initial-review-heading" class="ncr-section-title mt-1">การตรวจสอบเบื้องต้น (Initial Review)</h3>
                            <p id="initial-review-description" class="ncr-section-description mt-1">ตรวจว่าข้อมูล NCR เพียงพอสำหรับพิจารณาหรือไม่ หากครบ ให้เสนอ Disposition (แนวทางจัดการปัญหา) และหน่วยงานรับผิดชอบเพื่อส่งอนุมัติต่อ</p>
                            <p class="ncr-initial-review-card__legend mt-2">I = รอตรวจสอบ · R = รอแก้ไขงาน · V = รอส่งคืนผู้ขาย · S = รอเสนอทำลาย</p>
                        </div>
                    </div>

                    <div class="ncr-initial-review-card__body space-y-4">
                        <div class="ncr-initial-review-card__review-fields">
                            <div>
                                <fieldset>
                                    <legend class="mb-1 block text-sm font-medium">ผลการตรวจสอบ <span class="text-red-600">*</span></legend>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-within:ring-2 focus-within:ring-indigo-500">
                                            <input type="radio" name="review_result" value="COMPLETE" x-model="reviewResult" required class="border-slate-300 text-indigo-600 focus:ring-indigo-500" @error('review_result') aria-invalid="true" aria-describedby="review_result-error" @enderror>
                                            <span>ข้อมูลครบ — ระบุ Disposition และส่งให้ผู้จัดการอนุมัติต่อ</span>
                                        </label>
                                        <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-within:ring-2 focus-within:ring-indigo-500">
                                            <input type="radio" name="review_result" value="INCOMPLETE" x-model="reviewResult" required class="border-slate-300 text-indigo-600 focus:ring-indigo-500" @error('review_result') aria-invalid="true" aria-describedby="review_result-error" @enderror>
                                            <span>ข้อมูลไม่ครบ — ส่งกลับผู้รายงานเพื่อแก้ไขก่อนตรวจใหม่</span>
                                        </label>
                                    </div>
                                </fieldset>
                                @error('review_result')<p id="review_result-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="completeness_note" class="mb-1 block text-sm font-medium">
                                    <span x-text="reviewResult === 'INCOMPLETE' ? 'เหตุผลที่ส่งกลับ' : 'หมายเหตุ (ถ้ามี)'"></span>
                                    <span x-show="reviewResult === 'INCOMPLETE'" class="text-red-600">*</span>
                                </label>
                                <textarea
                                    id="completeness_note" @error('completeness_note') aria-invalid="true" aria-describedby="completeness_note-error" @enderror
                                    name="completeness_note"
                                    rows="2"
                                    :required="reviewResult === 'INCOMPLETE'"
                                    placeholder="ระบุหมายเหตุหรือเหตุผลที่ส่งกลับ"
                                    class="w-full rounded-lg border-slate-300">{{ old('completeness_note') }}</textarea>
                                @error('completeness_note')<p id="completeness_note-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div x-show="reviewResult === 'COMPLETE'" x-cloak class="ncr-initial-review-card__disposition space-y-3">
                            <div class="ncr-initial-review-card__disposition-fields">
                                <div class="ncr-initial-review-card__disposition-type">
                                    <label for="disposition_type_id" class="mb-1 block text-sm font-medium">แนวทางจัดการปัญหา (Disposition) <span class="text-red-600">*</span></label>
                                    <select id="disposition_type_id" @error('disposition_type_id') aria-invalid="true" aria-describedby="disposition_type_id-error" @enderror name="disposition_type_id" :required="reviewResult === 'COMPLETE'" class="w-full rounded-lg border-slate-300">
                                        <option value="">เลือกข้อเสนอแนะการจัดการเบื้องต้น</option>
                                        @foreach($dispositionTypes as $type)
                                        <option value="{{ $type->id }}" {{ (string) old('disposition_type_id') === (string) $type->id ? 'selected' : '' }}>{{ $fmDispositionLabels[$type->code] ?? $type->name_th }}</option>
                                        @endforeach
                                    </select>
                                    @error('disposition_type_id')<p id="disposition_type_id-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div class="ncr-initial-review-card__responsible-department">
                                    <label for="responsible_department_id" class="mb-1 block text-sm font-medium">หน่วยงานที่จะรับผิดชอบทำ Corrective Action <span class="text-red-600">*</span></label>
                                    <select id="responsible_department_id" @error('responsible_department_id') aria-invalid="true" aria-describedby="responsible_department_id-error" @enderror name="responsible_department_id" :required="reviewResult === 'COMPLETE'" class="w-full rounded-lg border-slate-300">
                                        <option value="">เลือกแผนก/ฝ่ายที่รับผิดชอบ</option>
                                        @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ (string) old('responsible_department_id') === (string) $department->id ? 'selected' : '' }}>{{ $department->code }} - {{ $department->name_th }}</option>
                                        @endforeach
                                    </select>
                                    @error('responsible_department_id')<p id="responsible_department_id-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div class="ncr-initial-review-card__disposition-detail">
                                    <label for="disposition_detail" class="mb-1 block text-sm font-medium">รายละเอียด / OTHERS (อื่น ๆ โปรดระบุ) <span class="text-red-600">*</span></label>
                                    <textarea id="disposition_detail" @error('disposition_detail') aria-invalid="true" aria-describedby="disposition_detail-error" @enderror name="disposition_detail" rows="3" :required="reviewResult === 'COMPLETE'" placeholder="ระบุรายละเอียดข้อเสนอแนะ หรือรายละเอียดอื่น ๆ" class="w-full rounded-lg border-slate-300">{{ old('disposition_detail') }}</textarea>
                                    @error('disposition_detail')<p id="disposition_detail-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ncr-initial-review-card__actions">
                        <button type="submit" class="ncr-initial-review-card__submit rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">บันทึกผลตรวจสอบ</button>
                    </div>
                </form>
                @endif
                @endcan
                @can('ncr.disposition.manage')
                @if($ncr->current_status === 'INITIAL_REVIEW' && $ncr->dispositions->where('status', 'DRAFT')->count())<form id="disposition-submit" method="POST" action="{{ route('ncr.disposition.submit', $ncr) }}" class="ncr-stage-card space-y-4 p-5 xl:col-span-2" aria-labelledby="disposition-submit-heading">@csrf<input type="hidden" name="version_no" value="{{ $ncr->version_no }}"><div><h3 id="disposition-submit-heading" class="ncr-section-title">ส่งข้อเสนอแนะการจัดการเพื่ออนุมัติ</h3><p class="ncr-section-description mt-1">ตรวจข้อเสนอที่บันทึกไว้ด้านบนแล้วส่งให้ผู้จัดการพิจารณา</p></div><button class="ncr-action-link w-full">ส่งข้อเสนอแนะให้ผู้จัดการอนุมัติ</button></form>@endif
                @if($ncr->current_status === 'RETURNED_FOR_DISPOSITION_REVISION')
                @php($revisionSource = $ncr->dispositions->firstWhere('status', 'DRAFT') ?: $ncr->dispositions->first())
                <form id="disposition-revision" method="POST" action="{{ route('ncr.disposition.revise', $ncr) }}" class="ncr-stage-card ncr-initial-review-card ncr-workflow-form xl:col-span-2" aria-labelledby="disposition-revision-heading">
                    @csrf
                    <input type="hidden" name="version_no" value="{{ $ncr->version_no }}">
                    <div class="ncr-stage-card__header ncr-initial-review-card__header">
                        <div>
                            <p class="ncr-stage-kicker">Disposition · Revision {{ ($revisionSource?->revision_no ?? 0) + 1 }}</p>
                            <h3 id="disposition-revision-heading" class="ncr-section-title mt-1">แก้ไขแนวทางจัดการปัญหา (Disposition)</h3>
                            <p class="ncr-section-description mt-1">แก้ไขข้อมูลจากข้อเสนอฉบับก่อน แล้วส่งให้ผู้จัดการพิจารณาอีกครั้ง</p>
                            @if($revisionSource?->rejection_reason)
                            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">เหตุผลที่ส่งกลับ: {{ $revisionSource->rejection_reason }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="ncr-initial-review-card__body space-y-4">
                        <div class="ncr-initial-review-card__disposition space-y-3">
                            <div class="ncr-initial-review-card__disposition-fields">
                                <div class="ncr-initial-review-card__disposition-type">
                                    <label for="revision_disposition_type_id" class="mb-1 block text-sm font-medium">แนวทางจัดการปัญหา (Disposition) <span class="text-red-600">*</span></label>
                                    <select id="revision_disposition_type_id" @error('disposition_type_id') aria-invalid="true" aria-describedby="revision_disposition_type_id-error" @enderror name="disposition_type_id" required class="w-full rounded-lg border-slate-300">
                                        @foreach($dispositionTypes as $type)
                                        <option value="{{ $type->id }}" {{ (string) old('disposition_type_id', $revisionSource?->disposition_type_id) === (string) $type->id ? 'selected' : '' }}>{{ $fmDispositionLabels[$type->code] ?? $type->name_th }}</option>
                                        @endforeach
                                    </select>
                                    @error('disposition_type_id')<p id="revision_disposition_type_id-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div class="ncr-initial-review-card__responsible-department">
                                    <label for="revision_responsible_department_id" class="mb-1 block text-sm font-medium">หน่วยงานที่จะรับผิดชอบทำ Corrective Action <span class="text-red-600">*</span></label>
                                    <select id="revision_responsible_department_id" @error('responsible_department_id') aria-invalid="true" aria-describedby="revision_responsible_department_id-error" @enderror name="responsible_department_id" required class="w-full rounded-lg border-slate-300">
                                        @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ (string) old('responsible_department_id', $revisionSource?->responsible_department_id) === (string) $department->id ? 'selected' : '' }}>{{ $department->code }} - {{ $department->name_th }}</option>
                                        @endforeach
                                    </select>
                                    @error('responsible_department_id')<p id="revision_responsible_department_id-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>

                                <div class="ncr-initial-review-card__disposition-detail">
                                    <label for="revision_disposition_detail" class="mb-1 block text-sm font-medium">รายละเอียด / OTHERS (อื่น ๆ โปรดระบุ) <span class="text-red-600">*</span></label>
                                    <textarea id="revision_disposition_detail" @error('disposition_detail') aria-invalid="true" aria-describedby="revision_disposition_detail-error" @enderror name="disposition_detail" rows="3" required class="w-full rounded-lg border-slate-300">{{ old('disposition_detail', $revisionSource?->disposition_detail) }}</textarea>
                                    @error('disposition_detail')<p id="revision_disposition_detail-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ncr-initial-review-card__actions">
                        <div class="flex w-full flex-col justify-end gap-2 sm:flex-row">
                            <button type="submit" class="ncr-initial-review-card__submit rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">ส่งข้อเสนอฉบับแก้ไขให้ผู้จัดการอนุมัติ</button>
                        </div>
                    </div>
                </form>
                @endif
                @endcan
                @can('ncr.disposition.approve')
                @if($ncr->current_status === 'PENDING_MANAGER_APPROVAL')<form id="disposition-decision" method="POST" action="{{ route('ncr.manager-decision', $ncr) }}" class="ncr-stage-card space-y-4 p-5 xl:col-span-2" data-confirm data-confirm-always data-confirm-title="ยืนยันผลการพิจารณา" data-confirm-text="กรุณาตรวจสอบผลการพิจารณาก่อนยืนยัน" data-confirm-button="ยืนยันผล">@csrf<input type="hidden" name="version_no" value="{{ $ncr->version_no }}">
                    @php($pendingDisposition = $ncr->dispositions->firstWhere('status', 'PENDING'))
                    <h3 class="ncr-section-title">ข้อเสนอแนะการจัดการที่รอพิจารณา</h3>
                    @if($pendingDisposition)
                    <dl class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-500">ข้อเสนอแนะ</dt><dd class="font-medium">{{ $fmDispositionLabels[$pendingDisposition->type->code] ?? $pendingDisposition->type->name_th }}</dd></div>
                        <div><dt class="text-slate-500">แผนก/ฝ่ายที่รับผิดชอบ</dt><dd class="font-medium">{{ $pendingDisposition->responsibleDepartment->code }} - {{ $pendingDisposition->responsibleDepartment->name_th }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-slate-500">รายละเอียด / OTHERS</dt><dd class="whitespace-pre-line">{{ $pendingDisposition->disposition_detail }}</dd></div>
                    </dl>
                    @endif
                    <h3 class="ncr-section-title">ผลการพิจารณา Disposition</h3><p class="text-sm text-slate-600">Disposition คือแนวทางจัดการปัญหาและหน่วยงานรับผิดชอบ เมื่ออนุมัติ หน่วยงานจะจัดทำ Corrective Action; เมื่อไม่อนุมัติ NCR จะกลับไปให้ผู้เสนอแก้ไขและส่งพิจารณาใหม่</p><label for="manager_decision_note" class="block text-sm font-medium">หมายเหตุการพิจารณา</label><textarea id="manager_decision_note" name="decision_note" placeholder="ต้องระบุเหตุผลเมื่อไม่อนุมัติ" class="w-full rounded-lg border-slate-300" @error('decision_note') aria-invalid="true" aria-describedby="manager-decision-note-error" @enderror>{{ old('decision_note') }}</textarea>@error('decision_note')<p id="manager-decision-note-error" role="alert" class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <div class="ncr-decision-buttons grid gap-2 sm:grid-cols-2">
                        <button name="decision" value="APPROVED" class="min-h-[44px] rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">อนุมัติ</button>
                        <button name="decision" value="REJECTED" class="min-h-[44px] rounded-lg border border-red-300 bg-white px-3 py-2.5 text-sm font-bold text-red-700 transition hover:bg-red-50">ไม่อนุมัติ</button>
                    </div>
                    <p class="text-xs text-slate-500">ผู้พิจารณาและวันที่/เวลาจะบันทึกจากผู้ใช้งานปัจจุบันโดยอัตโนมัติ</p>
                </form>@endif
                @endcan
                @can('ncr.destruction.approve')
                @if($ncr->current_status === 'PENDING_DESTRUCTION_APPROVAL')
                <form id="destruction-decision" method="POST" action="{{ route('ncr.destruction-decision', $ncr) }}" class="ncr-stage-card space-y-4 border-amber-200 bg-amber-50 p-5" data-confirm data-confirm-always data-confirm-title="ยืนยันผลการพิจารณาทำลาย" data-confirm-text="กรุณาตรวจสอบผลการพิจารณา SCRAP ก่อนยืนยัน" data-confirm-button="ยืนยันผล">@csrf
                    <input type="hidden" name="version_no" value="{{ $ncr->version_no }}">
                    <h3 class="ncr-section-title text-amber-900">การอนุมัติกรณีทำลาย (S = Scrap)</h3>
                    <label for="destruction_decision_note" class="block text-sm font-medium">หมายเหตุการพิจารณา</label>
                    <textarea id="destruction_decision_note" name="decision_note" rows="3" placeholder="ต้องระบุเหตุผลเมื่อไม่อนุมัติ" aria-invalid="{{ $errors->has('decision_note') ? 'true' : 'false' }}" @if($errors->has('decision_note')) aria-describedby="destruction-decision-note-error" @endif class="w-full rounded-lg border-slate-300">{{ old('decision_note') }}</textarea>
                    @error('decision_note') <p id="destruction-decision-note-error" class="text-xs text-red-600" role="alert">{{ $message }}</p> @enderror
                    <div class="grid gap-2 sm:grid-cols-2">
                        <button name="decision" value="APPROVED" class="min-h-[44px] rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">อนุมัติทำลาย</button>
                        <button name="decision" value="REJECTED" class="min-h-[44px] rounded-lg border border-red-300 bg-white px-3 py-2.5 text-sm font-bold text-red-700 transition hover:bg-red-50">ไม่อนุมัติ / ส่งทบทวน</button>
                    </div>
                </form>
                @endif
                @endcan
                @endif
            </section>
        </div>
        @if($showStageThree)
        @include('ncr.corrective-actions')
        @endif
        @if($showStageFour)
        @include('ncr.action-verification')
        @endif
        @if($showStageFive)
        <div class="ncr-flow-part-three ncr-part-heading">
            <p class="ncr-stage-kicker">ส่วนที่ 3</p>
            <h2 class="ncr-section-title mt-1">การติดตามผลการดำเนินการเพื่อให้มั่นใจว่าองค์กรสามารถควบคุมผลิตภัณฑ์ที่ไม่เป็นไปตามข้อกำหนดได้ / การปิดงาน</h2>
            <p class="ncr-section-description mt-1">QA Follow-up และการปิด NCR</p>
        </div>
        @include('ncr.qa-followup')
        @endif
        @if($showDispositionHistory)
        <div class="ncr-flow-history rounded-xl border border-slate-200 bg-white p-3">
            <h2 class="ncr-section-title">ประวัติข้อเสนอแนะและการพิจารณา</h2>
            <p class="mt-1 text-sm text-slate-500">แต่ละรอบแสดงข้อเสนอและผลพิจารณาที่เกี่ยวข้อง เรียงตามเวลาที่พิจารณา</p>
            <div class="mt-4 space-y-4">
                @forelse($ncr->dispositions as $disposition)
                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <header class="flex flex-wrap items-center justify-between gap-2 pb-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="ncr-status-chip">รอบที่ {{ $disposition->revision_no }}</span>
                            <h3 class="font-semibold">{{ $fmDispositionLabels[$disposition->type->code] ?? $disposition->type->name_th }}</h3>
                        </div>
                        <span class="ncr-status-chip" title="{{ $disposition->status }}">สถานะข้อเสนอ: {{ config('ncr.disposition_status_labels.'.$disposition->status, $disposition->status) }}</span>
                    </header>
                    <dl class="grid gap-4 py-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">รายละเอียดข้อเสนอ</dt>
                            <dd class="mt-1 whitespace-pre-line">{{ $disposition->disposition_detail ?: '-' }}</dd>
                            @if($disposition->rejection_reason)<dd class="mt-2 whitespace-pre-line text-sm text-red-600">เหตุผลที่ส่งกลับ: {{ $disposition->rejection_reason }}</dd>@endif
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">หน่วยงานรับผิดชอบ</dt>
                            <dd class="mt-1">{{ $disposition->responsibleDepartment?->name_th ?: '-' }}</dd>
                            <dd class="mt-2 text-sm text-slate-500">กำหนดเสร็จ: {{ \App\Support\ThaiDateFormatter::formatDate($disposition->proposed_due_date) ?: 'ยังไม่กำหนด' }}</dd>
                        </div>
                    </dl>
                    <section class="pt-2" aria-label="ผลการพิจารณารอบที่ {{ $disposition->revision_no }}">
                        <h4 class="text-sm font-semibold">ผลการพิจารณารอบนี้</h4>
                        @if($disposition->approvals->isNotEmpty())
                        <ol class="mt-2 space-y-2">
                            @foreach($disposition->approvals->sortBy('decided_at') as $approval)
                            <li class="rounded-md border border-slate-200 bg-white p-3 text-sm">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-semibold {{ $approval->decision === 'REJECTED' ? 'text-red-600' : 'text-emerald-700' }}">{{ config('ncr.approval_decision_labels.'.$approval->decision, $approval->decision) }}</span>
                                    <span>โดย {{ $approval->approver?->name ?: '-' }}</span>
                                    <time class="text-slate-500" datetime="{{ $approval->decided_at?->toIso8601String() }}">{{ \App\Support\ThaiDateFormatter::formatDateTime($approval->decided_at, config('app.display_timezone')) ?: '-' }}</time>
                                </div>
                                @if($approval->decision_note)<p class="mt-2 whitespace-pre-line text-slate-600">ความเห็น: {{ $approval->decision_note }}</p>@endif
                            </li>
                            @endforeach
                        </ol>
                        @else
                        <p class="mt-2 text-sm text-slate-500">ยังไม่มีผู้พิจารณาบันทึกผล</p>
                        @endif
                    </section>
                </article>
                @empty
                <p class="rounded-lg border border-slate-200 bg-slate-50 p-6 text-center text-slate-500">ยังไม่มีข้อเสนอแนะการจัดการ</p>
                @endforelse
            </div>
        </div>
        @endif
        @if($ncr->formSignoffs->count())<div class="ncr-flow-signoffs rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="ncr-section-title mb-4">Sign-off Trace</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-left">ส่วน</th>
                            <th class="px-3 py-2 text-left">Stage</th>
                            <th class="px-3 py-2 text-left">ผู้ลงชื่อ/ผู้รับทราบ</th>
                            <th class="px-3 py-2 text-left">ผล/วันที่</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">@foreach($ncr->formSignoffs as $signoff)<tr>
                            <td class="px-3 py-2">Part {{ $signoff->form_part }}</td>
                            <td class="px-3 py-2">{{ $signoff->signoff_stage }}</td>
                            <td class="px-3 py-2">{{ $signoff->signer?->name ?: $signoff->signer_name_snapshot ?: '-' }}</td>
                            <td class="px-3 py-2">{{ config('ncr.signoff_result_labels.'.($signoff->signoff_result ?: 'RECORDED'), $signoff->signoff_result) }} · {{ \App\Support\ThaiDateFormatter::formatDateTime($signoff->signed_at, config('app.display_timezone')) }}@if($signoff->signoff_note)<br>{{ $signoff->signoff_note }}@endif</td>
                        </tr>@endforeach</tbody>
                </table>
            </div>
        </div>@endif
        <details id="ncr-status-history" class="dropdown-disclosure ncr-supporting-details mt-6">
            <summary><span class="text-base font-extrabold">ประวัติการเปลี่ยนสถานะ</span><span class="text-xs font-medium text-slate-500">{{ $ncr->statusHistory->count() }} รายการ</span><i class="ph ph-caret-down dropdown-chevron" aria-hidden="true"></i></summary>
            <div class="ncr-supporting-details__body">
                <ol class="ncr-status-history max-h-96 space-y-4 overflow-y-auto pr-2">@foreach($ncr->statusHistory as $history)<li class="border-l-2 border-indigo-300 pl-4">
                        @php($historyLabel = config('ncr.history_action_labels.'.$history->action_code) ?: config('ncr.status_labels.'.$history->to_status, $history->to_status))
                        <div class="font-semibold" title="{{ $history->to_status }}">{{ $historyLabel }}</div>
                        <div class="text-xs text-slate-500">ดำเนินการโดย: {{ optional($history->changedBy)->name ?: 'ไม่ระบุผู้ใช้' }}</div>
                        @if($history->action_code === 'SUBMIT_DISPOSITION')
                            <div class="text-xs font-medium text-amber-700">รอการพิจารณาโดย: {{ config('ncr.disposition_approver_label') }}</div>
                        @endif
                        <div class="text-xs text-slate-500" title="{{ $history->action_code }}">{{ \App\Support\ThaiDateFormatter::formatDateTime($history->changed_at, config('app.display_timezone')) }}</div>@if($history->action_note)<p class="mt-1 text-sm">{{ $history->action_note }}</p>@endif
                    </li>@endforeach</ol>
            </div>
        </details>
    </div>
</x-app-layout>
