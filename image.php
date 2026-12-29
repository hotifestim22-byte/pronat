<?php
require_once __DIR__.'/includes/bootstrap.php';

$imageId=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
if($imageId===false||$imageId===null||$imageId<1){
  http_response_code(404);
  exit;
}

$query=db()->prepare("SELECT image_path,mime_type,image_data FROM property_images WHERE id=?");
$query->execute([$imageId]);
$image=$query->fetch();
if(!$image){
  http_response_code(404);
  exit;
}

$imageData=$image['image_data'];
if(is_resource($imageData)){
  $imageData=stream_get_contents($imageData);
}

if(!is_string($imageData)||$imageData===''){
  $fileName=basename(str_replace(['/', '\\'],'/',(string)$image['image_path']));
  $legacyPath=propertyUploadDirectory().DIRECTORY_SEPARATOR.$fileName;
  $imageData=is_file($legacyPath)?file_get_contents($legacyPath):false;
}

$imageInfo=is_string($imageData)?@getimagesizefromstring($imageData):false;
$mimeType=$imageInfo['mime']??'';
if(!is_string($imageData)||$imageData===''||!in_array($mimeType,['image/jpeg','image/png','image/webp'],true)){
  http_response_code(404);
  exit;
}

if(empty($image['image_data'])){
  $save=db()->prepare("UPDATE property_images SET mime_type=?,image_data=? WHERE id=? AND image_data IS NULL");
  $save->bindValue(1,$mimeType,PDO::PARAM_STR);
  $save->bindValue(2,$imageData,PDO::PARAM_LOB);
  $save->bindValue(3,$imageId,PDO::PARAM_INT);
  $save->execute();
}

header('Content-Type: '.$mimeType);
header('Content-Length: '.strlen($imageData));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
echo $imageData;
