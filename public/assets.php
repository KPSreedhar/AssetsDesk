<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Core/bootstrap.php';
require_permission($pdo, 'assets.view');

$pageTitle = 'Hardware assets';
$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$locationId = filter_input(INPUT_GET, 'location', FILTER_VALIDATE_INT) ?: 0;
$active = (string)($_GET['active'] ?? '1');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$allowedStatuses = ['InStock','Assigned','UnderMaintenance','Damaged','Retired','Lost'];
$where = [];
$params = [];
if ($active === '1' || $active === '0') { $where[] = 'a.is_active = :active'; $params['active'] = (int)$active; }
if ($q !== '') {
    $where[] = '(a.asset_tag LIKE :q1 OR a.serial_number LIKE :q2 OR a.hostname LIKE :q3 OR a.manufacturer LIKE :q4 OR a.model LIKE :q5)';
    for ($i = 1; $i <= 5; $i++) $params['q' . $i] = '%' . $q . '%';
}
if (in_array($status, $allowedStatuses, true)) { $where[] = 'a.status = :status'; $params['status'] = $status; }
if ($categoryId > 0) { $where[] = 'a.category_id = :category'; $params['category'] = $categoryId; }
if ($locationId > 0) { $where[] = 'a.location_id = :location'; $params['location'] = $locationId; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare('SELECT COUNT(*) FROM assets a' . $whereSql);
$count->execute($params);
$totalRows = (int)$count->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = 'SELECT a.id,a.asset_tag,a.manufacturer,a.model,a.serial_number,a.hostname,a.status,a.condition_status,a.warranty_end,a.is_active,
               c.name AS category_name,l.name AS location_name,
               CASE WHEN aa.id IS NULL THEN NULL ELSE e.full_name END AS assigned_to
        FROM assets a
        LEFT JOIN asset_categories c ON c.id=a.category_id
        LEFT JOIN locations l ON l.id=a.location_id
        LEFT JOIN asset_assignments aa ON aa.asset_id=a.id AND aa.returned_at IS NULL
        LEFT JOIN employees e ON e.id=aa.employee_id' . $whereSql . '
        ORDER BY a.created_at DESC,a.id DESC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$assets = $stmt->fetchAll();
$categories = $pdo->query('SELECT id,name FROM asset_categories ORDER BY name')->fetchAll();
$locations = $pdo->query('SELECT id,name FROM locations WHERE is_active=1 ORDER BY name')->fetchAll();
$summary = $pdo->query('SELECT COUNT(*) total, SUM(is_active=1) active, SUM(is_active=0) inactive, SUM(status="InStock" AND is_active=1) in_stock FROM assets')->fetch();
$canManage = can($pdo, 'assets.manage');
require __DIR__ . '/../resources/views/layouts/header.php';
?>
<div class="page-heading">
  <div><p class="eyebrow">INVENTORY MANAGEMENT</p><h1>Hardware assets</h1><p class="text-secondary mb-0">Search, review and maintain your company hardware inventory.</p></div>
  <?php if ($canManage): ?><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="import.php?type=assets"><i class="bi bi-file-earmark-arrow-up me-1"></i> Import Excel</a><a class="btn btn-primary" href="asset-form.php"><i class="bi bi-plus-lg me-1"></i> Add asset</a></div><?php endif; ?>
</div>
<div class="row g-3 mb-4">
  <?php foreach ([['Total records',(int)$summary['total'],'bi-box-seam','primary'],['Active records',(int)$summary['active'],'bi-check-circle','success'],['Available in stock',(int)$summary['in_stock'],'bi-box2','info'],['Deactivated',(int)$summary['inactive'],'bi-archive','warning']] as [$label,$value,$icon,$tone]): ?>
    <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon <?=e($tone)?>"><i class="bi <?=e($icon)?>"></i></div><div><div class="stat-label"><?=e($label)?></div><div class="stat-value"><?=number_format($value)?></div></div></div></div>
  <?php endforeach; ?>
</div>
<section class="panel">
 <form method="get" class="row g-2 align-items-end mb-3">
  <div class="col-12 col-lg-4"><label class="form-label small fw-semibold" for="q">Search inventory</label><input class="form-control" id="q" name="q" value="<?=e($q)?>" placeholder="Asset tag, serial, hostname, model..."></div>
  <div class="col-6 col-lg-2"><label class="form-label small fw-semibold" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach($allowedStatuses as $s):?><option value="<?=e($s)?>" <?=$status===$s?'selected':''?>><?=e(preg_replace('/([a-z])([A-Z])/','$1 $2',$s))?></option><?php endforeach?></select></div>
  <div class="col-6 col-lg-2"><label class="form-label small fw-semibold" for="category">Category</label><select class="form-select" id="category" name="category"><option value="">All categories</option><?php foreach($categories as $c):?><option value="<?=$c['id']?>" <?=(int)$categoryId===(int)$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach?></select></div>
  <div class="col-6 col-lg-2"><label class="form-label small fw-semibold" for="location">Location</label><select class="form-select" id="location" name="location"><option value="">All locations</option><?php foreach($locations as $l):?><option value="<?=$l['id']?>" <?=(int)$locationId===(int)$l['id']?'selected':''?>><?=e($l['name'])?></option><?php endforeach?></select></div>
  <div class="col-6 col-lg-2"><label class="form-label small fw-semibold" for="active">Record state</label><select class="form-select" id="active" name="active"><option value="1" <?=$active==='1'?'selected':''?>>Active only</option><option value="0" <?=$active==='0'?'selected':''?>>Deactivated only</option><option value="all" <?=$active==='all'?'selected':''?>>All records</option></select></div>
  <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i> Apply filters</button><a class="btn btn-outline-secondary" href="assets.php">Clear</a></div>
 </form>
 <div class="d-flex justify-content-between align-items-center mb-2"><div class="small text-secondary">Showing <?= $totalRows ? $offset+1 : 0 ?>–<?=min($offset+$perPage,$totalRows)?> of <?=number_format($totalRows)?> assets</div><span class="badge text-bg-light">15 per page</span></div>
 <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Asset</th><th>Category</th><th>Serial / Hostname</th><th>Status</th><th>Assigned to</th><th>Location</th><th>Warranty</th><th class="text-end">Action</th></tr></thead><tbody>
 <?php if(!$assets): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-search fs-3 d-block mb-2"></i><strong>No assets found</strong><div>Try changing the search term or filters.</div></div></td></tr><?php else: foreach($assets as $a): ?>
 <tr>
  <td><a class="fw-bold text-decoration-none" href="asset-view.php?id=<?=(int)$a['id']?>"><?=e($a['asset_tag'])?></a><div class="small text-secondary"><?=e(trim(($a['manufacturer']??'').' '.($a['model']??'')))?></div><?php if(!(int)$a['is_active']):?><span class="badge text-bg-secondary mt-1">Deactivated</span><?php endif?></td>
  <td><?=e($a['category_name']??'Uncategorised')?></td><td><?=e($a['serial_number']?:'—')?><div class="small text-secondary"><?=e($a['hostname']?:'')?></div></td>
  <td><span class="badge <?= $a['status']==='InStock'?'text-bg-success':($a['status']==='Assigned'?'text-bg-primary':($a['status']==='UnderMaintenance'?'text-bg-warning':'text-bg-secondary')) ?>"><?=e(preg_replace('/([a-z])([A-Z])/','$1 $2',$a['status']))?></span></td>
  <td><?=e($a['assigned_to']??'—')?></td><td><?=e($a['location_name']??'—')?></td><td><?=e($a['warranty_end']??'—')?></td>
  <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="asset-view.php?id=<?=(int)$a['id']?>" title="View"><i class="bi bi-eye"></i></a> <?php if($canManage):?><a class="btn btn-sm btn-outline-secondary" href="asset-form.php?id=<?=(int)$a['id']?>" title="Edit"><i class="bi bi-pencil"></i></a><?php endif?></td>
 </tr>
 <?php endforeach; endif; ?>
 </tbody></table></div>
 <?php if($totalPages>1): ?><nav aria-label="Asset pages"><ul class="pagination pagination-sm justify-content-end mt-3 mb-0">
 <?php for($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++): $query=$_GET;$query['page']=$p; ?><li class="page-item <?=$p===$page?'active':''?>"><a class="page-link" href="?<?=e(http_build_query($query))?>"><?=$p?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</section>
<?php require __DIR__ . '/../resources/views/layouts/footer.php'; ?>
