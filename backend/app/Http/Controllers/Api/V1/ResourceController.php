<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Cloudinary\Cloudinary; // Using the native SDK directly

class ResourceController extends Controller
{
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
