<?php

namespace App\Http\Controllers\Admin;

use App\Services\BulkImportService;
use Illuminate\Http\Request;

class AdminImportController
{
    public function __construct(private readonly BulkImportService $imports) {}
    public function preview(Request $request,string $module) { $data=$request->validate(['file'=>['nullable','file'],'previewId'=>['nullable','uuid'],'mapping'=>['nullable','array']]); return response()->json($this->imports->preview($module,$request->file('file'),$data['previewId']??null,$data['mapping']??[])); }
    public function commit(Request $request,string $module) { $data=$request->validate(['previewId'=>['required','uuid'],'duplicateMode'=>['required','in:skip,update,reject'],'mapping'=>['nullable','array']]); return response()->json($this->imports->commit($module,$data['previewId'],$data['duplicateMode'],$data['mapping']??[],auth()->id())); }
    public function template(string $module,string $format) { return $this->imports->template($module,$format); }
    public function history() { return response()->json($this->imports->histories()); }
    public function errors(string $id) { return $this->imports->errors($id); }
}
