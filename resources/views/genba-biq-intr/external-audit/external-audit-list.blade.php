@extends('layouts.app')

@section('title', 'External Audit')

@section('content')
@include('layouts.sidebar')

<!-- Main Content -->
<div class="lg:ml-20 min-h-screen flex flex-col bg-slate-50">
    @include('layouts.header')

    <!-- Page Content -->
    <main class="flex-1 p-6">
        <!-- Page Title -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-800">External Audit</h1>
            <p class="text-slate-500 mt-1">Manage External Audit Corrective Action Reports (CAR) and submissions</p>
        </div>

        <!-- Main Card -->
        <div class="bg-white rounded-lg border border-slate-200">
            <!-- Filter Section -->
            <div class="p-6 border-b border-slate-200 bg-slate-50/50">
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Search -->
                    <div class="flex-1 min-w-[200px]">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Search..."
                                class="w-full pl-10 pr-4 py-2 border border-slate-300 rounded-lg focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-sm outline-none bg-white">
                            <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        </div>
                    </div>

                    <!-- Spacer -->
                    <div class="flex-1"></div>

                    <!-- Create Button (QMS / ICT only) -->
                    @if ($canEditFinding ?? false)
                    <a href="{{ route('external_audit.create') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium transition-colors">
                        <i class="fa-solid fa-plus text-sm"></i>
                        Create
                    </a>
                    @endif
                </div>
            </div>

            <!-- Status Tabs -->
            <div class="grid grid-cols-3 border-b border-slate-200">
                <button type="button" id="btnAll" onclick="filterByStatus('All')"
                    class="status-tab py-4 px-6 text-sm font-medium text-blue-600 hover:text-blue-600 hover:bg-slate-50 transition-colors border-b-2 border-blue-600">
                    All
                </button>
                <button type="button" id="btnSubmitted" onclick="filterByStatus('submitted')"
                    class="status-tab py-4 px-6 text-sm font-medium text-slate-600 hover:text-blue-600 hover:bg-slate-50 transition-colors border-b-2 border-transparent">
                    Submitted
                </button>
                <button type="button" id="btnClosed" onclick="filterByStatus('closed')"
                    class="status-tab py-4 px-6 text-sm font-medium text-slate-600 hover:text-blue-600 hover:bg-slate-50 transition-colors border-b-2 border-transparent">
                    Closed
                </button>
            </div>

            <!-- Table Section -->
            <div class="p-6 overflow-x-auto">
                <table id="externalAuditTable" class="qms-table w-full min-w-[1000px]">
                    <thead>
                        <tr>
                            <th class="w-[5%] text-center">No</th>
                            <th class="w-[11%]">Report Date</th>
                            <th class="w-[15%]">CAR / Request No</th>
                            <th class="w-[16%]">Auditee</th>
                            <th class="w-[15%]">Department Auditee</th>
                            <th class="w-[14%]">Auditor</th>
                            <th class="w-[9%]">Category</th>
                            <th class="w-[8%]">Status</th>
                            <th class="w-[7%] text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                    </tbody>
                </table>
            </div>
            <!-- Data Count Component -->
            <x-data-table tableId="externalAuditTable" />
        </div>
    </main>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-slate-900/50 transition-opacity" onclick="closeDeleteModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl w-full max-w-sm transform transition-all">
            <div class="p-6 text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-triangle-exclamation text-2xl text-red-600"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 mb-2">Confirm Delete</h3>
                <p class="text-slate-500 text-sm">Are you sure you want to delete this External Audit record? This action cannot be undone.</p>
            </div>
            <div class="p-6 pt-0 flex gap-3">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 font-medium rounded-lg hover:bg-slate-200 transition-colors">Cancel</button>
                <button type="button" onclick="executeDelete()" class="flex-1 px-4 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors">Delete</button>
            </div>
        </div>
    </div>
</div>

<form id="deleteForm" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    let currentStatusFilter = 'All';
    let externalAuditTable = null;
    let deleteTargetId = null;

    function openDeleteModal(id) {
        deleteTargetId = id;
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        deleteTargetId = null;
        document.getElementById('deleteModal').classList.add('hidden');
    }

    function executeDelete() {
        if (!deleteTargetId) return;
        const form = document.getElementById('deleteForm');
        form.action = "{{ url('/external-audit') }}/" + deleteTargetId;
        form.submit();
    }

    function filterByStatus(status) {
        currentStatusFilter = status;

        document.querySelectorAll('.status-tab').forEach(btn => {
            btn.classList.remove('text-blue-600', 'border-blue-600');
            btn.classList.add('text-slate-600', 'border-transparent');
        });

        const activeBtnId = status === 'All' ? 'btnAll' : (status === 'submitted' ? 'btnSubmitted' : 'btnClosed');
        const activeBtn = document.getElementById(activeBtnId);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-600', 'border-transparent');
            activeBtn.classList.add('text-blue-600', 'border-blue-600');
        }

        if (externalAuditTable) {
            externalAuditTable.ajax.reload();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        externalAuditTable = $('#externalAuditTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('external_audit.data') }}",
                type: "POST",
                data: function (d) {
                    d._token = "{{ csrf_token() }}";
                    d.status = currentStatusFilter;
                }
            },
            dom: 'rtip',
            pageLength: 10,
            order: [],
            columns: [
                {
                    data: null,
                    orderable: false,
                    className: 'text-center text-sm text-slate-600',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'report_date',
                    className: 'text-sm text-slate-700',
                    render: function (data) {
                        if (!data) return '-';
                        const d = new Date(data);
                        if (isNaN(d.getTime())) return data;
                        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                    }
                },
                {
                    data: 'req_number',
                    className: 'text-sm font-medium text-slate-800',
                    render: function (data) {
                        return data || '-';
                    }
                },
                {
                    data: 'auditee',
                    className: 'text-sm text-slate-700',
                    render: function (data) {
                        return data || '-';
                    }
                },
                {
                    data: 'department_auditee',
                    className: 'text-sm text-slate-700',
                    render: function (data) {
                        return data || '';
                    }
                },
                {
                    data: 'auditor',
                    className: 'text-sm text-slate-700',
                    render: function (data) {
                        return data || '';
                    }
                },
                {
                    data: 'finding_category',
                    className: 'text-sm text-slate-700',
                    render: function (data) {
                        return data || '-';
                    }
                },
                {
                    data: 'status',
                    className: 'text-sm',
                    render: function (data) {
                        return `<span class="capitalize text-slate-700">${data || 'draft'}</span>`;
                    }
                },
                {
                    data: 'action',
                    orderable: false,
                    className: 'text-center'
                }
            ],
            language: {
                emptyTable: '<div class="text-center py-8 text-slate-500">No data available</div>',
                zeroRecords: '<div class="text-center py-8 text-slate-500">No data available</div>'
            }
        });

        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                externalAuditTable.search(this.value).draw();
            });
        }
    });
</script>
@endsection
