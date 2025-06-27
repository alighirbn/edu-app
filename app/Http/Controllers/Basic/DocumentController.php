<?php

namespace App\Http\Controllers\Basic;

use App\Models\Basic\Employee\Document;
use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DocumentController extends Controller
{
    /**
     * Upload a document and associate it with an employee.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request)
    {
        // Validate input (no max size limit here — use PHP ini instead)
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,tiff',
        ]);

        try {
            if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
                return response()->json(['error' => 'Invalid or missing file'], 400);
            }

            // Get user_id from the authenticated user via the Bearer token
            $userId = Auth::id();

            if (!$userId) {
                return response()->json(['error' => 'Invalid or missing authentication token'], 401);
            }

            $file = $request->file('file');
            $employeeId = $request->input('employee_id');

            // Save file
            $path = $file->store("documents/{$employeeId}", 'public');

            // Save DB record
            $document = Document::create([
                'employee_id' => $employeeId,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'description' => $request->input('description', null),
                'user_id_create' => $userId, // Use user_id from token
            ]);

            return response()->json([
                'message' => 'Document uploaded successfully',
                'document_id' => $document->id,
                'file_url' => asset("storage/{$path}")
            ]);
        } catch (\Exception $e) {
            Log::error('Document upload failed: ' . $e->getMessage());
            return response()->json(['error' => 'Server error during upload'], 500);
        }
    }

    public function index($url_address)
    {
        $employee = Employee::where('url_address', $url_address)->first();
        if (!$employee) {
            return redirect()->back()->withErrors(['error' => 'Employee not found']);
        }

        $documents = Document::where('employee_id', $employee->id)->with('creator')->get();
        return view('basic.employee.documents.index', compact('documents', 'employee'));
    }
}
