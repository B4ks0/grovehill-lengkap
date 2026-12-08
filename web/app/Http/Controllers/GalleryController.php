<?php
namespace App\Http\Controllers;
use App\Models\GalleryPhoto;
use Illuminate\Http\Request;
class GalleryController extends Controller {
 public function index(Request $request) {
  if($request->routeIs('en.gallery.*'))app()->setLocale('en');
  $category=(string)$request->query('category','');
  if(!array_key_exists($category,GalleryPhoto::CATEGORIES))$category='';
  $query=GalleryPhoto::query()->where('is_visible',true);
  if($category!=='')$query->where('category',$category);
  $photos=$query->orderBy('sort_order')->orderBy('id')->paginate(12)->withQueryString();
  $counts=GalleryPhoto::query()->where('is_visible',true)->selectRaw('category,COUNT(*) AS total')->groupBy('category')->pluck('total','category');
  return view('gallery.index',compact('photos','category','counts'));
 }
}
