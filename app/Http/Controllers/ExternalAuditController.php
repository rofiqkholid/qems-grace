<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Support\GraceStorage;

class ExternalAuditController extends Controller
{
    /**
     * Resolve department-based section permissions for the authenticated user.
     * ICT: full access, QMS: Finding Information only, Others: Action Plan & Analysis only.
     */
    private function resolveAccessFlags(): array
    {
        $user = Auth::user();
        $isIct = NotificationController::isIctUser($user);

        $dept = strtoupper($user->department ?? '');
        if (empty($dept) && $user) {
            $deptVal = DB::table('t100_user_dept')->where('id_user', $user->id)->value('department');
            $dept = strtoupper($deptVal ?? '');
        }

        $isQms = str_contains($dept, 'QMS');

        return [
            'isIct' => $isIct,
            'isQms' => $isQms,
            'canEditFinding' => $isIct || $isQms,
            'canEditActionPlan' => $isIct || !$isQms,
        ];
    }

    /**
     * Display the External Audit list page.
     */
    public function index()
    {
        $flags = $this->resolveAccessFlags();

        return view('genba-biq-intr.external-audit.external-audit-list', [
            'canEditFinding' => $flags['canEditFinding'],
        ]);
    }

    /**
     * Server-side DataTables endpoint for External Audit list.
     */
    public function getData(Request $request)
    {
        $query = DB::table('CsAuditExternal');

        $totalRecords = (clone $query)->count();

        $status = $request->input('status');
        if ($status && strtolower($status) !== 'all') {
            $query->where('status', strtolower($status));
        }

        $searchValue = $request->input('search.value');
        if (!empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('req_number', 'like', "%{$searchValue}%")
                    ->orWhere('auditee', 'like', "%{$searchValue}%")
                    ->orWhere('department_auditee', 'like', "%{$searchValue}%")
                    ->orWhere('auditor', 'like', "%{$searchValue}%")
                    ->orWhere('finding_category', 'like', "%{$searchValue}%")
                    ->orWhere('clause_title', 'like', "%{$searchValue}%");
            });
        }

        $filteredRecords = (clone $query)->count();

        $columns = [
            1 => 'report_date',
            2 => 'req_number',
            3 => 'auditee',
            4 => 'department_auditee',
            5 => 'auditor',
            6 => 'finding_category',
            7 => 'status',
        ];

        $orderColIdx = (int) $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';

        if (isset($columns[$orderColIdx])) {
            $query->orderBy($columns[$orderColIdx], $orderDir);
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        if ($length > 0) {
            $query->offset($start)->limit($length);
        }

        $rows = $query->get()->map(function ($row) {
            $editUrl = route('external_audit.edit', $row->id);
            $deleteUrl = route('external_audit.destroy', $row->id);
            $csrf = csrf_field();
            $method = method_field('DELETE');

            $row->action = '
                <div class="flex items-center justify-center gap-2">
                    <a href="' . $editUrl . '" title="View" class="w-10 h-10 flex items-center justify-center rounded-xl bg-blue-50 text-blue-500 hover:bg-blue-100 hover:text-blue-600 transition-all duration-200">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path opacity="0.3" d="M10 4H21C21.6 4 22 4.4 22 5V7H10V4Z" fill="currentColor"></path>
                            <path opacity="0.3" d="M10.3 15.3L11 14.6L8.70002 12.3C8.30002 11.9 7.7 11.9 7.3 12.3C6.9 12.7 6.9 13.3 7.3 13.7L10.3 16.7C9.9 16.3 9.9 15.7 10.3 15.3Z" fill="currentColor"></path>
                            <path d="M10.4 3.60001L12 6H21C21.6 6 22 6.4 22 7V19C22 19.6 21.6 20 21 20H3C2.4 20 2 19.6 2 19V4C2 3.4 2.4 3 3 3H9.20001C9.70001 3 10.2 3.20001 10.4 3.60001ZM11.7 16.7L16.7 11.7C17.1 11.3 17.1 10.7 16.7 10.3C16.3 9.89999 15.7 9.89999 15.3 10.3L11 14.6L8.70001 12.3C8.30001 11.9 7.69999 11.9 7.29999 12.3C6.89999 12.7 6.89999 13.3 7.29999 13.7L10.3 16.7C10.5 16.9 10.8 17 11 17C11.2 17 11.5 16.9 11.7 16.7Z" fill="currentColor"></path>
                        </svg>
                    </a>
                    <button type="button" onclick="openDeleteModal(' . $row->id . ')" title="Delete" class="w-10 h-10 flex items-center justify-center rounded-xl bg-red-50 text-red-500 hover:bg-red-100 hover:text-red-600 transition-all duration-200 cursor-pointer">
                        <span class="flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-600" viewBox="0 0 24 24" fill="none">
                                <path opacity="0.3" d="M5 9C5 8.44772 5.44772 8 6 8H18C18.5523 8 19 8.44772 19 9V18C19 19.6569 17.6569 21 16 21H8C6.34315 21 5 19.6569 5 18V9Z" fill="currentColor"/>
                                <path d="M5 5C5 4.44772 5.44772 4 6 4H18C18.5523 4 19 4.44772 19 5V7H5V5Z" fill="currentColor"/>
                                <path d="M9 4C9 3.44772 9.44772 3 10 3H14C14.5523 3 15 3.44772 15 4V4H9V4Z" fill="currentColor"/>
                            </svg>
                        </span>
                    </button>
                </div>
            ';

            return $row;
        });

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $rows,
        ]);
    }

    /**
     * Fetch clause detail (check_item / clause_text) for selected requirement_no & clause_title.
     */
    public function getClauseDetail(Request $request)
    {
        $clauseTitle = $request->input('clause_title');
        $requirementNo = $request->input('requirement_no');

        $query = DB::table('CsKlausul');
        if ($requirementNo) {
            $query->where('clause_no', $requirementNo);
        }
        if ($clauseTitle) {
            $query->where('clause_title', $clauseTitle);
        }

        $clause = $query->first();

        return response()->json([
            'check_item' => $clause->clauses ?? '',
            'clause_text' => $clause->clauses ?? '',
        ]);
    }

    /**
     * Display the External Audit create form page.
     */
    public function create()
    {
        $flags = $this->resolveAccessFlags();
        if (!$flags['canEditFinding']) {
            return redirect()->route('external_audit')->with('error', 'Hanya departemen QMS atau ICT yang dapat membuat temuan External Audit.');
        }

        $nextId = (DB::table('CsAuditExternal')->max('id') ?? 0) + 1;
        $generatedReqNumber = 'EXT-CAR-' . now()->format('Ymd') . '-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

        return view('genba-biq-intr.external-audit.external-audit', [
            'audit' => null,
            'generatedReqNumber' => $generatedReqNumber,
            'canEditFinding' => $flags['canEditFinding'],
            'canEditActionPlan' => $flags['canEditActionPlan'],
        ]);
    }

    /**
     * Display the External Audit edit form page.
     */
    public function edit($id)
    {
        $audit = DB::table('CsAuditExternal')->where('id', $id)->first();
        if (!$audit) {
            return redirect()->route('external_audit')->with('error', 'Data External Audit tidak ditemukan.');
        }

        $flags = $this->resolveAccessFlags();

        return view('genba-biq-intr.external-audit.external-audit', [
            'audit' => $audit,
            'canEditFinding' => $flags['canEditFinding'],
            'canEditActionPlan' => $flags['canEditActionPlan'],
        ]);
    }

    /**
     * Store a newly created External Audit record in CsAuditExternal.
     */
    public function store(Request $request)
    {
        $flags = $this->resolveAccessFlags();
        if (!$flags['canEditFinding']) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Hanya departemen QMS atau ICT yang dapat membuat temuan External Audit.'], 403);
            }
            return redirect()->route('external_audit')->with('error', 'Hanya departemen QMS atau ICT yang dapat membuat temuan External Audit.');
        }

        $validated = $this->validateAuditRequest($request, true, $flags['canEditActionPlan']);

        $now = now();
        $insertData = array_merge(
            $this->mapFindingData($validated),
            $flags['canEditActionPlan']
                ? $this->mapActionPlanData($validated, $this->processAllUploads($request))
                : [],
            [
                'status' => 'submitted',
                'prepared_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $id = DB::table('CsAuditExternal')->insertGetId($insertData);

        $generatedReqNumber = 'EXT-CAR-' . $now->format('Ymd') . '-' . str_pad($id, 3, '0', STR_PAD_LEFT);
        DB::table('CsAuditExternal')->where('id', $id)->update([
            'req_number' => $generatedReqNumber,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'id' => $id,
                'message' => 'Data External Audit berhasil disimpan.',
            ]);
        }

        return redirect()->route('external_audit')->with('success', 'Data External Audit berhasil disimpan.');
    }

    /**
     * Update an existing External Audit record in CsAuditExternal.
     */
    public function update(Request $request, $id)
    {
        $audit = DB::table('CsAuditExternal')->where('id', $id)->first();
        if (!$audit) {
            return redirect()->route('external_audit')->with('error', 'Data External Audit tidak ditemukan.');
        }

        $flags = $this->resolveAccessFlags();
        $validated = $this->validateAuditRequest($request, $flags['canEditFinding'], $flags['canEditActionPlan']);

        $updateData = ['updated_at' => now()];

        if ($flags['canEditFinding']) {
            $updateData = array_merge($updateData, $this->mapFindingData($validated));
        }

        if ($flags['canEditActionPlan']) {
            $uploadedPaths = $this->processAllUploads($request, $audit);
            $updateData = array_merge($updateData, $this->mapActionPlanData($validated, $uploadedPaths));
        }

        DB::table('CsAuditExternal')
            ->where('id', $id)
            ->update($updateData);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'id' => $id,
                'message' => 'Data External Audit berhasil diperbarui.',
            ]);
        }

        return redirect()->route('external_audit')->with('success', 'Data External Audit berhasil diperbarui.');
    }

    /**
     * Delete an External Audit record from CsAuditExternal.
     */
    public function destroy(Request $request, $id)
    {
        $audit = DB::table('CsAuditExternal')->where('id', $id)->first();
        if (!$audit) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
            }
            return redirect()->route('external_audit')->with('error', 'Data External Audit tidak ditemukan.');
        }

        $fileColumns = [
            'root_cause_path',
            'corrective_path_one',
            'corrective_path_two',
            'corrective_path_three',
            'preventive_path_one',
            'preventive_path_two',
            'preventive_path_three',
        ];

        foreach ($fileColumns as $col) {
            if (!empty($audit->$col)) {
                foreach (explode(',', $audit->$col) as $path) {
                    GraceStorage::delete(trim($path));
                }
            }
        }

        DB::table('CsAuditExternal')->where('id', $id)->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Data External Audit berhasil dihapus.']);
        }

        return redirect()->route('external_audit')->with('success', 'Data External Audit berhasil dihapus.');
    }

    private function validateAuditRequest(Request $request, bool $validateFinding = true, bool $validateActionPlan = true): array
    {
        $rules = [];

        if ($validateFinding) {
            $rules = array_merge($rules, [
                'req_number' => 'nullable|string|max:255',
                'finding_category' => 'required|string|max:255',
                'report_date' => 'required|date',
                'auditor' => 'required|string|max:255',
                'due_date' => 'required|date',
                'audit_source' => 'required|string|max:255',
                'department_auditee' => 'nullable|string|max:255',

                'requirement_no' => 'nullable|string|max:255',
                'clause_title' => 'nullable|string|max:255',
                'auditee' => 'nullable|string|max:255',
                'check_item' => 'nullable|string',

                'clause_text' => 'nullable|string',
                'finding' => 'nullable|string',
            ]);
        }

        if ($validateActionPlan) {
            $rules = array_merge($rules, [
                'why_one' => 'required|string',
                'why_two' => 'required|string',
                'why_three' => 'required|string',
                'why_four' => 'nullable|string',
                'why_five' => 'nullable|string',
                'root_cause' => 'required|string',
                'analyzed_by' => 'required|string|max:255',

                'corrective_action_one' => 'required|string',
                'corrective_action_two' => 'nullable|string',
                'corrective_action_three' => 'nullable|string',

                'preventive_action_one' => 'required|string',
                'preventive_action_two' => 'nullable|string',
                'preventive_action_three' => 'nullable|string',

                'notes' => 'nullable|string',
                'auditee_name' => 'nullable|string|max:255',
                'auditee_superior_name' => 'nullable|string|max:255',

                'root_cause_photo.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'corrective_path_one' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'corrective_path_two' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'corrective_path_three' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'preventive_path_one' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'preventive_path_two' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
                'preventive_path_three' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            ]);
        }

        return $request->validate($rules);
    }

    private function processAllUploads(Request $request, $existingAudit = null): array
    {
        $fileFields = [
            'root_cause_path' => ['input' => 'root_cause_photo', 'prefix' => 'ext_root_cause_'],
            'corrective_path_one' => ['input' => 'corrective_path_one', 'prefix' => 'ext_corr_one_'],
            'corrective_path_two' => ['input' => 'corrective_path_two', 'prefix' => 'ext_corr_two_'],
            'corrective_path_three' => ['input' => 'corrective_path_three', 'prefix' => 'ext_corr_three_'],
            'preventive_path_one' => ['input' => 'preventive_path_one', 'prefix' => 'ext_prev_one_'],
            'preventive_path_two' => ['input' => 'preventive_path_two', 'prefix' => 'ext_prev_two_'],
            'preventive_path_three' => ['input' => 'preventive_path_three', 'prefix' => 'ext_prev_three_'],
        ];

        $uploadedPaths = [];
        foreach ($fileFields as $column => $config) {
            $newPaths = $this->storeEvidenceFiles($request, $config['input'], $config['prefix']);
            $uploadedPaths[$column] = $newPaths ?? ($existingAudit->$column ?? null);
        }

        return $uploadedPaths;
    }

    private function mapFindingData(array $validated): array
    {
        return [
            'finding_category' => $validated['finding_category'] ?? null,
            'report_date' => $validated['report_date'] ?? null,
            'auditor' => $validated['auditor'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'audit_source' => $validated['audit_source'] ?? null,
            'department_auditee' => $validated['department_auditee'] ?? null,

            'requirement_no' => $validated['requirement_no'] ?? null,
            'clause_title' => $validated['clause_title'] ?? null,
            'auditee' => $validated['auditee'] ?? null,
            'check_item' => $validated['check_item'] ?? null,

            'clause_text' => $validated['clause_text'] ?? null,
            'finding' => $validated['finding'] ?? null,
        ];
    }

    private function mapActionPlanData(array $validated, array $uploadedPaths): array
    {
        return [
            'why_one' => $validated['why_one'] ?? null,
            'why_two' => $validated['why_two'] ?? null,
            'why_three' => $validated['why_three'] ?? null,
            'why_four' => $validated['why_four'] ?? null,
            'why_five' => $validated['why_five'] ?? null,
            'root_cause' => $validated['root_cause'] ?? null,
            'root_cause_path' => $uploadedPaths['root_cause_path'],
            'analyzed_by' => $validated['analyzed_by'] ?? null,

            'corrective_action_one' => $validated['corrective_action_one'] ?? null,
            'corrective_path_one' => $uploadedPaths['corrective_path_one'],
            'corrective_action_two' => $validated['corrective_action_two'] ?? null,
            'corrective_path_two' => $uploadedPaths['corrective_path_two'],
            'corrective_action_three' => $validated['corrective_action_three'] ?? null,
            'corrective_path_three' => $uploadedPaths['corrective_path_three'],

            'preventive_action_one' => $validated['preventive_action_one'] ?? null,
            'preventive_path_one' => $uploadedPaths['preventive_path_one'],
            'preventive_action_two' => $validated['preventive_action_two'] ?? null,
            'preventive_path_two' => $uploadedPaths['preventive_path_two'],
            'preventive_action_three' => $validated['preventive_action_three'] ?? null,
            'preventive_path_three' => $uploadedPaths['preventive_path_three'],

            'notes' => $validated['notes'] ?? null,
            'auditee_name' => $validated['auditee_name'] ?? null,
            'auditee_superior_name' => $validated['auditee_superior_name'] ?? null,
        ];
    }

    /**
     * Save one or more uploaded evidence files to public/evidence-photo and return comma-separated paths.
     */
    private function storeEvidenceFiles(Request $request, string $inputName, string $prefix): ?string
    {
        if (!$request->hasFile($inputName)) {
            return null;
        }

        $destination = GraceStorage::ensureDir('evidence-photo');

        $files = $request->file($inputName);
        if (!is_array($files)) {
            $files = [$files];
        }

        $paths = [];
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $fileName = $prefix . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($destination, $fileName);
                $paths[] = 'evidence-photo/' . $fileName;
            }
        }

        return !empty($paths) ? implode(',', $paths) : null;
    }
}
