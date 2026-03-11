<?php

namespace App\Http\Controllers;

use App\Imports\ItemsImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class StockImportController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage-stock');
    }

    public function create()
    {
        return view('transactions.import');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $import = new ItemsImport();
        Excel::import($import, $request->file('file'));

        $summary = [
            'total' => $import->total,
            'created' => $import->created,
            'updated' => $import->updated,
            'failed' => count($import->failures()),
        ];

        return back()->with('success', 'Impor selesai. Total: '.$summary['total'].' | Baru: '.$summary['created'].' | Update: '.$summary['updated'].' | Gagal: '.$summary['failed'])
                     ->with('summary', $summary)
                     ->with('failures', $import->failures());
    }
}

