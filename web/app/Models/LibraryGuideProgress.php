<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class LibraryGuideProgress extends Model
{
 protected $table='library_guide_progress';
 protected $guarded=[];
 protected $casts=['answers'=>'array','completed_step_ids'=>'array','version'=>'integer'];
}
