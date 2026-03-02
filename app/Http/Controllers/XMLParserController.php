<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class XMLParserController extends Controller
{

    public function xmlJson(Request $request)
    {
        $data = [];
        $url = $request->get('url', 'https://medium.com/feed/@vendorone');
        $fileContents = file_get_contents($url);

        $fileContents = str_replace(array(
            "\n",
            "\r",
            "\t"
        ), '', $fileContents);

        $fileContents = trim(str_replace('"', "'", $fileContents));

        $simpleXml = simplexml_load_string($fileContents);

//         $json = json_encode($simpleXml);
        $data['json'] = $simpleXml;
        return $this->successWithData($data);
    }
}