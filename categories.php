<?php
require_once __DIR__.'/includes/bootstrap.php';
requireRole(['admin']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action=$_POST['action']??'';
  if ($action==='save') {
    $id=(int)($_POST['id']??0); $name=trim($_POST['name']??'');
    if(!$name){flash('error','Emri i kategorisë është i detyrueshëm.');}
    else {
      try {
        if($id){$q=db()->prepare("UPDATE categories SET name=? WHERE id=?");$q->execute([$name,$id]);}
        else{$q=db()->prepare("INSERT INTO categories(name) VALUES(?)");$q->execute([$name]);}
        flash('success','Kategoria u ruajt.');
      } catch(PDOException $e){flash('error','Kjo kategori ekziston tashmë.');}
    }
  } elseif($action==='delete') {
    $id=(int)$_POST['id'];
    $q=db()->prepare("SELECT COUNT(*) FROM properties WHERE category_id=?");$q->execute([$id]);
    if($q->fetchColumn()>0){flash('error','Kategoria nuk mund të fshihet sepse ka prona të lidhura.');}
    else{$q=db()->prepare("DELETE FROM categories WHERE id=?");$q->execute([$id]);flash('success','Kategoria u fshi.');}
  }
  redirect('/categories.php');
}
$edit=null;if(isset($_GET['edit'])){$q=db()->prepare("SELECT * FROM categories WHERE id=?");$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
$categories=db()->query("SELECT c.*,COUNT(p.id) property_count FROM categories c LEFT JOIN properties p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name")->fetchAll();
$pageTitle='Kategoritë';require __DIR__.'/includes/header.php';
?>
<h2>Kategoritë</h2><div class="row g-4"><div class="col-md-4"><div class="card"><div class="card-body">
<form method="post"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$edit['id']??''?>">
<label class="form-label">Emri</label><input class="form-control mb-3" name="name" required value="<?=e($edit['name']??'')?>"><button class="btn btn-primary">Ruaj</button></form>
</div></div></div><div class="col-md-8"><table class="table table-striped"><thead><tr><th>Emri</th><th>Prona</th><th>Veprime</th></tr></thead><tbody>
<?php foreach($categories as$c):?><tr><td><?=e($c['name'])?></td><td><?=$c['property_count']?></td><td><a class="btn btn-sm btn-outline-primary" href="?edit=<?=$c['id']?>">Edito</a><form method="post" class="d-inline" onsubmit="return confirm('Fshi kategorinë?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn btn-sm btn-outline-danger">Fshi</button></form></td></tr><?php endforeach;?>
</tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
