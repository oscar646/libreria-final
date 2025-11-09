<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function products(Request $r){
        $q = Product::with('category')
            ->when($r->category, fn($qq)=>$qq->whereHas('category',fn($c)=>$c->where('slug',$r->category)))
            ->when($r->search, fn($qq)=>$qq->where('name','like','%'.$r->search.'%'))
            ->orderByDesc('id')->paginate(12);
        return $q;
    }

    public function product($id){ return Product::with('category')->findOrFail($id); }

    // Categorías
    public function categories(){ return Category::orderBy('name')->get(); }

    // Admin CRUD
    public function storeCategory(Request $r){
        $data=$r->validate(['name'=>'required']);
        return Category::create(['name'=>$data['name'],'slug'=>Str::slug($data['name'])]);
    }
    public function updateCategory(Request $r,$id){
        $c=Category::findOrFail($id);
        $data=$r->validate(['name'=>'required']);
        $c->update(['name'=>$data['name'],'slug'=>Str::slug($data['name'])]); return $c;
    }
    public function deleteCategory($id){ Category::findOrFail($id)->delete(); return response()->noContent(); }

    public function storeProduct(Request $r){
        $data = $r->validate([
            'category_id'=>'required|exists:categories,id',
            'name'=>'required','description'=>'nullable',
            'price'=>'required|numeric','stock'=>'required|integer|min:0',
            'image_url'=>'nullable|url'
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(6);
        return Product::create($data);
    }
    public function updateProduct(Request $r, $id){
        $p = Product::findOrFail($id);
        $data = $r->validate([
            'category_id'=>'sometimes|exists:categories,id',
            'name'=>'sometimes','description'=>'nullable',
            'price'=>'sometimes|numeric','stock'=>'sometimes|integer|min:0',
            'image_url'=>'nullable|url'
        ]);
        if(isset($data['name'])) $data['slug']=Str::slug($data['name']).'-'.substr($p->slug,-6);
        $p->update($data); return $p->fresh();
    }
    public function deleteProduct($id){ Product::findOrFail($id)->delete(); return response()->noContent(); }
}
