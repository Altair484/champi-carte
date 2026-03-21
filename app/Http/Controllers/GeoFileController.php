<?php

namespace App\Http\Controllers;

use App\Enums\GeoFileStatus;
use App\Enums\GeoFileType;
use App\Models\GeoFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Enum;

class GeoFileController extends Controller
{
    public function index()
    {
        $fileTypes = [];
        foreach (GeoFileType::cases() as $type) {
            $fileTypes[$type->value] = [
                'type' => $type,
                'files' => GeoFile::where('type', $type->value)->latest()->get(),
                'config' => config("champi.geo_file_types.{$type->value}"),
            ];
        }

        return view('geo-files.index', compact('fileTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => ['required', 'string', new Enum(GeoFileType::class)],
            'file' => ['required', 'file', 'max:' . (config('champi.max_upload_size_mb', 500) * 1024)],
        ]);

        $type = GeoFileType::from($request->input('type'));
        $allowedExtensions = config("champi.geo_file_types.{$type->value}.extensions", []);
        $extension = strtolower($request->file('file')->getClientOriginalExtension());

        if (!in_array($extension, $allowedExtensions)) {
            return back()->withErrors([
                'file' => "Format non supporté (.{$extension}). Formats acceptés : " . implode(', ', array_map(fn($e) => ".{$e}", $allowedExtensions)),
            ])->withInput();
        }

        $existing = GeoFile::where('type', $type->value)->get();
        foreach ($existing as $old) {
            Storage::disk('local')->delete($old->disk_path);
            $old->delete();
        }

        $path = $request->file('file')->store("geodata/{$type->value}", 'local');

        $geoFile = GeoFile::create([
            'type' => $type->value,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'disk_path' => $path,
            'file_size' => $request->file('file')->getSize(),
            'mime_type' => $request->file('file')->getMimeType(),
            'status' => GeoFileStatus::Ready->value,
        ]);

        return redirect()->route('geo-files.index')
            ->with('success', "Fichier \"{$geoFile->original_filename}\" importé avec succès.");
    }

    public function destroy(GeoFile $geoFile)
    {
        Storage::disk('local')->delete($geoFile->disk_path);
        $filename = $geoFile->original_filename;
        $geoFile->delete();

        return redirect()->route('geo-files.index')
            ->with('success', "Fichier \"{$filename}\" supprimé.");
    }
}
