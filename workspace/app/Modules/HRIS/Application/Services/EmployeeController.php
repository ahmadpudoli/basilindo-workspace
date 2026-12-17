<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\HRIS\Domain\Models\Employee;
use Core\Models\Company;
use Core\Models\OrganizationUnit;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Employee::class);
        $companies = $request->boolean('partial') ? collect() : Company::query()->operationalFor($request->user())->orderBy('name')->get();
        $companyIds = array_values(array_filter(array_map('intval', (array) $request->input('company_ids', []))));
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['full_name', 'employee_number', 'company_id', 'status', 'created_at'], true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $query = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $status = in_array($request->string('status')->toString(), ['active', 'inactive', 'archived'], true) ? $request->string('status')->toString() : '';
        $employees = Employee::query()->visibleTo($request->user())->with(['company', 'manager', 'organizationUnit'])->withCount(['leaveRequests', 'subordinates'])
            ->when($query !== '', fn ($q) => $q->where(fn ($builder) => $builder->where('full_name', 'ilike', "%{$query}%")->orWhere('employee_number', 'ilike', "%{$query}%")))
            ->when($companyIds !== [], fn ($q) => $q->whereIn('company_id', $companyIds))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy($sort, $direction)->orderByDesc('id')->paginate($perPage)->withQueryString();
        $data = compact('employees', 'companies', 'companyIds', 'sort', 'direction', 'perPage', 'query', 'status');

        if ($request->boolean('partial')) {
            return response()->json(['html' => view('modules.partials.hris-employees-table', $data)->render()]);
        }

        return view('modules.hris-employees-enhanced', $data);
    }

    public function create(Request $request): View { Gate::authorize('create', Employee::class); return view('modules.hris-employee-form-enhanced', ['employee' => new Employee(['status' => 'active']), 'companies' => Company::query()->operationalFor($request->user())->orderBy('name')->get(), 'organizationUnits' => OrganizationUnit::query()->visibleTo($request->user())->where('status', 'active')->with('company')->orderBy('name')->get(), 'managers' => Employee::query()->visibleTo($request->user())->where('status', 'active')->orderBy('full_name')->get()]); }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Employee::class);
        $data = $request->validated();
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($data['company_id'])->exists(), 403);
        $employee = Employee::create($data);

        if ($request->boolean('save_and_add_new')) {
            return redirect()->route('workspace.hris.employees.create')->with('employee_save_success', "Karyawan {$employee->full_name} berhasil disimpan. Silakan tambah karyawan berikutnya.");
        }

        return redirect()->route('workspace.hris.employees')->with('employee_save_success', "Karyawan {$employee->full_name} berhasil disimpan.");
    }

    public function edit(Request $request, Employee $employee): View
    {
        Gate::authorize('update', $employee);
        return view('modules.hris-employee-form-enhanced', ['employee' => $employee, 'companies' => Company::query()->operationalFor($request->user())->orderBy('name')->get(), 'organizationUnits' => OrganizationUnit::query()->visibleTo($request->user())->where('status', 'active')->with('company')->orderBy('name')->get(), 'managers' => Employee::query()->visibleTo($request->user())->where('status', 'active')->where('id', '!=', $employee->getKey())->orderBy('full_name')->get()]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);
        $data = $request->validated();
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($data['company_id'])->exists(), 403);
        $employee->update($data);
        return redirect()->route('workspace.hris.employees.edit', $employee)->with('employee_save_success', "Data karyawan {$employee->full_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('delete', $employee);
        if ($employee->leaveRequests()->exists() || $employee->overtimeRequests()->exists() || $employee->subordinates()->exists() || $employee->paymentAccounts()->exists()) {
            $employee->update(['status' => 'archived']);
            return back()->with('status', "Karyawan {$employee->full_name} memiliki relasi dan dipindahkan ke arsip.");
        }
        $employee->delete();
        return back()->with('status', "Karyawan {$employee->full_name} berhasil dihapus.");
    }
}
