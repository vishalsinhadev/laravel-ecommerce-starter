<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{

    protected $table = 'files';

    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'extension',
        'file_size',
        'model_id',
        'model_type',
        'type_id',
        'created_by_id'
    ];

    //
    static public function createFile($id, $class, $image)
    {
        $img = explode('.', $image);
        $file = new File();
        $file->model_id = $id;
        $file->model_type = get_class($class);
        $file->name = $image;
        $file->file_size = '0';
        $file->type_id = 0;
        $file->extension = end($img);
        $file->created_by_id = auth()->user() ? auth()->user()->id : 1;
        $file->save();
    }
}
