<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GalleryPhoto extends Model {
 protected $table='gallery_photos';
 protected $guarded=['id'];
 protected function casts():array{return ['is_visible'=>'boolean','photo_date'=>'date','sort_order'=>'integer'];}
 public const CATEGORIES=['kelas'=>['id'=>'Suasana kelas','en'=>'In the classroom'],'praktik'=>['id'=>'Praktik belajar','en'=>'Learning in practice'],'kegiatan'=>['id'=>'Kebersamaan','en'=>'Together at Grovehill']];
 public function getImageUrlAttribute():string{return asset('storage/'.$this->image_path);}
 public function getThumbUrlAttribute():string{return asset('storage/'.$this->thumb_path);}
}
