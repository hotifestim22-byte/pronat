<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireRole(['admin','agent']); $isAdmin=$user['role']==='admin';

function storeUploadedPropertyImages(int $propertyId): ?string
{
  $files=$_FILES['images']??null;
  if (!is_array($files)||!isset($files['name'],$files['tmp_name'],$files['error'],$files['size'])||!is_array($files['name'])) return null;
  if (!array_filter($files['error'],static fn($error):bool=>$error!==UPLOAD_ERR_NO_FILE)) return null;

  $errors=[];
  foreach ($files['name'] as $i=>$original) {
    $error=$files['error'][$i]??UPLOAD_ERR_NO_FILE;
    if ($error===UPLOAD_ERR_NO_FILE) continue;
    if ($error!==UPLOAD_ERR_OK) {
      $errors[]=(string)$original.': ngarkimi dështoi.';
      continue;
    }

    $tmp=$files['tmp_name'][$i]??'';
    if (!is_uploaded_file($tmp)||(int)$files['size'][$i]>5*1024*1024) {
      $errors[]=(string)$original.': lejohet vetëm JPG, PNG ose WEBP deri në 5MB.';
      continue;
    }

    $imageInfo=@getimagesize($tmp);
    $mimeType=$imageInfo['mime']??'';
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($extensions[$mimeType])) {
      $errors[]=(string)$original.': lejohet vetëm JPG, PNG ose WEBP deri në 5MB.';
      continue;
    }

    $imageData=file_get_contents($tmp);
    if ($imageData===false) {
      $errors[]=(string)$original.': skedari nuk mund të lexohet.';
      continue;
    }

    $name=bin2hex(random_bytes(16)).'.'.$extensions[$mimeType];
    $image=db()->prepare("INSERT INTO property_images(property_id,image_path,mime_type,image_data) VALUES(?,?,?,?)");
    $image->bindValue(1,$propertyId,PDO::PARAM_INT);
    $image->bindValue(2,$name,PDO::PARAM_STR);
    $image->bindValue(3,$mimeType,PDO::PARAM_STR);
    $image->bindValue(4,$imageData,PDO::PARAM_LOB);
    $image->execute();
  }

  return $errors ? 'Prona u ruajt, por disa fotografi nuk u ngarkuan: '.implode(' ',$errors) : null;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action=$_POST['action']??'';
  if ($action==='delete_image') {
    $imageId=(int)$_POST['image_id']; $propertyId=(int)$_POST['property_id'];
    $check=db()->prepare("SELECT pi.* FROM property_images pi JOIN properties p ON p.id=pi.property_id WHERE pi.id=?".($isAdmin?'':" AND p.user_id=?"));
    $check->execute($isAdmin?[$imageId]:[$imageId,$user['id']]);
    if ($image=$check->fetch()) {
      $file=propertyUploadDirectory().DIRECTORY_SEPARATOR.basename(str_replace(['/', '\\'], '/', $image['image_path']));
      if (is_file($file)) unlink($file);
      $d=db()->prepare("DELETE FROM property_images WHERE id=?"); $d->execute([$imageId]);
      flash('success','Fotografia u fshi.');
    }
    redirect('/properties.php?edit='.$propertyId);
  } elseif ($action==='delete') {
    $id=(int)$_POST['id'];
    $check=db()->prepare("SELECT id FROM properties WHERE id=?".($isAdmin?'':" AND user_id=?"));
    $check->execute($isAdmin?[$id]:[$id,$user['id']]);
    if ($check->fetch()) { $d=db()->prepare("DELETE FROM properties WHERE id=?"); $d->execute([$id]); flash('success','Prona u fshi.'); }
  } elseif ($action==='save') {
    $id=(int)($_POST['id']??0); $description=trim($_POST['description']??'');
    $city=trim($_POST['city']??''); $address=trim($_POST['address']??''); $area=(float)($_POST['area_m2']??0);
    $price=(float)($_POST['price']??0); $category=(int)$_POST['category_id']; $type=$_POST['listing_type']??''; $status=$_POST['status']??'inactive';
    $categoryQuery=db()->prepare("SELECT name FROM categories WHERE id=?"); $categoryQuery->execute([$category]); $categoryName=$categoryQuery->fetchColumn();
    $title=$categoryName ? $categoryName.' - '.$city : '';
    $offerLabel=$_POST['offer_label']??'none';
    $latitudeInput=trim($_POST['latitude']??''); $longitudeInput=trim($_POST['longitude']??'');
    $coordinatesValid=is_numeric($latitudeInput)&&is_numeric($longitudeInput)&&(float)$latitudeInput>=-90&&(float)$latitudeInput<=90&&(float)$longitudeInput>=-180&&(float)$longitudeInput<=180;
    $latitude=$coordinatesValid?(float)$latitudeInput:null;
    $longitude=$coordinatesValid?(float)$longitudeInput:null;
    if (!$title||!$description||!$city||!$address||$area<=0||$price<=0||$category<=0||!in_array($type,['Sale','Rent'],true)||!in_array($status,['active','inactive'],true)||!in_array($offerLabel,['none','new','discount','reserved','sold'],true)||!$coordinatesValid) {
      flash('error','Plotësoni saktë të gjitha fushat.');
    } else if ($id) {
      $check=db()->prepare("SELECT id FROM properties WHERE id=?".($isAdmin?'':" AND user_id=?"));
      $check->execute($isAdmin?[$id]:[$id,$user['id']]);
      if ($check->fetch()) {
        $s=db()->prepare("UPDATE properties SET category_id=?,title=?,description=?,city=?,address=?,area_m2=?,price=?,latitude=?,longitude=?,listing_type=?,status=?,offer_label=? WHERE id=?"); $s->execute([$category,$title,$description,$city,$address,$area,$price,$latitude,$longitude,$type,$status,$offerLabel,$id]);
        $imageError=storeUploadedPropertyImages($id);
        flash($imageError?'error':'success',$imageError??'Prona u përditësua.');
      }
    } else {
      $s=db()->prepare("INSERT INTO properties(user_id,category_id,title,description,city,address,area_m2,price,latitude,longitude,listing_type,status,offer_label) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
      $s->execute([$user['id'],$category,$title,$description,$city,$address,$area,$price,$latitude,$longitude,$type,$status,$offerLabel]); $propertyId=(int)db()->lastInsertId();
      $imageError=storeUploadedPropertyImages($propertyId);
      flash($imageError?'error':'success',$imageError??'Prona u shtua.');
    }
  }
  redirect('/properties.php');
}
$edit=null;
if (isset($_GET['edit'])) {
  $id=(int)$_GET['edit']; $q=db()->prepare("SELECT * FROM properties WHERE id=?".($isAdmin?'':" AND user_id=?")); $q->execute($isAdmin?[$id]:[$id,$user['id']]); $edit=$q->fetch();
}
$sql="SELECT p.*,c.name category_name,u.name agent_name FROM properties p JOIN categories c ON c.id=p.category_id JOIN users u ON u.id=p.user_id";
$params=[]; if(!$isAdmin){$sql.=" WHERE p.user_id=?";$params[]=$user['id'];}$sql.=" ORDER BY p.created_at DESC";
$q=db()->prepare($sql);$q->execute($params);$properties=$q->fetchAll();
$categories=db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$pageTitle='Prona';require __DIR__.'/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3"><h2>Prona</h2><a class="btn btn-primary" href="/properties.php">Shto pronë</a></div>
<div class="card mb-4"><div class="card-header"><?= $edit?'Redaktimi i pronës':'Shtimi i pronës së re' ?></div><div class="card-body">
<form method="post" enctype="multipart/form-data" class="row g-3">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['id']??'' ?>">
<div class="col-md-3"><label class="form-label">Kategoria</label><select class="form-select" name="category_id" required><option value="">Zgjidh</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=($edit&&$edit['category_id']==$c['id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div>
<div class="col-md-3"><label class="form-label">Lloji</label><select class="form-select" name="listing_type"><option <?=($edit['listing_type']??'')==='Sale'?'selected':''?>>Sale</option><option <?=($edit['listing_type']??'')==='Rent'?'selected':''?>>Rent</option></select></div>
<div class="col-md-4"><label class="form-label">Qyteti</label><input class="form-control" name="city" required value="<?=e($edit['city']??'')?>"></div>
<div class="col-md-5"><label class="form-label">Adresa</label><input class="form-control" name="address" required value="<?=e($edit['address']??'')?>"></div>
<div class="col-md-1"><label class="form-label">m²</label><input class="form-control" name="area_m2" type="number" step=".01" required value="<?=$edit['area_m2']??''?>"></div>
<div class="col-md-2"><label class="form-label">Çmimi</label><input class="form-control" name="price" type="number" step=".01" required value="<?=$edit['price']??''?>"></div>
<div class="col-12"><label class="form-label">Përshkrimi</label><textarea class="form-control" name="description" required><?=e($edit['description']??'')?></textarea></div>
<div class="col-md-6"><label class="form-label" for="property-latitude">Gjerësia gjeografike</label><input class="form-control" id="property-latitude" name="latitude" type="number" min="-90" max="90" step="any" required value="<?=e((string)($edit['latitude']??''))?>"></div>
<div class="col-md-6"><label class="form-label" for="property-longitude">Gjatësia gjeografike</label><input class="form-control" id="property-longitude" name="longitude" type="number" min="-180" max="180" step="any" required value="<?=e((string)($edit['longitude']??''))?>"></div>
<div class="col-12"><p class="form-hint mb-2" id="location-map-hint">Klikoni hartën për lokacionin e saktë; mund ta zhvendosni shënuesin duke e tërhequr.</p><div id="property-location-map" class="property-map property-map--picker" aria-label="Zgjidh lokacionin e pronës në hartë"></div></div>
<div class="col-md-4"><label class="form-label">Statusi</label><select class="form-select" name="status"><option value="active" <?=($edit['status']??'active')==='active'?'selected':''?>>Active</option><option value="inactive" <?=($edit['status']??'')==='inactive'?'selected':''?>>Inactive</option></select></div>
<div class="col-md-4"><label class="form-label">Etiketa e ofertës</label><select class="form-select" name="offer_label"><option value="none" <?=($edit['offer_label']??'none')==='none'?'selected':''?>>Pa etiketë</option><option value="new" <?=($edit['offer_label']??'')==='new'?'selected':''?>>E re</option><option value="discount" <?=($edit['offer_label']??'')==='discount'?'selected':''?>>Zbritje</option><option value="reserved" <?=($edit['offer_label']??'')==='reserved'?'selected':''?>>E rezervuar</option><option value="sold" <?=($edit['offer_label']??'')==='sold'?'selected':''?>>E shitur</option></select><small class="form-text">Pronat e rezervuara ose të shitura nuk pranojnë kërkesa të reja.</small></div>
<div class="col-md-8"><label class="form-label">Fotografitë (JPG, PNG, WEBP — max 5MB)</label><input class="form-control" type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp"></div>
<div class="col-12"><button class="btn btn-success">Ruaj</button></div>
</form>
<?php if($edit): ?>
<hr><h6>Fotografitë ekzistuese</h6><div class="d-flex gap-2 flex-wrap">
<?php $imgs=db()->prepare("SELECT * FROM property_images WHERE property_id=?");$imgs->execute([$edit['id']]);foreach($imgs->fetchAll() as$img): ?>
<div class="border p-2 text-center"><img src="<?=e(propertyImageUrl((int)$img['id']))?>" style="width:120px;height:90px;object-fit:cover" alt=""><form method="post" class="mt-2"><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" value="<?=$img['id']?>"><input type="hidden" name="property_id" value="<?=$edit['id']?>"><button class="btn btn-sm btn-outline-danger">Fshi</button></form></div>
<?php endforeach;?>
</div>
<?php endif;?>
</div></div>
<div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Titulli</th><th>Lokacioni</th><th>Çmimi</th><th>Etiketa</th><th>Statusi</th><th>Veprime</th></tr></thead><tbody>
<?php foreach($properties as$p):?><tr><td><?=e($p['title'])?><br><small><?=e($p['category_name'])?></small></td><td><?=e($p['city'])?><br><small class="<?= $p['latitude']!==null&&$p['longitude']!==null?'text-success':'text-danger' ?>"><?= $p['latitude']!==null&&$p['longitude']!==null?'Pika në hartë është caktuar':'Mungon pika në hartë' ?></small></td><td>€ <?=number_format((float)$p['price'],2)?></td><td><?php if($p['offer_label']!=='none'):?><span class="badge <?=e(offerLabelClass($p['offer_label']))?>"><?=e(offerLabelText($p['offer_label']))?></span><?php else:?>—<?php endif;?></td><td><span class="badge <?= $p['status']==='active'?'text-bg-success':'text-bg-secondary'?>"><?=e($p['status'])?></span></td><td><a class="btn btn-sm btn-outline-primary" href="?edit=<?=$p['id']?>">Edito</a><form method="post" class="d-inline" onsubmit="return confirm('Fshi pronën?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn btn-sm btn-outline-danger">Fshi</button></form></td></tr><?php endforeach;?>
</tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
