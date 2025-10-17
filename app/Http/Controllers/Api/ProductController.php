<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index() {
        return response()->json(\App\Models\Product::paginate(20));
    }
    
    public function show($id) {
        $p = \App\Models\Product::findOrFail($id);
        return response()->json($p);
    }

}
