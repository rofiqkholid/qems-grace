@extends('layouts.app')

@section('title', 'External Audit')

@section('content')
@include('layouts.sidebar')

<div class="lg:ml-20 min-h-screen flex flex-col bg-slate-50">
    @include('layouts.header')

    <main class="flex-1 p-3 sm:p-6">
        <!-- Page Title & Header Actions -->
        <div class="mb-4 sm:mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4">
                <a href="{{ route('external_audit') }}"
                    class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-blue-50 border border-blue-200 text-blue-600 hover:bg-blue-100 hover:text-blue-700 transition-all duration-200">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-700">External Audit</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Corrective Action Report Preview & Submission for External Audit</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold transition-all text-sm cursor-pointer opacity-90 hover:opacity-100">
                    <i class="fa-solid fa-file-excel text-base"></i>
                    Export Excel
                </button>
            </div>
        </div>

        @php
            $canEditFinding = $canEditFinding ?? false;
            $canEditActionPlan = $canEditActionPlan ?? false;
            $findingInputClass = $canEditFinding
                ? 'text-slate-700 bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500'
                : 'text-slate-500 bg-slate-100 cursor-not-allowed select-none';
            $actionInputClass = $canEditActionPlan
                ? 'text-slate-700 bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500'
                : 'text-slate-500 bg-slate-100 cursor-not-allowed select-none';
        @endphp

        <form id="externalAuditForm" action="{{ isset($audit) ? route('external_audit.update', $audit->id) : route('external_audit.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if (isset($audit))
                @method('PUT')
            @endif
            <!-- Combined Finding Details Card -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-8 space-y-8">

                <!-- Section 1: Finding General Information -->
                <div>
                    <h2 class="text-lg font-bold text-slate-800 mb-5 pb-2 border-b border-slate-100">
                        Finding Information
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-6">
                        <!-- CAR Number -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">CAR / Request Number <span class="text-red-500">*</span></label>
                            <input type="text" name="req_number" value="{{ old('req_number', $audit->req_number ?? $generatedReqNumber ?? '') }}" disabled class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none text-slate-500 bg-slate-100 cursor-not-allowed select-none" placeholder="EXT-CAR-2026-001">
                        </div>

                        <!-- Finding Category -->
                        @php
                            $selectedCategory = old('finding_category', $audit->finding_category ?? '');
                        @endphp
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Finding Category <span class="text-red-500">*</span></label>
                            <x-searchable-select
                                name="finding_category"
                                id="findingCategory"
                                label="Finding Category"
                                hideLabel="true"
                                :disabled="!$canEditFinding"
                                updateEvent="update-finding-category"
                                :initialOptions="[
                                    ['id' => 'OK', 'name' => 'OK'],
                                    ['id' => 'OFI', 'name' => 'OFI'],
                                    ['id' => 'Minor', 'name' => 'Minor'],
                                    ['id' => 'Mayor', 'name' => 'Mayor']
                                ]" />
                        </div>

                        <!-- Date Created -->
                        @php
                            $reportDateVal = old('report_date', $audit->report_date ?? now()->format('Y-m-d'));
                            $dueDateVal = old('due_date', $audit->due_date ?? now()->addWeeks(2)->format('Y-m-d'));
                            $reportDateDisplay = $reportDateVal ? \Carbon\Carbon::parse($reportDateVal)->format('d M Y') : '';
                            $dueDateDisplay = $dueDateVal ? \Carbon\Carbon::parse($dueDateVal)->format('d M Y') : '';
                        @endphp
                        <div class="flex flex-col gap-1 sm:gap-1.5 relative">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Report Date <span class="text-red-500">*</span></label>
                            <input type="hidden" id="report_date" name="report_date" value="{{ $reportDateVal }}" @disabled(!$canEditFinding)>
                            <input type="date" id="report_date_picker" value="{{ $reportDateVal }}" class="sr-only" @disabled(!$canEditFinding)>
                            <input type="text" id="report_date_display" value="{{ $reportDateDisplay }}" readonly @disabled(!$canEditFinding)
                                @if ($canEditFinding) onclick="const p = document.getElementById('report_date_picker'); p.showPicker ? p.showPicker() : p.click();" @endif
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $canEditFinding ? 'cursor-pointer' : '' }} {{ $findingInputClass }}">
                        </div>

                        <!-- Auditor -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Auditor <span class="text-red-500">*</span></label>
                            <input type="text" name="auditor" value="{{ old('auditor', $audit->auditor ?? '') }}" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $findingInputClass }}" placeholder="Auditor Eksternal (SGS / TUV)">
                        </div>

                        <!-- Due Date -->
                        <div class="flex flex-col gap-1 sm:gap-1.5 relative">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Due Date <span class="text-red-500">*</span></label>
                            <input type="hidden" id="due_date" name="due_date" value="{{ $dueDateVal }}" @disabled(!$canEditFinding)>
                            <input type="date" id="due_date_picker" value="{{ $dueDateVal }}" class="sr-only" @disabled(!$canEditFinding)>
                            <input type="text" id="due_date_display" value="{{ $dueDateDisplay }}" readonly @disabled(!$canEditFinding)
                                @if ($canEditFinding) onclick="const p = document.getElementById('due_date_picker'); p.showPicker ? p.showPicker() : p.click();" @endif
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $canEditFinding ? 'cursor-pointer' : '' }} {{ $findingInputClass }}">
                        </div>

                        <!-- External -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">External <span class="text-red-500">*</span></label>
                            <input type="text" name="audit_source" value="{{ old('audit_source', $audit->audit_source ?? '') }}" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $findingInputClass }}" placeholder="External Audit">
                        </div>

                        <!-- Department Auditee -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Department Auditee</label>
                            <input type="text" name="department_auditee" value="{{ old('department_auditee', $audit->department_auditee ?? '') }}" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $findingInputClass }}" placeholder="e.g. Production / QA">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Requirement & Clause Standards -->
                <div class="border-t border-slate-100 pt-6">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-6">
                        <!-- Requirement No -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Requirement No.</label>
                            <input type="text" name="requirement_no" value="{{ old('requirement_no', $audit->requirement_no ?? '') }}" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $findingInputClass }}" placeholder="e.g. 8.5.1">
                        </div>
                        <!-- Clause Title -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Clause Title</label>
                            <input type="text" name="clause_title" value="{{ old('clause_title', $audit->clause_title ?? '') }}" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none {{ $findingInputClass }}" placeholder="e.g. Control of production and service provision">
                        </div>
                        <!-- Auditee -->
                        @php
                            $selectedAuditee = old('auditee', $audit->auditee ?? '');
                        @endphp
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Auditee</label>
                            <x-searchable-select
                                name="auditee"
                                id="auditee"
                                label="Auditee"
                                hideLabel="true"
                                :disabled="!$canEditFinding"
                                apiUrl="{{ route('internal_audit.get_users') }}"
                                updateEvent="update-auditee"
                                :initialOptions="!empty($selectedAuditee) ? [['id' => $selectedAuditee, 'name' => $selectedAuditee]] : []" />
                        </div>
                        <!-- Check Item -->
                        <div class="flex flex-col gap-1 sm:gap-1.5 col-span-2 sm:col-span-3">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Check Item</label>
                            <textarea name="check_item" rows="2" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none resize-y {{ $findingInputClass }}" placeholder="Verifikasi kelengkapan dokumen kerja standar operasional dan kepatuhan monitoring di area produksi">{{ old('check_item', $audit->check_item ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Clause Description & Finding Evidence Details -->
                <div class="border-t border-slate-100 pt-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                        <!-- Clause Description -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Clause Description / Klausul</label>
                            <textarea name="clause_text" rows="4" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none resize-y leading-relaxed {{ $findingInputClass }}" placeholder="The organization shall implement production and service provision under controlled conditions including documented information that defines characteristics of products and activities to be performed.">{{ old('clause_text', $audit->clause_text ?? '') }}</textarea>
                        </div>
                        <!-- Finding Evidence Details -->
                        <div class="flex flex-col gap-1 sm:gap-1.5">
                            <label class="text-slate-600 font-semibold text-[11px] sm:text-xs tracking-wider">Finding Evidence Details</label>
                            <textarea name="finding" rows="4" @disabled(!$canEditFinding) class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs sm:text-sm outline-none resize-y leading-relaxed {{ $findingInputClass }}" placeholder="Ditemukan beberapa lembar instruksi kerja (IK) belum di-update ke revisi terbaru pada stasiun kerja Line 2.">{{ old('finding', $audit->finding ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Plan Form Card -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-8 space-y-8 mt-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-800 mb-5 pb-2 border-b border-slate-100">
                        Action Plan & Analysis
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Left Column: Why 1 to Why 5 -->
                        <div class="flex flex-col gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Why 1 <span class="text-red-500">*</span></label>
                                <textarea name="why_one" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Why 1...">{{ old('why_one', $audit->why_one ?? '') }}</textarea>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Why 2 <span class="text-red-500">*</span></label>
                                <textarea name="why_two" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Why 2...">{{ old('why_two', $audit->why_two ?? '') }}</textarea>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Why 3 <span class="text-red-500">*</span></label>
                                <textarea name="why_three" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Why 3...">{{ old('why_three', $audit->why_three ?? '') }}</textarea>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Why 4</label>
                                <textarea name="why_four" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Why 4 (Optional)...">{{ old('why_four', $audit->why_four ?? '') }}</textarea>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Why 5</label>
                                <textarea name="why_five" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Why 5 (Optional)...">{{ old('why_five', $audit->why_five ?? '') }}</textarea>
                            </div>
                        </div>

                        <!-- Right Column: Root Cause & Analyzed By -->
                        <div class="flex flex-col gap-4 justify-start">
                            <!-- Root Cause -->
                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-slate-700 font-semibold text-xs tracking-wider">Root Cause <span class="text-red-500">*</span></label>
                                </div>
                                <div class="flex items-start gap-2 w-full">
                                    <div class="flex flex-col gap-1.5 w-full">
                                        <textarea name="root_cause" rows="5" style="min-height: 120px;" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter Root Cause...">{{ old('root_cause', $audit->root_cause ?? '') }}</textarea>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between mt-1">
                                    <div id="root_cause_preview" class="flex flex-wrap gap-2 items-center"></div>
                                    <div class="shrink-0">
                                        <input type="file" id="root_cause_file" name="root_cause_photo[]" multiple accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('root_cause_file').click()" @endif class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg text-xs font-semibold transition-all {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i> Upload File
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Analyzed by -->
                            <div class="flex flex-col gap-1.5">
                                <label class="text-slate-700 font-semibold text-xs tracking-wider">Analyzed by Auditee Superior <span class="text-red-500">*</span></label>
                                <input type="text" name="analyzed_by" value="{{ old('analyzed_by', $audit->analyzed_by ?? '') }}" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg text-sm outline-none {{ $actionInputClass }}" placeholder="Auditee Superior">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Corrective & Preventive Action Row-by-Row Grid Alignment -->
                <div class="border-t border-slate-100 pt-6">
                    <!-- Column Headers -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 border-b border-slate-100 pb-2 mb-4">
                        <!-- A. Corrective Action Header -->
                        <div class="flex flex-col gap-1">
                            <label class="text-slate-700 font-semibold text-sm tracking-wider">A. Corrective Action <span class="text-red-500">*</span></label>
                            <span class="text-slate-400 text-[10px] -mt-1 block italic">(Tindakan Darurat untuk mengatasi masalah)</span>
                        </div>
                        <!-- B. Preventive Action Header -->
                        <div class="flex flex-col gap-1">
                            <label class="text-slate-700 font-semibold text-sm tracking-wider">B. Preventive Action <span class="text-red-500">*</span></label>
                            <span class="text-slate-400 text-[10px] -mt-1 block italic">(Perbaikan yang harus segera dilakukan untuk menghilangkan akar penyebab)</span>
                        </div>
                    </div>

                    <!-- Row-by-Row Content -->
                    <div class="flex flex-col gap-6">
                        <!-- Row 1 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 items-start">
                            <!-- Corrective Row 1 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="corrective_action_one" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Corrective Action 1...">{{ old('corrective_action_one', $audit->corrective_action_one ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="corr_one_file" name="corrective_path_one" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('corr_one_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all relative {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                            <span class="text-red-500 absolute -top-2 -right-2 text-[10px] font-bold">*</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Preventive Row 1 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="preventive_action_one" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Preventive Action 1...">{{ old('preventive_action_one', $audit->preventive_action_one ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="prev_one_file" name="preventive_path_one" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('prev_one_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all relative {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                            <span class="text-red-500 absolute -top-2 -right-2 text-[10px] font-bold">*</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 items-start">
                            <!-- Corrective Row 2 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="corrective_action_two" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Corrective Action 2...">{{ old('corrective_action_two', $audit->corrective_action_two ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="corr_two_file" name="corrective_path_two" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('corr_two_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Preventive Row 2 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="preventive_action_two" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Preventive Action 2...">{{ old('preventive_action_two', $audit->preventive_action_two ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="prev_two_file" name="preventive_path_two" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('prev_two_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row 3 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 items-start">
                            <!-- Corrective Row 3 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="corrective_action_three" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Corrective Action 3...">{{ old('corrective_action_three', $audit->corrective_action_three ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="corr_three_file" name="corrective_path_three" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('corr_three_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Preventive Row 3 -->
                            <div class="flex flex-col gap-1 w-full">
                                <div class="flex items-center gap-2">
                                    <textarea name="preventive_action_three" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2 border border-slate-200 rounded-lg outline-none text-sm resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Preventive Action 3...">{{ old('preventive_action_three', $audit->preventive_action_three ?? '') }}</textarea>
                                    <div class="shrink-0">
                                        <input type="file" id="prev_three_file" name="preventive_path_three" accept="image/*,application/pdf" class="hidden" @disabled(!$canEditActionPlan)>
                                        <button type="button" @disabled(!$canEditActionPlan) @if ($canEditActionPlan) onclick="document.getElementById('prev_three_file').click()" @endif class="w-10 h-10 border border-dashed border-blue-300 bg-blue-50/50 text-blue-600 rounded-lg flex items-center justify-center transition-all {{ $canEditActionPlan ? 'hover:bg-blue-50 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" title="Take / Upload Photo or PDF">
                                            <i class="fas fa-camera text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes & Signatures -->
                <div class="border-t border-slate-100 pt-6">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 sm:gap-6">
                        <!-- Notes for A & B -->
                        <div class="flex flex-col gap-1.5 sm:col-span-2">
                            <label class="text-slate-700 font-semibold text-sm tracking-wider">Notes for A & B</label>
                            <textarea name="notes" rows="1" @disabled(!$canEditActionPlan) class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm outline-none resize-none overflow-hidden {{ $actionInputClass }}" placeholder="Enter verification notes...">{{ old('notes', $audit->notes ?? '') }}</textarea>
                        </div>

                        <!-- Auditee -->
                        <div class="flex flex-col gap-1.5 sm:col-span-1">
                            <label class="text-slate-700 font-semibold text-sm tracking-wider">Auditee</label>
                            <input type="text" name="auditee_name" value="{{ old('auditee_name', $audit->auditee_name ?? '') }}" @disabled(!$canEditActionPlan) class="w-full px-4 py-[9px] border border-slate-200 rounded-lg text-sm outline-none {{ $actionInputClass }}" placeholder="Auditee">
                        </div>

                        <!-- Auditee Superior -->
                        <div class="flex flex-col gap-1.5 sm:col-span-1">
                            <label class="text-slate-700 font-semibold text-sm tracking-wider">Auditee Superior</label>
                            <input type="text" name="auditee_superior_name" value="{{ old('auditee_superior_name', $audit->auditee_superior_name ?? '') }}" @disabled(!$canEditActionPlan) class="w-full px-4 py-[9px] border border-slate-200 rounded-lg text-sm outline-none {{ $actionInputClass }}" placeholder="Auditee Superior">
                        </div>
                    </div>

                    <!-- Signature Stamps Status Block -->
                    <div class="mt-8 grid grid-cols-3 gap-1.5 sm:gap-4 border-t border-slate-100 pt-6">
                        <!-- Prepare by -->
                        <div class="flex flex-col items-center justify-between p-1 sm:p-4 rounded-lg sm:rounded-xl border border-slate-200 bg-slate-50/50 text-center min-h-[90px] sm:min-h-[140px]">
                            <span class="text-[8px] sm:text-xs font-semibold text-slate-500 tracking-wider">Prepare by</span>
                            <div class="my-0.5 sm:my-2 select-none">
                                <div class="inline-flex items-center border-[0.5px] sm:border-2 border-slate-300 font-bold uppercase tracking-widest text-[6px] sm:text-sm bg-white overflow-hidden">
                                    <div class="px-0.5 sm:px-2 py-0.5 border-r-[0.5px] sm:border-r-2 border-slate-300 text-slate-400">
                                        <i class="fa-solid fa-clock text-[5px] sm:text-[11px]"></i>
                                    </div>
                                    <div class="px-0.5 sm:px-2 py-0.5 text-slate-400">
                                        PENDING
                                    </div>
                                </div>
                            </div>
                            <div class="text-[8px] sm:text-xs">
                                <p class="text-slate-400 font-medium truncate max-w-[55px] sm:max-w-none">Auditee</p>
                            </div>
                        </div>

                        <!-- Checked by -->
                        <div class="flex flex-col items-center justify-between p-1 sm:p-4 rounded-lg sm:rounded-xl border border-slate-200 bg-slate-50/50 text-center min-h-[90px] sm:min-h-[140px]">
                            <span class="text-[8px] sm:text-xs font-semibold text-slate-500 tracking-wider">Checked by</span>
                            <div class="my-0.5 sm:my-2 select-none">
                                <div class="inline-flex items-center border-[0.5px] sm:border-2 border-slate-300 font-bold uppercase tracking-widest text-[6px] sm:text-sm bg-white overflow-hidden">
                                    <div class="px-0.5 sm:px-2 py-0.5 border-r-[0.5px] sm:border-r-2 border-slate-300 text-slate-400">
                                        <i class="fa-solid fa-clock text-[5px] sm:text-[11px]"></i>
                                    </div>
                                    <div class="px-0.5 sm:px-2 py-0.5 text-slate-400">
                                        PENDING
                                    </div>
                                </div>
                            </div>
                            <div class="text-[8px] sm:text-xs">
                                <p class="text-slate-400 font-medium truncate max-w-[55px] sm:max-w-none">Superior</p>
                            </div>
                        </div>

                        <!-- Confirm by -->
                        <div class="flex flex-col items-center justify-between p-1 sm:p-4 rounded-lg sm:rounded-xl border border-slate-200 bg-slate-50/50 text-center min-h-[90px] sm:min-h-[140px]">
                            <span class="text-[8px] sm:text-xs font-semibold text-slate-500 tracking-wider">Confirm by</span>
                            <div class="my-0.5 sm:my-2 select-none">
                                <div class="inline-flex items-center border-[0.5px] sm:border-2 border-slate-300 font-bold uppercase tracking-widest text-[6px] sm:text-sm bg-white overflow-hidden">
                                    <div class="px-0.5 sm:px-2 py-0.5 border-r-[0.5px] sm:border-r-2 border-slate-300 text-slate-400">
                                        <i class="fa-solid fa-clock text-[5px] sm:text-[11px]"></i>
                                    </div>
                                    <div class="px-0.5 sm:px-2 py-0.5 text-slate-400">
                                        PENDING
                                    </div>
                                </div>
                            </div>
                            <div class="text-[8px] sm:text-xs">
                                <p class="text-slate-400 font-medium truncate max-w-[55px] sm:max-w-none">Auditor</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end gap-3 border-t border-slate-100 pt-6">
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold transition-all text-sm flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>{{ !$canEditActionPlan ? 'Save Finding Information' : 'Submit Action Report' }}</span>
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
    function syncSearchableSelects() {
        @if (!empty($selectedCategory))
            window.dispatchEvent(new CustomEvent('update-finding-category', { detail: { id: @json($selectedCategory), name: @json($selectedCategory) } }));
        @endif
        @if (!empty($selectedAuditee))
            window.dispatchEvent(new CustomEvent('update-auditee', { detail: { id: @json($selectedAuditee), name: @json($selectedAuditee) } }));
        @endif
    }

    document.addEventListener('alpine:initialized', syncSearchableSelects);
    window.addEventListener('load', syncSearchableSelects);

    document.addEventListener('DOMContentLoaded', function () {
        @if ($errors->any())
            if (typeof showCentralAlert === 'function') {
                showCentralAlert(@json($errors->first()), 'error');
            }
        @endif

        const reportDateInput = document.getElementById('report_date');
        const reportDatePicker = document.getElementById('report_date_picker');
        const reportDateDisplay = document.getElementById('report_date_display');
        const dueDateInput = document.getElementById('due_date');
        const dueDatePicker = document.getElementById('due_date_picker');
        const dueDateDisplay = document.getElementById('due_date_display');

        function formatDateDisplay(ymd, monthStyle) {
            if (!ymd) return '';
            const d = new Date(ymd + 'T00:00:00');
            if (isNaN(d.getTime())) return ymd;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: monthStyle, year: 'numeric' });
        }

        if (reportDatePicker && reportDateInput && reportDateDisplay) {
            reportDatePicker.addEventListener('change', function () {
                if (!this.value) return;
                reportDateInput.value = this.value;
                reportDateDisplay.value = formatDateDisplay(this.value, 'short');

                if (dueDateInput && dueDatePicker && dueDateDisplay) {
                    const d = new Date(this.value + 'T00:00:00');
                    if (!isNaN(d.getTime())) {
                        d.setDate(d.getDate() + 14);
                        const ymd = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                        dueDateInput.value = ymd;
                        dueDatePicker.value = ymd;
                        dueDateDisplay.value = formatDateDisplay(ymd, 'short');
                    }
                }
            });
        }

        if (dueDatePicker && dueDateInput && dueDateDisplay) {
            dueDatePicker.addEventListener('change', function () {
                if (!this.value) return;
                dueDateInput.value = this.value;
                dueDateDisplay.value = formatDateDisplay(this.value, 'short');
            });
        }

        const rootCauseInput = document.getElementById('root_cause_file');
        const rootCausePreview = document.getElementById('root_cause_preview');
        if (rootCauseInput && rootCausePreview) {
            rootCauseInput.addEventListener('change', function () {
                rootCausePreview.innerHTML = '';
                Array.from(this.files).forEach(file => {
                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center gap-1 px-2 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-medium';
                    badge.textContent = file.name;
                    rootCausePreview.appendChild(badge);
                });
            });
        }

        ['corr_one_file', 'corr_two_file', 'corr_three_file', 'prev_one_file', 'prev_two_file', 'prev_three_file'].forEach(id => {
            const input = document.getElementById(id);
            if (!input) return;
            input.addEventListener('change', function () {
                const btn = this.nextElementSibling;
                if (!btn) return;
                if (this.files.length > 0) {
                    btn.classList.remove('border-blue-300', 'bg-blue-50/50', 'hover:bg-blue-50', 'text-blue-600');
                    btn.classList.add('border-emerald-400', 'bg-emerald-50', 'hover:bg-emerald-100', 'text-emerald-600');
                    btn.title = this.files[0].name;
                } else {
                    btn.classList.remove('border-emerald-400', 'bg-emerald-50', 'hover:bg-emerald-100', 'text-emerald-600');
                    btn.classList.add('border-blue-300', 'bg-blue-50/50', 'hover:bg-blue-50', 'text-blue-600');
                    btn.title = 'Take / Upload Photo or PDF';
                }
            });
        });
    });
</script>
@endsection
