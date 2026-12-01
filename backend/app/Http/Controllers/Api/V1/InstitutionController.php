<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Institution;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\AcademicLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InstitutionController extends Controller
{
    // --- PUBLIC READ ENDPOINTS ---

    public function countries()
    {
        return response()->json([
            'success' => true,
            'data' => Country::where('is_active', true)->get()
        ]);
    }

    public function institutions()
    {
        return response()->json([
            'success' => true,
            'data' => Institution::with(['country', 'type'])->where('is_active', true)->get()
        ]);
    }

    public function faculties($institutionId)
    {
        return response()->json([
            'success' => true,
            'data' => Faculty::where('institution_id', $institutionId)->where('is_active', true)->get()
        ]);
    }

    public function departments($facultyId)
    {
        return response()->json([
            'success' => true,
            'data' => Department::where('faculty_id', $facultyId)->where('is_active', true)->get()
        ]);
    }

    public function academicLevels()
    {
        return response()->json([
            'success' => true,
            'data' => AcademicLevel::orderBy('sort_order')->get()
        ]);
    }

    // --- PROTECTED CROWDSOURCED CREATION ENDPOINTS ---

    public function storeInstitution(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            'institution_type_id' => 'required|exists:institution_types,id',
            'acronym' => 'nullable|string|max:20',
        ]);

        // Automatically generate a unique slug from the name
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = true;

        // Check if it already exists to prevent duplicates
        $institution = Institution::firstOrCreate(
            ['slug' => $validated['slug']],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Institution added successfully',
            'data' => $institution
        ], 201);
    }

    public function storeFaculty(Request $request)
    {
        $validated = $request->validate([
            'institution_id' => 'required|exists:institutions,id',
            'name' => 'required|string|max:255',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = true;

        $faculty = Faculty::firstOrCreate(
            ['institution_id' => $validated['institution_id'], 'slug' => $validated['slug']],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Faculty added successfully',
            'data' => $faculty
        ], 201);
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'faculty_id' => 'required|exists:faculties,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:20',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = true;

        $department = Department::firstOrCreate(
            ['faculty_id' => $validated['faculty_id'], 'slug' => $validated['slug']],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Department added successfully',
            'data' => $department
        ], 201);
    }
}
