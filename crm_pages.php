<?php
if($page==='analytics'):
 $start=is_string($_GET['from']??null)?$_GET['from']:date('Y-m-01');
 $end=is_string($_GET['to']??null)?$_GET['to']:date('Y-m-d');
 $validDate=fn($s)=>preg_match('/^\d{4}-\d{2}-\d{2}$/',$s) && date('Y-m-d',strtotime($s))===$s;
 if(!$validDate($start)||!$validDate($end)||$start>$end){$start=date('Y-m-01');$end=date('Y-m-d');}
 $until=date('Y-m-d',strtotime($end.' +1 day'));
 $groups=queryDB("SELECT l.stage,COUNT(*) n,COALESCE(SUM(d.value_amount),0) amount
  FROM leads l LEFT JOIN lead_details d ON d.lead_id=l.id
  WHERE $scope AND l.archived=0 AND l.created_at>=? AND l.created_at<? GROUP BY l.stage",[$start,$until])->fetchAll();
 $total=0;$converted=0;$value=0;$counts=array_fill(0,count($stages),0);
 foreach($groups as $g){$counts[$g['stage']]=(int)$g['n'];$total+=$g['n'];$value+=$g['amount'];if($g['stage']==3)$converted=$g['n'];}
 $team=queryDB("SELECT u.name,COUNT(*) n,SUM(CASE WHEN l.stage=3 THEN 1 ELSE 0 END) converted
  FROM leads l JOIN users u ON u.id=l.owner_id WHERE $scope AND l.archived=0 AND l.created_at>=? AND l.created_at<?
  GROUP BY u.id,u.name ORDER BY converted DESC,n DESC",[$start,$until])->fetchAll();
 $trend=queryDB("SELECT DATE(l.created_at) day,COUNT(*) n FROM leads l WHERE $scope AND l.archived=0
  AND l.created_at>=? AND l.created_at<? GROUP BY DATE(l.created_at) ORDER BY day",[$start,$until])->fetchAll();
?>
<section class="box feature-panel"><h2>Analyse commerciale</h2>
<p>Leads créés pendant la période sélectionnée.</p>
<form class="filters"><input type="hidden" name="p" value="analytics">
<label>Du <input type="date" name="from" value="<?=h($start)?>" required></label>
<label>Au <input type="date" name="to" value="<?=h($end)?>" required></label><button>Actualiser</button></form></section>
<div class="metrics">
<div class="box metric"><i class="bi bi-people"></i><div>Leads<strong><?=$total?></strong></div></div>
<div class="box metric"><i class="bi bi-check-circle"></i><div>Convertis<strong><?=$converted?></strong></div></div>
<div class="box metric"><i class="bi bi-graph-up"></i><div>Conversion<strong><?=$total?round(100*$converted/$total,1):0?> %</strong></div></div>
<div class="box metric"><i class="bi bi-cash-stack"></i><div>Valeur déclarée<strong><?=number_format($value,0,',',' ')?> MAD</strong></div></div></div>
<div class="split"><section class="box feature-panel"><h2>Répartition par statut</h2>
<?php foreach($stages as $k=>$label):?><div class="analysis-row"><span><?=h($label)?></span><b><?=$counts[$k]?></b></div>
<div class="analysis-track"><i class="s<?=$k?>" style="width:<?=$total?100*$counts[$k]/$total:0?>%"></i></div><?php endforeach?></section>
<section class="box feature-panel"><h2>Acquisition par jour</h2>
<?php $max=max([1,...array_map(fn($r)=>(int)$r['n'],$trend)]); ?>
<?php if(!$trend):?><p>Aucune donnée pour cette période.</p><?php endif?>
<?php foreach(array_slice($trend,-31) as $r):?><div class="analysis-row"><span><?=h($r['day'])?></span><b><?=$r['n']?></b></div>
<div class="analysis-track"><i style="width:<?=100*$r['n']/$max?>%"></i></div><?php endforeach?>
<?php if(count($trend)>31):?><small>Les 31 dernières journées avec acquisition sont affichées.</small><?php endif?></section></div>
<section class="box feature-panel"><h2>Performance par responsable</h2>
<div class="table-responsive"><table><thead><tr><th>Responsable</th><th>Leads</th><th>Convertis</th><th>Taux</th></tr></thead>
<tbody><?php foreach($team as $r):?><tr><td><?=h($r['name'])?></td><td><?=$r['n']?></td><td><?=$r['converted']?></td>
<td><?=round(100*$r['converted']/$r['n'],1)?> %</td></tr><?php endforeach?></tbody></table></div></section>
<?php elseif($page==='notifications'):
 $now=date('Y-m-d H:i:s');$limit=date('Y-m-d H:i:s',strtotime('+24 hours'));
 $alerts=queryDB("SELECT a.*,l.name FROM activities a JOIN leads l ON l.id=a.lead_id
  WHERE $scope AND l.archived=0 AND a.done=0 AND a.scheduled<? ORDER BY a.scheduled LIMIT 100",[$limit])->fetchAll();
?>
<section class="box feature-panel"><h2>Actions à surveiller</h2><p>Actions en retard et prévues dans les prochaines 24 heures.</p>
<?php if(!$alerts):?><p>Aucune notification pour le moment.</p><?php endif?>
<?php foreach($alerts as $a):?><div class="notification-item"><span class="notice-badge"><?=$a['scheduled']<$now?'En retard':'À venir'?></span>
<?php eventRow($a)?><form method="post" action="?id=<?=$a['lead_id']?>"><?php postFields('done')?>
<input type="hidden" name="aid" value="<?=$a['id']?>"><button>Terminer</button></form></div><?php endforeach?>
<a href="?p=agenda">Ouvrir l’agenda →</a></section>
<?php elseif($page==='search'):
 $q=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,120)):'';
 $leadsFound=[];$activitiesFound=[];
 if($q!==''){
  $like='%'.$q.'%';
  $leadsFound=queryDB("SELECT l.id,l.name,l.company,l.stage,d.tags FROM leads l LEFT JOIN lead_details d ON d.lead_id=l.id
   WHERE $scope AND l.archived=0 AND (l.name LIKE ? OR l.company LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.notes LIKE ? OR d.tags LIKE ? OR d.custom_values LIKE ?)
   ORDER BY l.id DESC LIMIT 100",array_fill(0,7,$like))->fetchAll();
  $activitiesFound=queryDB("SELECT a.*,l.name FROM activities a JOIN leads l ON l.id=a.lead_id
   WHERE $scope AND l.archived=0 AND (a.detail LIKE ? OR a.context LIKE ?) ORDER BY a.scheduled DESC LIMIT 100",[$like,$like])->fetchAll();
 }
?>
<section class="box feature-panel"><h2>Recherche globale</h2>
<form class="filters"><input type="hidden" name="p" value="search"><input name="q" value="<?=h($q)?>" placeholder="Nom, entreprise, tag ou interaction" required><button>Rechercher</button></form>
<?php if($q!==''):?><h3>Leads · <?=count($leadsFound)?></h3>
<?php foreach($leadsFound as $r):?><a class="search-result" href="?id=<?=$r['id']?>"><b><?=h($r['name'])?></b>
<span><?=h($r['company'])?> · <?=h($stages[$r['stage']])?> · <?=h($r['tags']??'')?></span></a><?php endforeach?>
<h3>Interactions · <?=count($activitiesFound)?></h3>
<?php foreach($activitiesFound as $a)eventRow($a);endif?></section>
<?php elseif($page==='import'):
 $preview=$_SESSION['crm_import']??null;
?>
<section class="box feature-panel"><h2>Importer des leads</h2>
<p>CSV avec Nom et E-mail ou Téléphone. Colonnes facultatives · Entreprise, Source, Statut, Notes. Maximum 500 lignes.</p>
<form method="post" enctype="multipart/form-data"><?php postFields('import_preview')?>
<label>Fichier CSV <input type="file" name="csv" accept=".csv,text/csv" required></label>
<?php if($admin):?><label>Responsable <select name="owner"><?php options(queryDB('SELECT id,name FROM users WHERE active=1 ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR),$user['id'])?></select></label><?php endif?>
<button>Prévisualiser</button></form></section>
<?php if($preview):?><section class="box feature-panel"><h2>Aperçu</h2>
<p><?=count($preview['rows'])?> ligne(s) prête(s), <?=$preview['skipped']?> ignorée(s) pour erreur ou doublon.</p>
<div class="table-responsive"><table><thead><tr><th>Nom</th><th>Entreprise</th><th>E-mail</th><th>Téléphone</th></tr></thead>
<tbody><?php foreach($preview['rows'] as $r):?><tr><?php foreach(array_slice($r,0,4) as $v):?><td><?=h($v)?></td><?php endforeach?></tr><?php endforeach?></tbody></table></div>
<div class="actions"><form method="post"><?php postFields('import_commit')?><button>Importer</button></form>
<form method="post"><?php postFields('import_cancel')?><button>Annuler</button></form></div></section><?php endif?>
<?php elseif($page==='settings' && $admin):?>
<div class="settings-layout"><section class="box feature-panel">
<h2>Champs existants</h2>
<?php $fields=queryDB('SELECT id,label FROM custom_fields ORDER BY id')->fetchAll(); ?>
<?php if(!$fields):?><p class="empty-state">Aucun champ personnalisé.</p><?php endif?>
<div class="settings-list">
<?php foreach($fields as $f):?>
<div class="settings-row"><b><?=h($f['label'])?></b><form method="post"><?php postFields('remove_field')?>
<input type="hidden" name="field_id" value="<?=$f['id']?>"><button class="danger-button">Supprimer</button></form></div><?php endforeach?>
</div></section>
<section class="box feature-panel"><h2>Ajouter un champ</h2>
<p>Ce champ apparaîtra sur chaque fiche de lead.</p>
<form method="post"><?php postFields('custom_field')?><label>Nom du champ <input name="label" maxlength="120" placeholder="Ex. Secteur d’activité" required></label>
<button><i class="bi bi-plus-lg" aria-hidden="true"></i> Ajouter le champ</button></form></section></div>
<?php endif?>
