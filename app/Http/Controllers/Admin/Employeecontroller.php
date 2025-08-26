<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Employees;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\File;

class Employeecontroller extends Controller
{
    public function employees(Request $request) {
        if ($request->ajax()) {
            $query = Employees::latest();

            if ($request->status) {
                $query->where('status', $request->status);
            }

            $data = $query->get();

            return DataTables::of($data)
                ->addColumn('profile_image', function ($row) {
                    return '<img src="'.asset($row->profile_image ?: 'images/employees.png').'" alt="Profile Image" class="rounded-circle" width="40" height="40">';
                })
                ->addColumn('status', function ($row) {
                    return $row->status == 'Y'
                        ? '<span class="badge badge-success d-inline-flex align-items-center badge-xs">
                               <i class="ti ti-point-filled me-1"></i>Active
                             </span>'
                        : '<span class="badge badge-danger d-inline-flex align-items-center badge-xs">
                               <i class="ti ti-point-filled me-1"></i>Inactive
                             </span>';
                })
                ->addColumn('action', function ($row) {
                    return '
                        <div class="action-icon d-inline-flex">
                            <a href="#" class="me-2 edit-employee" data-id="'.$row->id.'">
                                <i class="ti ti-edit"></i>
                            </a>
                            <a href="#" class="delete-employee" data-id="'.$row->id.'">
                                <i class="ti ti-trash"></i>
                            </a>
                            <a href="/employees/view/'.$row->id.'" class="delete-employee">
                                <i class="ti ti-eye"></i>
                            </a>
                        </div>
                    ';
                })
                ->rawColumns(['profile_image', 'status', 'action'])
                ->make(true);
        }

        $data['total_employee'] = Employees::count();
        $data['active_employee'] = Employees::where('status', 'Y')->count();
        $data['inactive_employee'] = Employees::where('status', 'N')->count();
        $data['today_joiner'] = Employees::whereDate('created_at', now()->toDateString())->count();

        return view('admin.employees.index', $data);
    }

    public function viewemployee($id){
        $row = Employees::findOrFail($id);
        return view('admin.employees.view', compact('row'));
    }

    public function deleteemployee($id)
    {
        $employee = Employees::findOrFail($id);

        if ($employee->profile_image && File::exists(public_path($employee->profile_image))) {
            File::delete(public_path($employee->profile_image));
        }

        $employee->delete();

        return response()->json(['success' => 'Employee deleted successfully'], 200);
    }
    
    public function storeemployee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'phone'          => 'required|numeric|digits:10|unique:employees,phone',
            'email'          => 'required|email|unique:employees,email',
            'password'       => 'required|string|min:6', // Password is required for new employees
            'gender'         => 'required|in:Male,Female,Other',
            'zip_code'       => 'required|string|max:20',
            'address'        => 'required|string|max:255',
            'district'       => 'required|string|max:255',
            'state'          => 'required|string|max:255',
            'village'        => 'nullable|string|max:255',
            'block'          => 'nullable|string|max:255',
            'hamlet'         => 'nullable|string|max:255',
            'status'         => 'required|in:Y,N',
            'profile_image'  => 'nullable|image|mimes:jpg,jpeg,png|max:4096',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $lastEmployee = Employees::latest('id')->first();
        $newIdNumber = $lastEmployee ? $lastEmployee->id + 1 : 1;
        $employeeId = 'EMP' . str_pad($newIdNumber, 6, '0', STR_PAD_LEFT);

        $imagePath = null;
        if ($request->hasFile('profile_image')) {
            $imageName = time() . '.' . $request->profile_image->extension();
            $request->profile_image->move(public_path('uploads/employees'), $imageName);
            $imagePath = 'uploads/employees/' . $imageName;
        }

        Employees::create([
            'employee_id' => $employeeId,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'profile_image' => $imagePath,
            'gender' => $request->gender,
            'zip_code' => $request->zip_code,
            'address' => $request->address,
            'district' => $request->district,
            'state' => $request->state,
            'village' => $request->village,
            'block' => $request->block,
            'hamlet' => $request->hamlet,
            'status' => $request->status,
        ]);

        return response()->json(['message' => 'Employee added successfully'], 201);
    }
    
    public function editemployee($id)
    {
        $employee = Employees::findOrFail($id);
        return response()->json($employee);
    }
    
    public function updateemployee(Request $request, $id)
    {
        $employee = Employees::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'phone'          => ['required', 'numeric', 'digits:10', Rule::unique('employees')->ignore($employee->id)],
            'email'          => ['required', 'email', Rule::unique('employees')->ignore($employee->id)],
            'password'       => 'nullable|string|min:6',
            'gender'         => 'required|in:Male,Female,Other',
            'zip_code'       => 'required|string|max:20',
            'address'        => 'required|string|max:255',
            'district'       => 'required|string|max:255',
            'state'          => 'required|string|max:255',
            'village'        => 'nullable|string|max:255',
            'block'          => 'nullable|string|max:255',
            'hamlet'         => 'nullable|string|max:255',
            'status'         => 'required|in:Y,N',
            'profile_image'  => 'nullable|image|mimes:jpg,jpeg,png|max:4096',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imagePath = $employee->profile_image;
        if ($request->hasFile('profile_image')) {
            if ($imagePath && File::exists(public_path($imagePath))) {
                File::delete(public_path($imagePath));
            }
            $imageName = time() . '.' . $request->profile_image->extension();
            $request->profile_image->move(public_path('uploads/employees'), $imageName);
            $imagePath = 'uploads/employees/' . $imageName;
        }

        $employee->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'profile_image' => $imagePath,
            'gender' => $request->gender,
            'zip_code' => $request->zip_code,
            'address' => $request->address,
            'district' => $request->district,
            'state' => $request->state,
            'village' => $request->village,
            'block' => $request->block,
            'hamlet' => $request->hamlet,
            'status' => $request->status,
            'password' => $request->filled('password') ? Hash::make($request->password) : $employee->password,
        ]);

        return response()->json(['message' => 'Employee updated successfully'], 200);
    }
}