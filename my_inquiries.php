<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireRole(['buyer']);
$stmt=db()->prepare("SELECT i.*,p.title property_title,p.listing_type,p.price
  FROM inquiries i JOIN properties p ON p.id=i.property_id
  WHERE i.buyer_id=? AND i.inquiry_type='purchase'
  ORDER BY i.created_at DESC");
$stmt->execute([$user['id']]);$offers=$stmt->fetchAll();
$pageTitle='Ofertat e mia';require __DIR__.'/includes/header.php';
?>
<h2>Ofertat e mia</h2>
<div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Prona</th><th>Çmimi i pronës</th><th>Oferta jote</th><th>Mesazhi</th><th>Data</th><th>Statusi</th></tr></thead><tbody>
<?php foreach($offers as$offer):?>
<tr>
  <td><?=e($offer['property_title'])?></td>
  <td>€ <?=number_format((float)$offer['price'],2)?></td>
  <td>€ <?=number_format((float)$offer['offer_price'],2)?></td>
  <td><?=nl2br(e($offer['message']))?></td>
  <td><?=e(substr($offer['created_at'],0,16))?></td>
  <td>
    <span class="badge <?= $offer['status']==='Accepted'?'text-bg-success':($offer['status']==='Rejected'?'text-bg-danger':'text-bg-warning') ?>"><?=e($offer['status'])?></span>
    <?php if($offer['status']==='Pending' && $offer['listing_type']==='Sale'): ?><a class="btn btn-sm btn-outline-primary mt-2" href="/property.php?id=<?=$offer['property_id']?>">Ndrysho ofertën</a><?php endif; ?>
  </td>
</tr>
<?php endforeach;?>
<?php if(!$offers):?><tr><td colspan="6" class="text-center text-muted">Nuk keni dërguar oferta ende.</td></tr><?php endif;?>
</tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
