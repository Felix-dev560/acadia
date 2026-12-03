<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Cloudinary\Cloudinary; // Native SDK

class ResourceController extends Controller
{
    // --- PUBLIC ENDPOINTS ---

    public function index(Request $request)
    {
        // Start the query, only showing approved resources
        $query = Resource::with(['user:id,name', 'institution:id,name', 'department:id,name'])
            ->where('status', 'approved');

        // Apply Filters
        if ($request->has('institution_id')) {
            $query->where('institution_id', $request->institution_id);
        }
        
        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Apply Search (Course Code or Title)
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                  ->orWhere('course_code', 'ilike', "%{$search}%");
            });
        }

        // Paginate the results (15 per page) and sort by newest
        $resources = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Resources retrieved successfully',
            'data' => $resources
        ]);
    }

    public function show($id)
    {
        $resource = Resource::with(['user:id,name', 'institution:id,name', 'department:id,name'])
            ->where('status', 'approved')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Resource retrieved successfully',
            'data' => $resource
        ]);
    }

    public function download($id)
    {
        $resource = Resource::where('status', 'approved')->findOrFail($id);
        
        // Increment the download counter
        $resource->increment('download_count');

        return response()->json([
            'success' => true,
            'message' => 'Download link generated',
            'data' => [
                'file_url' => $resource->file_url,
                'download_count' => $resource->download_count
            ]
        ]);
    }

    // --- PROTECTED ENDPOINTS (Requires Bearer Token) ---

    public function store(Request $request)
    {
        // 1. Validate the request
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'course_code' => 'nullable|string|max:50',
            'type' => 'required|string|in:past_question,handout,note',
            'level' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'institution_id' => 'nullable|exists:institutions,id',
            'department_id' => 'nullable|exists:departments,id',
            'file' => 'required|file|mimes:pdf,doc,docx,ppt,pptx|max:10240', // Max 10MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // 2. Upload the file using the native Cloudinary SDK
            $cloudinary = new Cloudinary(config('cloudinary.cloud_url'));
            
            $uploadedFile = $cloudinary->uploadApi()->upload($request->file('file')->getRealPath(), [
                'folder' => 'acadia_resources',
                'resource_type' => 'auto'
            ]);

            // 3. Save the metadata to Supabase
            $resource = Resource::create([
                'user_id' => $request->user()->id,
                'institution_id' => $request->institution_id,
                'department_id' => $request->department_id,
                'title' => $request->title,
                'course_code' => $request->course_code,
                'type' => $request->type,
                'level' => $request->level,
                'description' => $request->description,
                'file_url' => $uploadedFile['secure_url'], // Native SDK returns an array
                'file_public_id' => $uploadedFile['public_id'],
                'status' => 'approved', 
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Resource uploaded successfully',
                'data' => $resource
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'File upload failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
