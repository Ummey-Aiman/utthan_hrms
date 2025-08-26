<?php

namespace App\Http\Controllers\Admin; // This should be your correct namespace

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Holiday;
use Carbon\Carbon;
use App\Models\EmployeetypeModel;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\HolidayImport;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelFormat;


class HolidaysController extends Controller
{
    public function index()
    {
        $holidays = Holiday::orderBy('id', 'desc')->get();
        return view('admin.holidays.holidays_list', compact('holidays'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'type' => 'required|in:public,optional',
            'description' => 'nullable|string|max:500',
        ]);

        $year = date('Y', strtotime($request->date));

        Holiday::create([
            'name' => $request->name,
            'date' => $request->date,
            'type' => $request->type,
            'description' => $request->description,
            'year' => $year,
        ]);

        return redirect()->route('holidays_list')->with('success', 'Holiday added successfully!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'type' => 'required|in:public,optional',
            'description' => 'nullable|string|max:500',
        ]);

        $holiday = Holiday::findOrFail($id);
        $year = date('Y', strtotime($request->date));

        $holiday->update([
            'name' => $request->name,
            'date' => $request->date,
            'type' => $request->type,
            'description' => $request->description,
            'year' => $year,
        ]);

        return redirect()->route('holidays_list')->with('success', 'Holiday updated successfully!');
    }

    public function destroy($id)
    {
        Holiday::findOrFail($id)->delete();
        return redirect()->route('holidays_list')->with('success', 'Holiday deleted successfully!');
    }

public function getEvents(Request $request)
{
    $month = $request->get('month');
    $year = $request->get('year');

    $events = [];

    $employeeType = null;
    if (auth()->guard('employee')->check()) {
        $employeeType = auth()->guard('employee')->user()->employee_type;
    }

    $holidays = Holiday::query()
        ->when($month, fn($q) => $q->whereMonth('date', $month))
        ->when($year, fn($q) => $q->whereYear('date', $year))
        ->get();

    foreach ($holidays as $holiday) {
        $date = \Carbon\Carbon::parse($holiday->date)->toDateString();
        $type = strtolower($holiday->type);

        $color = match ($type) {
            'public'   => '#28a745',
            'optional' => '#DAA520',
            default    => '#878ef5',
        };

        if ($employeeType && !in_array($employeeType, ['4', '5'])) {
            if (!in_array($type, ['public', 'optional'])) {
                continue;
            }
        }

        $events[] = [
            'title'       => $holiday->name,
            'start'       => $date,
            'description' => $holiday->description ?: '',
            'type'        => $type,
            'allDay'      => true,
            'color'       => 'transparent',
            'textColor'   => '#fff',
        ];

        $events[] = [
            'start'     => $date,
            'allDay'    => true,
            'display'   => 'background',
            'backgroundColor' => $color,
        ];
    }

    $showWeeklyOffs = !$employeeType || in_array($employeeType, ['4', '5']);

    if ($showWeeklyOffs) {
        $start = \Carbon\Carbon::create(2023, 1, 1);
        $end = \Carbon\Carbon::create(2025, 12, 31);

        while ($start->lte($end)) {
            $isSunday = $start->isSunday();
            $isSaturday = $start->isSaturday();
            $weekOfMonth = $start->copy()->weekOfMonth;

            $isSecondSaturday = $isSaturday && $weekOfMonth === 2;
            $isFourthSaturday = $isSaturday && $weekOfMonth === 4;

            if ($isSunday || $isSecondSaturday || $isFourthSaturday) {
                $dateStr = $start->toDateString();

                if (($month && $start->month != $month) || ($year && $start->year != $year)) {
                    $start->addDay();
                    continue;
                }

                if ($isSunday) {
                    $title = 'Sunday';
                    $desc = 'Weekly Off';
                } elseif ($isSecondSaturday) {
                    $title = ' 2nd Saturday';
                    $desc = '2nd Saturday';
                } elseif ($isFourthSaturday) {
                    $title = '4th Saturday';
                    $desc = '4th Saturday';
                }

                $events[] = [
                    'title'       => $title,
                    'start'       => $dateStr,
                    'description' => $desc,
                    'type'        => 'off',
                    'allDay'      => true,
                    'color'       => 'transparent',
                    'textColor'   => '#fff',
                ];

                $events[] = [
                    'start'     => $dateStr,
                    'allDay'    => true,
                    'display'   => 'background',
                    'backgroundColor' => '#979899',
                ];
            }

            $start->addDay();
        }
    }

    if ($request->ajax()) {
        return response()->json($events);
    }

    return view('admin.holidays.calendar', compact('events'));
}



   /*public function import(Request $request)
   {
        // Validate the file
        $request->validate([
            'csv_file' => 'required|mimes:csv,txt|max:2048', // File validation
        ]);
    
        // Handle file upload
        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();  // Get the file path to pass into the import method
    
        // Use Maatwebsite Excel package to read the CSV and import data
        try {
            Excel::import(new HolidayImport, $filePath);  // Import the file with the HolidayImport class
            return back()->with('success', 'Holidays imported successfully!');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to import holidays: ' . $e->getMessage());
    }

   }
    */

public function import(Request $request)
{
    // Validate the file
    $request->validate([
        'csv_file' => 'required|mimes:csv,txt|max:2048',
    ]);

    try {
        // Pass the file directly and explicitly set the file type
        Excel::import(new HolidayImport, $request->file('csv_file'), null, ExcelFormat::CSV);

        return back()->with('success', 'Holidays imported successfully!');
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to import holidays: ' . $e->getMessage());
    }
}


public function downloadCSV()
{
    $filePath = public_path('csv/holidays.csv');
    
    if (file_exists($filePath)) {
        return Response::download($filePath);
    }

    return redirect()->back()->with('error', 'File not found.');
}


public function show($id)
{
    $holiday = Holiday::findOrFail($id);
    return view('admin.holidays.show', compact('holiday'));
}


}






