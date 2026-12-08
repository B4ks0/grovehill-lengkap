<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class LibraryGuide extends Model
{
 protected $table='library_guides';
 protected $guarded=[];
 protected $casts=['revision'=>'integer'];
 public function steps(){return $this->hasMany(LibraryGuideStep::class,'guide_id')->orderBy('position')->orderBy('id');}
}
