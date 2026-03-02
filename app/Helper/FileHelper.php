<?php
namespace App\Helper;

use Illuminate\Support\Facades\Storage;

/**
 *
 * @author Sinha
 *        
 */
class FileHelper
{

    static public function clean($string)
    {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.

        return preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.
    }

    static public function handleUploadFile($request, $file, $old = null)
    {
        if ($file) {
            $filenameWithExt = preg_replace('/\s/', '_', $file->getClientOriginalName());
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $fileNameToStore = $filename . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('/uploads/');
            $file->move($destinationPath, $fileNameToStore);
            if ($old !== null) {
                $oldPath = $destinationPath . $old;
                if (file_exists($oldPath))
                    @unlink($oldPath);
            }
            return $fileNameToStore;
        }
    }

    static public function hasImage($fileName)
    {
        $filePath = public_path('/uploads/') . $fileName;
        return is_file($filePath) && isBrokenImage($filePath) && true;
    }

    static public function getFile($fileName, $defaultImage = '/default.jpg')
    {
        $ordiginal = $fileName;
        $result = self::normalizeFileName($fileName);
        if (! is_array($result)) {
            $fileName = $result;
        }
        if (self::hasImage($fileName)) {
            if (self::hasFileInS3($ordiginal) == false) {
                self::uploadFileToS3($ordiginal, public_path('/uploads/' . $fileName));
            }
            return asset('/uploads/' . $fileName);
        }
        return asset('/assets/images') . $defaultImage;
    }

    static public function removeImage($fileName)
    {
        if (self::hasImage($fileName)) {
            return @unlink(public_path('/uploads/' . $fileName)) && true;
        }
        return false;
    }

    /**
     * Amazon Service s3
     *
     * @param string $fileName
     * @return boolean
     */
    static public function getFileFromS3($fileName, $defaultImage = 'default.jpg')
    {
        // return asset('/assets/images/') . $defaultImage;
        // self::getFile($fileName);
        if (self::hasFileInS3($fileName)) {
            $url = Storage::disk('s3')->url("$fileName");
            return $url;
        }
        return asset('/assets/images/' . $defaultImage);
    }

    static public function uploadFileToS3($fileName, $file)
    {
        if (! self::hasFileInS3($fileName)) {
            return Storage::disk('s3')->put("$fileName", file_get_contents($file));
        }
    }

    static public function removeFileInS3($fileName)
    {
        if (self::hasFileInS3($fileName)) {
            return Storage::disk('s3')->delete("$fileName");
        }
        return false;
    }

    static public function hasFileInS3($fileName)
    {
        return Storage::disk('s3')->has("$fileName");
    }

    static public function normalizeFileName($fileName)
    {
        $result = preg_replace('/^Product\/|Venue\/|CheckIn\/|Category\//', '', $fileName);
        return is_array($result) ? $fileName : $result;
    }
}