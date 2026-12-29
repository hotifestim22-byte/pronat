<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireLogin();
$isAdmin=$user['role']==='admin';
$isSeller=$user['role']==='agent';
$isBuyer=$user['role']==='buyer';

if ($isAdmin) {
  $propertyCount=(int)db()->query("SELECT COUNT(*) FROM properties")->fetchColumn();
  $activeCount=(int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active'")->fetchColumn();
  $agentCount=(int)db()->query("SELECT COUNT(*) FROM users WHERE role='agent'")->fetchColumn();
  $inquiryCount=(int)db()->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
} elseif ($isSeller) {
  $count=db()->prepare("SELECT COUNT(*) FROM properties WHERE user_id=?");$count->execute([$user['id']]);$propertyCount=(int)$count->fetchColumn();
  $count=db()->prepare("SELECT COUNT(*) FROM properties WHERE user_id=? AND status='active'");$count->execute([$user['id']]);$activeCount=(int)$count->fetchColumn();
  $agentCount=0;
  $count=db()->prepare("SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id=i.property_id WHERE p.user_id=?");$count->execute([$user['id']]);$inquiryCount=(int)$count->fetchColumn();
} else {
  $propertyCount=(int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active'")->fetchColumn();
  $activeCount=(int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active' AND listing_type='Sale'")->fetchColumn();
  $agentCount=(int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active' AND listing_type='Rent'")->fetchColumn();
  $inquiryCount=0;
}

$showSalesChart=!$isBuyer;
if($showSalesChart){
  $monthStart=(new DateTimeImmutable('first day of this month'))->modify('-11 months');
  $salesSql="SELECT DATE_FORMAT(COALESCE(i.decided_at,i.created_at),'%Y-%m') AS month_key,
      COUNT(*) AS sale_count,SUM(COALESCE(i.offer_price,p.price)) AS sale_value
    FROM inquiries i JOIN properties p ON p.id=i.property_id
    WHERE i.inquiry_type='purchase' AND i.status='Accepted' AND p.listing_type='Sale'
      AND COALESCE(i.decided_at,i.created_at)>=?";
  $salesParams=[$monthStart->format('Y-m-d 00:00:00')];
  if(!$isAdmin){$salesSql.=" AND p.user_id=?";$salesParams[]=$user['id'];}
  $salesSql.=" GROUP BY DATE_FORMAT(COALESCE(i.decided_at,i.created_at),'%Y-%m')";
  $salesQuery=db()->prepare($salesSql);$salesQuery->execute($salesParams);
  $salesByMonth=[];
  foreach($salesQuery->fetchAll() as $month){$salesByMonth[$month['month_key']]=$month;}

  $monthNames=['Jan'=>'Janar','Feb'=>'Shkurt','Mar'=>'Mars','Apr'=>'Prill','May'=>'Maj','Jun'=>'Qershor','Jul'=>'Korrik','Aug'=>'Gusht','Sep'=>'Shtator','Oct'=>'Tetor','Nov'=>'Nëntor','Dec'=>'Dhjetor'];
  $chartLabels=[];$chartSales=[];$chartValues=[];
  for($monthIndex=0;$monthIndex<12;$monthIndex++){
    $month=$monthStart->modify('+'.$monthIndex.' months');
    $monthKey=$month->format('Y-m');
    $chartLabels[]=localizedText($monthNames[$month->format('M')]).' '.$month->format('y');
    $chartSales[]=(int)($salesByMonth[$monthKey]['sale_count']??0);
    $chartValues[]=(float)($salesByMonth[$monthKey]['sale_value']??0);
  }
  $completedSales=array_sum($chartSales);
  $completedValue=array_sum($chartValues);
}

if ($isBuyer) {
  $recentQuery=db()->query("SELECT id,title,city,price,listing_type,status FROM properties WHERE status='active' ORDER BY created_at DESC LIMIT 5");
  $activityQuery=db()->prepare("SELECT i.status,i.message,i.created_at,p.title property_title FROM inquiries i JOIN properties p ON p.id=i.property_id WHERE i.buyer_id=? AND i.inquiry_type='purchase' ORDER BY i.created_at DESC LIMIT 5");
  $activityQuery->execute([$user['id']]);
} else {
  $propertySql="SELECT id,title,city,price,listing_type,status FROM properties";
  $propertyParams=[];
  if (!$isAdmin) {$propertySql.=" WHERE user_id=?";$propertyParams[]=$user['id'];}
  $propertySql.=" ORDER BY created_at DESC LIMIT 5";
  $recentQuery=db()->prepare($propertySql);$recentQuery->execute($propertyParams);
  $activitySql="SELECT i.status,i.message,i.created_at,p.title property_title FROM inquiries i JOIN properties p ON p.id=i.property_id";
  $activityParams=[];
  if (!$isAdmin) {$activitySql.=" WHERE p.user_id=?";$activityParams[]=$user['id'];}
  $activitySql.=" ORDER BY i.created_at DESC LIMIT 5";
  $activityQuery=db()->prepare($activitySql);$activityQuery->execute($activityParams);
}
$recentProperties=$recentQuery->fetchAll();
$recentActivity=$activityQuery->fetchAll();
$sellerPropertyActivity=[];
if($isSeller){
  $propertyActivityQuery=db()->prepare("SELECT activity.property_title,activity.person_name,activity.activity_type,
      activity.rating,activity.activity_at
    FROM (
      SELECT p.title property_title,u.name person_name,'favorite' activity_type,
        NULL rating,f.created_at activity_at
      FROM property_favorites f
      JOIN properties p ON p.id=f.property_id
      JOIN users u ON u.id=f.user_id
      WHERE p.user_id=?
      UNION ALL
      SELECT p.title property_title,u.name person_name,'rating' activity_type,
        r.rating,r.updated_at activity_at
      FROM property_ratings r
      JOIN properties p ON p.id=r.property_id
      JOIN users u ON u.id=r.user_id
      WHERE p.user_id=?
    ) activity
    ORDER BY activity.activity_at DESC");
  $propertyActivityQuery->execute([$user['id'],$user['id']]);
  $sellerPropertyActivity=$propertyActivityQuery->fetchAll();
}

$pageTitle='Dashboard';require __DIR__.'/includes/header.php';
?>
<section class="dashboard-heading">
  <div><span class="section-kicker">Paneli yt</span><h1>Përshëndetje, <?=e($user['name'])?></h1><p class="text-muted mb-0">Ja një përmbledhje e aktivitetit në RealEstate.</p></div>
  <span class="role-pill"><?=e($isBuyer?localizedText('Blerës'):($isSeller?localizedText('Shitës i pronës'):localizedText('Administrator')))?></span>
</section>
<div class="dashboard-stats mb-4"> 
  <?php
  $cards=$isBuyer
    ? [['Prona aktive',$propertyCount,'icon-home'],['Për shitje',$activeCount,'icon-sale'],['Me qira',$agentCount,'icon-rent']]
    : ($isAdmin
      ? [['Gjithsej prona',$propertyCount,'icon-home'],['Aktive',$activeCount,'icon-sale'],['Shitësit',$agentCount,'icon-rent'],['Kërkesa',$inquiryCount,'icon-requests']]
      : [['Pronat e mia',$propertyCount,'icon-home'],['Aktive',$activeCount,'icon-sale'],['Kërkesa',$inquiryCount,'icon-requests']]);
  foreach($cards as $card):?>
    <article class="overview-stat"><span class="stat-icon <?=$card[2]?>">⌂</span><span class="stat-label"><?=e($card[0])?></span><strong><?=$card[1]?></strong><small>Përditësuar tani</small></article>
  <?php endforeach;?>
</div>
<?php if($showSalesChart):?>
<section class="dashboard-panel sales-analytics mb-4">
  <div class="panel-heading">
    <div><span class="section-kicker">Performanca · 12 muajt e fundit</span><h2>Analitika e shitjeve</h2><p class="text-muted mb-0">Shitjet llogariten kur oferta pranohet nga shitësi.</p></div>
    <span class="role-pill"><?= $isAdmin?'Të gjithë shitësit':'Shitjet e mia' ?></span>
  </div>
  <div class="sales-chart-layout">
    <div class="sales-chart-wrap"><canvas id="sales-chart" aria-label="Grafiku mujor i shitjeve dhe vlerës së marrëveshjeve"></canvas></div>
    <aside class="sales-summary">
      <article><span class="summary-icon">✓</span><div><small>Shitje të përfunduara</small><strong><?=$completedSales?></strong></div></article>
      <article><span class="summary-icon summary-icon--warm">€</span><div><small>Vlera e marrëveshjeve</small><strong>€ <?=number_format($completedValue,0)?></strong></div></article>
      <p class="text-muted small mb-0">Vlerat bazohen në ofertat e pranuara dhe nuk përfaqësojnë pagesa të verifikuara.</p>
    </aside>
  </div>
  <script type="application/json" id="sales-chart-data"><?=json_encode(['labels'=>$chartLabels,'sales'=>$chartSales,'values'=>$chartValues],JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?></script>
</section>
<?php endif;?>
<?php if($isSeller):?>
<section class="dashboard-panel mb-4">
  <div class="panel-heading">
    <div><span class="section-kicker"><?=e(localizedText('Interesimi për pronat e tua'))?></span><h2><?=e(localizedText('Vlerësimet dhe të preferuarat'))?></h2></div>
  </div>
  <?php if($sellerPropertyActivity):?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr>
          <th><?=e(localizedText('Personi'))?></th>
          <th><?=e(localizedText('Titulli i pronës'))?></th>
          <th><?=e(localizedText('Aktiviteti'))?></th>
          <th><?=e(localizedText('Koha'))?></th>
        </tr></thead>
        <tbody>
          <?php foreach($sellerPropertyActivity as $item):?>
            <tr>
              <td><?=e($item['person_name'])?></td>
              <td><?=e($item['property_title'])?></td>
              <td>
                <?php if($item['activity_type']==='favorite'):?>
                  <?=e(localizedText('E ruajti te të preferuarat'))?>
                <?php else:?>
                  <?=e(localizedText('E vlerësoi'))?> · <?=str_repeat('★',(int)$item['rating'])?> <?= (int)$item['rating'] ?>/5
                <?php endif;?>
              </td>
              <td><?=e(substr($item['activity_at'],0,16))?></td>
            </tr>
          <?php endforeach;?>
        </tbody>
      </table>
    </div>
  <?php else:?>
    <p class="empty-state mb-0"><?=e(localizedText('Ende nuk ka vlerësime ose ruajtje për pronat e tua.'))?></p>
  <?php endif;?>
</section>
<?php endif;?>
<div class="dashboard-grid">
  <section class="dashboard-panel">
    <div class="panel-heading"><div><span class="section-kicker"><?= $isBuyer?'Për ty':'Menaxhimi' ?></span><h2><?= $isBuyer?'Prona të fundit':'Pronat e fundit' ?></h2></div>
      <?php if($isAdmin||$isSeller):?><a class="btn btn-sm btn-outline-primary" href="/properties.php">Menaxho pronat</a><?php else:?><a class="btn btn-sm btn-outline-primary" href="/index.php">Shfleto të gjitha</a><?php endif;?>
    </div>
    <div class="dashboard-listings">
      <?php foreach($recentProperties as$property):?>
        <article class="listing-row">
          <div class="listing-thumb"><span><?= $property['listing_type']==='Rent'?'Q':'S' ?></span></div>
          <div class="listing-info"><strong><?=e($property['title'])?></strong><smallZ  ><?=e($property['city'])?> · <?=e($property['listing_type'])?></small></div>
          <strong class="listing-price">€ <?=number_format((float)$property['price'],0)?></strong>
          <a class="stretched-link" aria-label="Shiko <?=e($property['title'])?>" href="<?=($isAdmin||$isSeller)?'/properties.php?edit='.(int)$property['id']:'/property.php?id='.(int)$property['id']?>"></a>
        </article>
      <?php endforeach;?>
      <?php if(!$recentProperties):?><p class="empty-state">Nuk ka prona për t’u shfaqur.</p><?php endif;?>
    </div>
  </section>
  <aside class="dashboard-side">
    <section class="dashboard-panel quick-actions">
      <div class="panel-heading"><div><span class="section-kicker">Shkurtore</span><h2>Veprime të shpejta</h2></div></div>
      <?php if($isBuyer):?>
        <a href="/index.php?type=Sale">Gjej pronë për blerje <span>→</span></a>
        <a href="/index.php?type=Rent">Shiko pronat me qira <span>→</span></a>
        <a href="/favorites.php">Pronat e preferuara <span>→</span></a>
        <a href="/my_inquiries.php">Ofertat e mia <span>→</span></a>
      <?php else:?>
        <a href="/properties.php">Shto ose ndrysho pronë <span>→</span></a>
        <a href="/inquiries.php">Shiko kërkesat <span>→</span></a>
        <a href="/sales_history.php"><?=e(localizedText('Historia e shitjeve'))?> <span>→</span></a>
        <?php if($isAdmin):?><a href="/users.php">Menaxho shitësit <span>→</span></a><a href="/contacts.php">Mesazhet e kontaktit <span>→</span></a><?php endif;?>
      <?php endif;?>
    </section>
    <section class="dashboard-panel activity-panel">
      <div class="panel-heading"><div><span class="section-kicker"><?= $isBuyer?'Përgjigjet':'Të fundit' ?></span><h2><?= $isBuyer?'Përgjigje për ofertat':'Aktiviteti i fundit' ?></h2></div></div>
      <?php foreach($recentActivity as$activity):?>
        <div class="activity-row"><span class="activity-dot"></span><div><strong><?=e($activity['property_title'])?></strong><small><?=e($activity['status'])?> · <?=e(substr($activity['created_at'],0,16))?></small></div></div>
      <?php endforeach;?>
      <?php if(!$recentActivity):?><p class="empty-state">Nuk ka aktivitet të ri.</p><?php endif;?>
    </section>
  </aside>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
