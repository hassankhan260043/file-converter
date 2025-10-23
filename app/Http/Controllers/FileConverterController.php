<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DocumentConverter;

class FileConverterController extends Controller
{
    /**
     * Show converter UI
     */
    public function index()
    {
        return view('converter.index');
    }

    /**
     * Handle file upload and conversion
     */
    public function convert(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'to_format' => 'required|string',
        ]);

        $file = $request->file('file');
        $toFormat = strtolower($request->input('to_format'));
        $originalExt = strtolower($file->getClientOriginalExtension());

        // ✅ Store file safely inside storage/app/public/uploads
        $path = $file->store('uploads', 'public');
        $absolutePath = storage_path('app/public/' . $path);

        if (!file_exists($absolutePath)) {
            return back()->with('error', "Uploaded file not found: {$absolutePath}");
        }

        // ✅ All supported extensions (input or output)
        $supportedFormats = [
            'pdf', 'doc', 'docx', 'txt', 'rtf', 'odt',
            'xls', 'xlsx', 'csv',
            'ppt', 'pptx',
            'html', 'htm', 'xml', 'json',
            'md', 'log', 'ini', 'epub', 'tex'
        ];

        // ❌ Unsupported uploaded file
        if (!in_array($originalExt, $supportedFormats)) {
            return back()->with('error', "Unsupported uploaded file type: .{$originalExt}");
        }

        // ❌ Unsupported output format
        if (!in_array($toFormat, $supportedFormats)) {
            return back()->with('error', "Unsupported target format: .{$toFormat}");
        }

        // ✅ Initialize converter
        $converter = new DocumentConverter();

        try {
            $convertedPath = $converter->convert($absolutePath, $toFormat);
        } catch (\Throwable $e) {
            return back()->with('error', 'Conversion failed: ' . $e->getMessage());
        }

        // ❌ If conversion didn’t produce file
        if (!file_exists($convertedPath)) {
            return back()->with('error', "Converted file could not be created.");
        }

        // ✅ Generate clean download name
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $downloadName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $originalName) . "_converted.{$toFormat}";

        return response()
            ->download($convertedPath, $downloadName)
            ->deleteFileAfterSend(true);
    }
}
