<?php
function postFields($action){
 global $token;
 echo '<input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.$action.'">';
}
function avatar($name,$n=0){
 $parts=explode(' ',$name);
 return '<span class="avatar s'.($n%5).'">'.h(mb_strtoupper(mb_substr($parts[0],0,1).(count($parts)>1?mb_substr(end($parts),0,1):''))).'</span>';
}
function options($items,$selected){
 foreach($items as $k=>$v) echo '<option value="'.$k.'" '.((string)$k===(string)$selected?'selected':'').'>'.h($v).'</option>';
}
$brand='<a class="brand" href="./"><i class="bi bi-layers-fill"></i> Sillage</a>';
$nav=['home'=>['grid','Tableau de bord'],'leads'=>['people','Leads'],'agenda'=>['calendar4-week','Agenda'],'archive'=>['archive','Archives']];
if($admin)$nav['users']=['person-gear','Utilisateurs'];
$home=$page==='home';
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sillage · Gestion commerciale</title>
<link rel="stylesheet" href="bootstrap.css"><link rel="stylesheet" href="icons.css"><link rel="stylesheet" href="style.css">
</head><body>
<?php if(!$user): ?>
<main class="login"><form class="box" method="post"><?=$brand?><?php postFields('login')?>
<h1>Connexion</h1><p>Accédez à votre espace commercial.</p>
<?php if($message):?><p role="alert"><?=h($message)?></p><?php endif?>
<label>Adresse e-mail<input type="email" name="email" required autofocus autocomplete="username"></label>
<label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
<button class="w-100">Se connecter &nbsp; →</button>
<?php if(!getenv('DB_DSN') && is_file(__DIR__.'/data/demo.flag')):?>
<small class="mt-4">Démo locale · admin@example.test<br>Mot de passe · Sillage-demo1</small>
<?php endif?></form></main>
<?php else:?>
<aside><?=$brand?><nav><?php foreach($nav as $k=>[$icon,$title]):?>
<a class="<?=($lead?'leads':$page)===$k?'active':''?>" href="?p=<?=$k?>"><i class="bi bi-<?=$icon?>"></i><?=$title?></a>
<?php endforeach?></nav>
<form method="post" class="profile"><?php postFields('logout')?><?=avatar($user['name'],3)?><div><?=h($user['name'])?><small><?=$admin?'Administrateur':'Commercial'?></small></div><button class="plain" title="Déconnexion"><i class="bi bi-box-arrow-right"></i></button></form></aside>
<main class="content">
<header><div><h1><?=h($lead?$lead['name']:$nav[$page][1])?></h1>
<?php if($home):?><small><?=['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'][date('w')].' '.date('j').' '.explode(' ','janvier février mars avril mai juin juillet août septembre octobre novembre décembre')[date('n')-1].' '.date('Y')?></small><?php endif?></div>
<?php if($lead):?><a href="?p=leads">← Les leads</a>
<?php elseif($page!=='users' && !isset($_GET['new'])):?><a class="button" href="?p=leads&new=1"><i class="bi bi-plus-lg"></i> Nouveau lead</a><?php endif?></header>
<?php if($message):?><p class="alert alert-info" role="alert"><?=h($message)?></p><?php endif?>
<?php
if($home || $page==='agenda'){
 $pending=queryDB("SELECT a.*,l.name FROM activities a JOIN leads l ON l.id=a.lead_id WHERE $scope AND l.archived=0 AND a.done=0 ORDER BY scheduled")->fetchAll();
 $today=array_filter($pending,fn($a)=>substr($a['scheduled'],0,10)===date('Y-m-d'));
 if($home){
 $counts=array_fill(0,5,0);
 foreach(queryDB("SELECT stage,COUNT(*) n FROM leads l WHERE $scope AND archived=0 GROUP BY stage") as $row)$counts[$row['stage']]=$row['n'];
 $total=array_sum($counts);
 $colors=['#5586ef','#9272e5','#efa63b','#12a47d','#eb7380'];
 $segments=[];$offset=0;
 foreach($counts as $k=>$n){
  if(!$n) continue;
  $end=$offset+360*$n/$total;
  $segments[]=$colors[$k].' '.$offset.'deg '.($end-1).'deg, white '.($end-1).'deg '.$end.'deg';
  $offset=$end;
 }
?>
<div class="metrics"><?php foreach([['people','Total leads',$total,'',0],['person-plus','Nouveaux',$counts[0],'&stage=0',1],['chat-square-text','En négociation',$counts[2],'&stage=2',2],['check2-circle','Convertis',$counts[3],'&stage=3',3]] as [$icon,$label,$n,$url,$c]):?>
<a class="box metric" href="?p=leads<?=$url?>"><i class="bi bi-<?=$icon?> s<?=$c?>"></i><div><?=$label?><strong><?=$n?></strong></div></a><?php endforeach?></div>
<div class="split"><section class="box"><h2>Répartition des leads</h2><div class="chart">
<div class="ring" style="background:<?=$total?'conic-gradient('.implode(',',$segments).')':'#eee'?>"><div><strong><?=$total?></strong>Leads</div></div>
<div class="legend"><?php foreach($stages as $k=>$stage):?><a href="?p=leads&stage=<?=$k?>"><b style="background:<?=$colors[$k]?>"></b><?=$stage?><span><?=$counts[$k]?></span></a><?php endforeach?></div></div></section>
<?php } ?>
<section class="box"><h2><?=$home?'Aujourd’hui':'Relances et rendez-vous'?><?php if($home):?><a href="?p=agenda">Agenda →</a><?php endif?></h2>
<?php $events=$home?$today:$pending; if(!$events) echo '<p>Aucune action prévue.</p>';
foreach($events as $a):?>
<a class="event" href="?id=<?=$a['lead_id']?>"><time><?=date($home?'H:i':'d/m/Y H:i',strtotime($a['scheduled']))?></time><i class="bi <?=$a['kind']?'bi-camera-video s1':'bi-telephone s3'?>"></i><div><?=h($a['name'])?><small><?=h($types[$a['kind']].' · '.$a['detail'])?></small></div><i class="bi bi-chevron-right"></i></a>
<?php endforeach?></section><?php if($home)echo '</div>'; } ?>
<?php if($home || (in_array($page,['leads','archive'])&&!isset($_GET['new']))):
$q=$home?'':trim($_GET['q']??'');$filter=$home?'':($_GET['stage']??'');
$sql="SELECT l.*,u.name owner FROM leads l JOIN users u ON u.id=l.owner_id WHERE $scope AND archived=?";
$params=[(int)($page==='archive')];
if($q!==''){$sql.=' AND (l.name LIKE ? OR company LIKE ? OR l.email LIKE ?)';array_push($params,...array_fill(0,3,"%$q%"));}
if(isset($stages[$filter])){$sql.=' AND stage=?';$params[]=$filter;}
$rows=queryDB($sql.' ORDER BY l.id DESC'.($home?' LIMIT 5':''),$params)->fetchAll();?>
<section class="box list">
<?php if($home):?><h2>Leads récents <a href="?p=leads">Voir tout →</a></h2><?php else:?>
<form class="filters"><input type="hidden" name="p" value="<?=$page?>"><input name="q" placeholder="Nom, entreprise, e-mail" aria-label="Recherche" value="<?=h($q)?>"><select aria-label="Statut" name="stage"><option value="">Tous les statuts</option><?php options($stages,$filter)?></select><button>Rechercher</button><a href="?p=<?=$page?>">Réinitialiser</a></form><?php endif?>
<div class="table-responsive"><table><thead><tr><th>Lead</th><th>Entreprise</th><th>Statut</th><th>Responsable</th><th>Création</th><th></th></tr></thead>
<tbody><?php foreach($rows as $r):?><tr><td><a href="?id=<?=$r['id']?>"><?=avatar($r['name'],$r['id'])?> <?=h($r['name'])?></a></td><td><?=h($r['company']?:'—')?></td><td><span class="pill s<?=$r['stage']?>">● &nbsp;<?=$stages[$r['stage']]?></span></td><td><?=h($r['owner'])?></td><td><?=date('d/m/Y',strtotime($r['created_at']))?></td><td><a aria-label="Ouvrir" href="?id=<?=$r['id']?>">›</a></td></tr><?php endforeach?></tbody></table></div>
<?php if(!$rows)echo '<p class="p-4">Aucun résultat.</p>'?></section>
<?php elseif($page!=='agenda'):require __DIR__.'/forms.php';endif?>
</main><?php endif?></body></html>
