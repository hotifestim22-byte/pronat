<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireRole(['admin','agent']);
$isAdmin=$user['role']==='admin';

$sql="SELECT p.title property_title,p.city,p.price,
    i.offer_price,COALESCE(i.decided_at,i.created_at) sold_at,
    COALESCE(b.name,i.name) buyer_name,COALESCE(b.email,i.email) buyer_email,
    s.name seller_name
  FROM inquiries i
  JOIN properties p ON p.id=i.property_id
  LEFT JOIN users b ON b.id=i.buyer_id
  JOIN users s ON s.id=p.user_id
  WHERE i.inquiry_type='purchase' AND i.status='Accepted' AND p.listing_type='Sale'";
$params=[];
if(!$isAdmin){
  $sql.=" AND p.user_id=?";
  $params[]=$user['id'];
}
$sql.=" ORDER BY COALESCE(i.decided_at,i.created_at) DESC,i.id DESC";
$salesQuery=db()->prepare($sql);
$salesQuery->execute($params);
$sales=$salesQuery->fetchAll();
$totalSalesValue=0.0;
foreach($sales as $sale){
  $totalSalesValue+=(float)($sale['offer_price']??$sale['price']);
}

$pageTitle='Historia e shitjeve';
require __DIR__.'/includes/header.php';
?>
<section class="section-heading mb-4">
  <div>
    <span class="section-kicker"><?=e(localizedText($isAdmin?'Të gjitha shitjet':'Shitjet e mia'))?></span>
    <h1 class="h2 mb-0"><?=e(localizedText('Historia e shitjeve'))?></h1>
  </div>
  <a class="btn btn-outline-primary" href="/dashboard.php"><?=e(localizedText('Kthehu te paneli'))?></a>
</section>
<div class="row g-3 mb-4">
  <div class="col-sm-6">
    <article class="card card-body h-100">
      <span class="stat-label"><?=e(localizedText('Prona të shitura'))?></span>
      <strong class="h3 mb-0"><?=count($sales)?></strong>
    </article>
  </div>
  <div class="col-sm-6">
    <article class="card card-body h-100">
      <span class="stat-label"><?=e(localizedText('Vlera totale e shitjeve'))?></span>
      <strong class="h3 mb-0">€ <?=number_format($totalSalesValue,2)?></strong>
    </article>
  </div>
</div>
<div class="table-responsive dashboard-panel">
  <table class="table table-striped align-middle mb-0">
    <thead><tr>
      <th><?=e(localizedText('Titulli i pronës'))?></th>
      <th><?=e(localizedText('Qyteti'))?></th>
      <?php if($isAdmin):?><th><?=e(localizedText('Shitësi'))?></th><?php endif;?>
      <th><?=e(localizedText('Blerësi'))?></th>
      <th><?=e(localizedText('Çmimi i shitjes'))?></th>
      <th><?=e(localizedText('Data e shitjes'))?></th>
    </tr></thead>
    <tbody>
      <?php foreach($sales as $sale):?>
        <tr>
          <td><?=e($sale['property_title'])?></td>
          <td><?=e($sale['city'])?></td>
          <?php if($isAdmin):?><td><?=e($sale['seller_name'])?></td><?php endif;?>
          <td><?=e($sale['buyer_name'])?><br><small class="text-muted"><?=e($sale['buyer_email'])?></small></td>
          <td>€ <?=number_format((float)($sale['offer_price']??$sale['price']),2)?></td>
          <td><?=e(substr($sale['sold_at'],0,16))?></td>
        </tr>
      <?php endforeach;?>
      <?php if(!$sales):?>
        <tr><td colspan="<?=$isAdmin?6:5?>" class="text-center text-muted"><?=e(localizedText('Nuk ka shitje të përfunduara ende.'))?></td></tr>
      <?php endif;?>
    </tbody>
  </table>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
