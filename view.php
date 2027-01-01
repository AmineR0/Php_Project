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
 foreach($items as $k=>$v) echo '<option value="'.h($k).'" '.((string)$k===(string)$selected?'selected':'').'>'.h($v).'</option>';
}
function eventRow($a,$compact=false){
 global $types;
 ?><a class="event" href="?id=<?=$a['lead_id']?>"><time><?=date($compact?'H:i':'d/m/Y H:i',strtotime($a['scheduled']))?></time>
 <i class="bi <?=$a['kind']==1?'bi-camera-video s1':'bi-telephone s3'?>"></i>
 <div><?=h($a['name'])?><small><?=h($types[$a['kind']].' · '.$a['detail'])?></small></div><i class="bi bi-chevron-right"></i></a><?php
}
$brand='<a class="brand" href="./"><i class="bi bi-layers"></i> Sillage</a>';
$nav=['home'=>['grid','Tableau de bord'],'leads'=>['people','Leads'],'board'=>['columns-gap','Pipeline'],'agenda'=>['calendar4-week','Agenda'],
 'notifications'=>['bell','Notifications'],'analytics'=>['graph-up','Analyses'],'search'=>['search','Recherche'],'import'=>['upload','Import CSV'],'archive'=>['archive','Archives']];
if($admin){$nav['users']=['person-gear','Utilisateurs'];$nav['settings']=['sliders','Champs personnalisés'];}
$noticeCount=$user?(int)queryDB("SELECT COUNT(*) FROM activities a JOIN leads l ON l.id=a.lead_id WHERE $scope AND l.archived=0 AND a.done=0 AND a.scheduled<?",[date('Y-m-d H:i:s',strtotime('+24 hours'))])->fetchColumn():0;
$home=$page==='home';
$tourSteps=[
 ['.brand','Bienvenue dans Sillage','Votre espace de suivi commercial.'],
 ['nav','Navigation','Accédez aux leads, à l’agenda et aux archives depuis ce menu.'],
 ['.tour-restart','Reprendre la visite','Ce bouton permet de relancer la visite à tout moment.'],
 ['.new-lead','Créer un lead','Ouvrez le formulaire pour ajouter un contact.'],
 ['.profile','Votre compte','Votre rôle apparaît ici. Le bouton permet de vous déconnecter.'],
 ['.metrics','Indicateurs','Sélectionnez une carte pour consulter les leads correspondants.'],
 ['.chart','Répartition','Le graphique présente les leads par statut. Sélectionnez un statut pour filtrer la liste.'],
 ['.dashboard-today','Relances du jour','Les actions prévues aujourd’hui apparaissent ici. Consultez l’agenda pour voir les autres échéances.'],
 ['.filters','Recherche','Recherchez un contact et combinez les filtres disponibles.'],
 ['.lead-list','Liste des leads','Ouvrez une fiche pour modifier le lead ou enregistrer une interaction.'],
 ['.agenda-panel','Agenda','Retrouvez les relances et rendez-vous, y compris les actions en retard.'],
 ['.lead-form','Fiche du lead','Modifiez les coordonnées, le statut et les notes dans cette fiche.'],
 ['.activity-history','Historique','Consultez les interactions et les actions enregistrées.'],
 ['.pipeline-board','Pipeline','Ouvrez une fiche ou changez son statut depuis une carte.'],
 ['.user-list','Utilisateurs','Les administrateurs peuvent gérer les comptes depuis cette page.']
];
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sillage · Gestion commerciale</title>
<script src="theme.js"></script>
<link rel="stylesheet" href="bootstrap.css"><link rel="stylesheet" href="icons.css"><link rel="stylesheet" href="sillage.css?v=4"></head><body data-page="<?=h($page)?>">
<?php if(!$user): ?>
<button type="button" class="theme-toggle login-theme" aria-label="Changer le thème"><i class="bi bi-moon" aria-hidden="true"></i><span>Thème</span></button>
<main class="login"><form class="box" method="post"><?=$brand?><?php postFields('login')?>
<h1>Connexion</h1><p>Accédez à votre espace commercial.</p>
<?php if($message):?><p role="alert"><?=h($message)?></p><?php endif?>
<label>Adresse e-mail<input type="email" name="email" required autofocus autocomplete="username"></label>
<label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
<button class="w-100">Se connecter</button>
<?php if($sqlite && is_file(__DIR__.'/data/demo.flag')):?>
<small class="mt-4">Démo locale · admin@example.test<br>Mot de passe · Sillage-demo1</small>
<?php endif?></form></main>
<?php else:?>
<a class="skip-link" href="#main-content">Aller au contenu</a><aside><?=$brand?><button type="button" class="sidebar-toggle" aria-label="Réduire le menu" aria-expanded="true"><i class="bi bi-layout-sidebar"></i><span>Réduire le menu</span></button><nav aria-label="Navigation principale"><?php foreach($nav as $k=>[$icon,$title]):?>
<?php if(isset(['home'=>1,'search'=>1,'users'=>1][$k])):?><span class="nav-group"><?= ['home'=>'Suivi commercial','search'=>'Données','users'=>'Administration'][$k] ?></span><?php endif?>
<a class="<?=($lead?'leads':$page)===$k?'active':''?>" <?=($lead?'leads':$page)===$k?'aria-current="page"':''?> href="?p=<?=$k?>" title="<?=h($title)?>"><i class="bi bi-<?=$icon?>"></i><span class="nav-label"><?=$title?></span><?php if($k==='notifications' && $noticeCount):?><span class="notice-count"><?=$noticeCount?></span><?php endif?></a>
<?php endforeach?></nav>
<form method="post" class="profile"><?php postFields('logout')?><?=avatar($user['name'],3)?><div><?=h($user['name'])?><small><?=$admin?'Administrateur':'Commercial'?></small></div><button class="plain" title="Déconnexion" aria-label="Déconnexion"><i class="bi bi-box-arrow-right"></i></button></form></aside>
<main class="content" id="main-content">
<header><div><h1><?=h($lead?$lead['name']:($page==='leads' && isset($_GET['new'])?'Nouveau lead':$nav[$page][1]))?></h1>
<?php if($home):?><small><?=['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'][date('w')].' '.date('d/m/Y')?></small><?php endif?></div>
<div class="header-actions"><form class="quick-search" method="get"><input type="hidden" name="p" value="search"><input name="q" placeholder="Recherche globale" aria-label="Recherche globale" required><button aria-label="Rechercher"><i class="bi bi-search"></i></button></form>
<button type="button" class="theme-toggle" aria-label="Changer le thème"><i class="bi bi-moon" aria-hidden="true"></i><span>Thème</span></button>
<button type="button" class="button tour-restart" title="Visite guidée" aria-label="Visite guidée"><i class="bi bi-compass"></i><span>Visite guidée</span></button>
<button type="button" class="chat-launch" title="Assistant" aria-label="Assistant" aria-expanded="false" aria-controls="chat-panel"><i class="bi bi-chat-dots" aria-hidden="true"></i><span>Assistant</span></button>
<?php if($lead):?><a href="?p=leads">← Les leads</a>
<?php elseif(!in_array($page,['users','settings','import'],true) && !isset($_GET['new'])):?><a class="button new-lead" href="?p=leads&new=1"><i class="bi bi-plus-lg"></i> Nouveau lead</a><?php endif?></div></header>
<?php if($message):?><p class="alert alert-info" role="status"><?=h($message)?></p><?php endif?>
<?php if($page==='board'):
 $boardRows=queryDB("SELECT l.id,l.name,l.company,l.stage,u.name owner,COALESCE(d.priority,0) priority,
  (SELECT MAX(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=1) last_contact,
  (SELECT MIN(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=0) next_action
  FROM leads l JOIN users u ON u.id=l.owner_id LEFT JOIN lead_details d ON d.lead_id=l.id WHERE $scope AND l.archived=0 ORDER BY l.id DESC")->fetchAll();
 $columns=array_fill(0,count($stages),[]);
 foreach($boardRows as $row)$columns[$row['stage']][]=$row;
?>
<p class="board-hint">Glissez une carte vers une colonne ou utilisez son menu de statut.</p>
<section class="pipeline-board" aria-label="Pipeline commercial">
<?php foreach($stages as $k=>$label):?><div class="pipeline-column">
<h2><span class="stage-dot s<?=$k?>"></span><?=$label?> <span class="stage-count"><?=count($columns[$k])?></span></h2>
<?php foreach($columns[$k] as $card):?><article class="pipeline-card" draggable="true">
<a href="?id=<?=$card['id']?>"><?=h($card['name'])?></a>
<small><?=h($card['company']?:'Sans entreprise')?></small>
<span class="score-badge">Score <?=crmScore($card['stage'],$card['priority'],$card['last_contact'],$card['next_action'])?> / 100</span>
<div class="card-owner"><?=avatar($card['owner'],$card['id'])?> <?=h($card['owner'])?></div>
<form method="post" action="?id=<?=$card['id']?>"><?php postFields('stage')?>
<input type="hidden" name="return_to" value="board">
<label class="visually-hidden" for="stage-<?=$card['id']?>">Statut de <?=h($card['name'])?></label>
<select id="stage-<?=$card['id']?>" name="stage"><?php options($stages,$k)?></select>
<button class="board-update">Déplacer</button></form></article><?php endforeach?>
<?php if(!$columns[$k]):?><p class="column-empty">Aucun lead</p><?php endif?></div><?php endforeach?>
</section>
<?php endif?>
<?php if($home || $page==='agenda'):
 $pendingFrom=" FROM activities a JOIN leads l ON l.id=a.lead_id WHERE $scope AND l.archived=0 AND a.done=0";
 if($home){
  $todayArgs=[date('Y-m-d 00:00:00'),date('Y-m-d 00:00:00',strtotime('tomorrow'))];
  $todayCount=(int)queryDB('SELECT COUNT(*)'.$pendingFrom.' AND a.scheduled>=? AND a.scheduled<?',$todayArgs)->fetchColumn();
  $overdueCount=(int)queryDB('SELECT COUNT(*)'.$pendingFrom.' AND a.scheduled<?',[date('Y-m-d H:i:s')])->fetchColumn();
  $today=queryDB('SELECT a.*,l.name'.$pendingFrom.' AND a.scheduled>=? AND a.scheduled<? ORDER BY a.scheduled LIMIT 8',$todayArgs)->fetchAll();
 }else{
  $kind=is_string($_GET['kind']??null)?$_GET['kind']:'all';
  if(!in_array($kind,['all','0','1'],true))$kind='all';
  $kindQuery=$kind==='all'?'':'&kind='.$kind;
  $pending=queryDB('SELECT a.*,l.name'.$pendingFrom.($kind==='all'?'':' AND a.kind=?').' ORDER BY a.scheduled',$kind==='all'?[]:[$kind])->fetchAll();
  $today=array_values(array_filter($pending,fn($a)=>substr($a['scheduled'],0,10)===date('Y-m-d')));
  $overdue=array_values(array_filter($pending,fn($a)=>$a['scheduled']<date('Y-m-d H:i:s')));
 }
 if($home):
 $counts=array_fill(0,count($stages),0);
 foreach(queryDB("SELECT stage,COUNT(*) n FROM leads l WHERE $scope AND archived=0 GROUP BY stage") as $row)$counts[$row['stage']]=$row['n'];
 $total=array_sum($counts);
 $colors=['#607da6','#77858f','#b78a43','#618669','#b66c70'];
 $segments=[];$offset=0;
 foreach($counts as $k=>$n){if(!$n)continue;$end=$offset+360*$n/$total;$segments[]=$colors[$k].' '.$offset.'deg '.$end.'deg';$offset=$end;}
?>
<div class="metrics dashboard-metrics"><?php foreach([['people','Total leads',$total,'',0],['person-plus','Nouveaux',$counts[0],'&stage=0',0],['chat-square-text','En négociation',$counts[2],'&stage=2',2],['check2-circle','Convertis',$counts[3],'&stage=3',3],['x-circle','Perdus',$counts[4],'&stage=4',4]] as [$icon,$label,$n,$url,$c]):?>
<a class="box metric" href="?p=leads<?=$url?>"><i class="bi bi-<?=$icon?> s<?=$c?>"></i><div><?=$label?><strong><?=$n?></strong></div></a><?php endforeach?></div>
<?php
 $days=[];for($i=13;$i>=0;$i--)$days[date('Y-m-d',strtotime("-$i days"))]=0;
 foreach(queryDB("SELECT DATE(created_at) day,COUNT(*) n FROM leads l WHERE $scope AND archived=0 AND created_at>=? GROUP BY DATE(created_at)",[array_key_first($days)])->fetchAll() as $row)
  if(isset($days[$row['day']]))$days[$row['day']]=(int)$row['n'];
 $maxDay=max(1,...array_values($days));
?>
<div class="dashboard-insights"><a class="insight" href="?p=analytics"><span>Taux de conversion</span><b><?=$total?round(100*$counts[3]/$total,1):0?> %</b><small>Parmi les leads actifs</small></a><a class="insight overdue" href="?p=agenda&when=overdue"><span>Actions en retard</span><b><?=$overdueCount?></b><small>Actions à traiter</small></a><a class="insight" href="?p=agenda&when=today"><span>Actions aujourd’hui</span><b><?=$todayCount?></b><small>Relances et rendez-vous</small></a></div>
<div class="dashboard-charts"><section class="box trend-panel"><h2>Acquisition des leads <small>14 derniers jours</small> <a href="?p=analytics">Analyses →</a></h2>
<div class="trend-bars"><?php foreach($days as $day=>$n):?>
<div class="trend-day" title="<?=date('d/m',strtotime($day))?> · <?=$n?> lead(s)">
<span><?=$n?></span><i style="height:<?=max(3,round(100*$n/$maxDay))?>%"></i>
<small><?=date('d',strtotime($day))?></small></div><?php endforeach?></div></section>
<section class="box"><h2>Répartition des leads</h2><div class="chart">
<div class="ring" style="background:<?=$total?'conic-gradient('.implode(',',$segments).')':'var(--line)'?>"><div><strong><?=$total?></strong>Leads</div></div>
<div class="legend"><?php foreach($stages as $k=>$stage):?><a href="?p=leads&stage=<?=$k?>"><b style="background:<?=$colors[$k]?>"></b><?=$stage?><span><?=$counts[$k]?></span></a><?php endforeach?></div></div></section></div>
<section class="box dashboard-today"><h2>Aujourd’hui <a href="?p=agenda">Agenda →</a></h2>
<?php if(!$today):?><p>Aucune action prévue aujourd’hui.</p><?php endif;foreach($today as $a)eventRow($a,true)?>
<?php if($todayCount>count($today)):?><a href="?p=agenda&when=today">Voir les <?=$todayCount?> actions →</a><?php endif?>
<a class="overdue-link" href="?p=agenda&when=overdue"><?=$overdueCount?$overdueCount.' action(s) en retard':'Aucune action en retard'?> →</a></section>
<?php else:
 $when=is_string($_GET['when']??null)?$_GET['when']:'all';
 if(!in_array($when,['all','overdue','today','upcoming','day'],true))$when='all';
 $dateInput=is_string($_GET['date']??null)?$_GET['date']:'';
 $anchor=DateTimeImmutable::createFromFormat('!Y-m-d',$dateInput);
 if(!$anchor || $anchor->format('Y-m-d')!==$dateInput || (int)$anchor->format('Y')<1900 || (int)$anchor->format('Y')>2100) $anchor=new DateTimeImmutable('today');
 $selectedDay=$anchor->format('Y-m-d');
 $monday=$anchor->modify('monday this week');
 $weekCounts=[];
 foreach($pending as $event){$day=substr($event['scheduled'],0,10);$weekCounts[$day]=($weekCounts[$day]??0)+1;}
 $events=match($when){'overdue'=>$overdue,'today'=>$today,'day'=>array_values(array_filter($pending,fn($a)=>substr($a['scheduled'],0,10)===$selectedDay)),'upcoming'=>array_values(array_filter($pending,fn($a)=>$a['scheduled']>=date('Y-m-d H:i:s'))),default=>$pending};
?>
<section class="box agenda-panel"><h2>Relances et rendez-vous</h2>
<div class="filter-tabs" aria-label="Type de suivi"><?php foreach(['all'=>'Tous les types','0'=>'Relances','1'=>'Rendez-vous'] as $k=>$label):?>
<a class="<?=$kind===(string)$k?'selected':''?>" href="?p=agenda&when=<?=$when?>&amp;date=<?=$selectedDay?>&amp;kind=<?=$k?>"><?=$label?></a><?php endforeach?></div>
<div class="week-heading"><a href="?p=agenda&date=<?=$monday->modify('-7 days')->format('Y-m-d')?><?=$kindQuery?>">← Semaine</a>
<strong><?=$monday->format('d/m')?> – <?=$monday->modify('+6 days')->format('d/m/Y')?></strong>
<a href="?p=agenda&date=<?=$monday->modify('+7 days')->format('Y-m-d')?><?=$kindQuery?>">Semaine →</a></div>
<div class="week-strip"><?php foreach(['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $i=>$label):
 $day=$monday->modify("+$i days")->format('Y-m-d');$number=$weekCounts[$day]??0;?>
<a class="<?=$when==='day' && $day===$selectedDay?'chosen':''?> <?=$day===date('Y-m-d')?'is-today':''?>" href="?p=agenda&when=day&date=<?=$day?><?=$kindQuery?>">
<small><?=$label?></small><b><?=substr($day,-2)?></b><span aria-label="<?=$number?> action(s)"><?=$number?> <span class="week-action-label">action(s)</span></span></a><?php endforeach?></div>
<div class="filter-tabs"><?php foreach(['all'=>'Toutes','overdue'=>'En retard','today'=>'Aujourd’hui','upcoming'=>'À venir'] as $k=>$label):?>
<a class="<?=$when===$k?'selected':''?>" href="?p=agenda&when=<?=$k?>&amp;date=<?=$selectedDay?><?=$kindQuery?>"><?=$label?></a><?php endforeach?></div>
<?php if($when==='day'):?><p>Actions du <?=h($anchor->format('d/m/Y'))?></p><?php endif?>
<?php if(!$events):?><p>Aucune action dans cette catégorie.</p><?php endif;
 $last='';foreach($events as $a):
 $day=substr($a['scheduled'],0,10);if($day!==$last):$last=$day;?><h3 class="day-heading"><?=date('d/m/Y',strtotime($day))?></h3><?php endif;
 eventRow($a);endforeach?></section>
<?php endif;endif?>
<?php if($home || (in_array($page,['leads','archive'],true) && !isset($_GET['new']))):
 if($home){$from=" FROM leads l JOIN users u ON u.id=l.owner_id WHERE $scope AND l.archived=0";$params=[];$order='l.id DESC';$filters=[];$n=1;$pages=1;}
 else{
  [$from,$params,$order,$filters]=leadSelection($scope,$page==='archive');
  $totalRows=(int)queryDB('SELECT COUNT(*)'.$from,$params)->fetchColumn();
  $pages=max(1,(int)ceil($totalRows/20));
  $n=is_scalar($_GET['n']??null)?max(1,min($pages,(int)$_GET['n'])):1;
 }
 $rows=queryDB('SELECT l.*,u.name owner,
  (SELECT priority FROM lead_details d WHERE d.lead_id=l.id) priority,
  (SELECT tags FROM lead_details d WHERE d.lead_id=l.id) tags,
  (SELECT MAX(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=1) last_contact,
  (SELECT MIN(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=0) next_action'.$from.' ORDER BY '.$order.($home?' LIMIT 5':' LIMIT 20 OFFSET '.(($n-1)*20)),$params)->fetchAll();
?>
<section class="box list lead-list">
<?php if($home):?><h2>Leads récents <a href="?p=leads">Voir tout →</a></h2>
<?php else:?>
<form class="filters"><input type="hidden" name="p" value="<?=$page?>">
<input name="q" placeholder="Nom, société, e-mail, téléphone, source" aria-label="Recherche" value="<?=h($filters['q'])?>">
<select aria-label="Statut" name="stage"><option value="">Tous les statuts</option><?php options($stages,$filters['stage'])?></select>
<input name="tag" aria-label="Tag" placeholder="Tag" value="<?=h($filters['tag'])?>">
<?php if($admin):?><select aria-label="Responsable" name="owner"><option value="">Tous les responsables</option>
<?php options(queryDB('SELECT id,name FROM users ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR),$filters['owner'])?></select><?php endif?>
<select aria-label="Tri" name="sort"><?php options(['recent'=>'Plus récents','old'=>'Plus anciens','name'=>'Nom A–Z','stage'=>'Statut'],$filters['sort'])?></select>
<button>Rechercher</button><a href="?p=<?=$page?>">Réinitialiser</a>
<?php if($page==='leads'):?><a class="button export" href="<?=h(listUrl('leads',$filters).'&export=csv')?>"><i class="bi bi-download"></i> CSV</a><?php endif?></form>
<?php endif?>
<div class="table-responsive"><table><thead><tr><th>Lead</th><th>Entreprise</th><th>Statut</th><th>Responsable</th><th>Création</th><th></th></tr></thead>
<tbody><?php foreach($rows as $r):?><tr><td><a href="?id=<?=$r['id']?>"><?=avatar($r['name'],$r['id'])?> <?=h($r['name'])?></a>
<small>Score <?=crmScore($r['stage'],$r['priority'],$r['last_contact'],$r['next_action'])?><?php if(!empty($r['tags'])):?> · <?=h($r['tags'])?><?php endif?></small></td>
<td><?=h($r['company']?:'—')?></td><td><span class="pill s<?=$r['stage']?>"><?=$stages[$r['stage']]?></span></td>
<td><?=h($r['owner'])?></td><td><?=date('d/m/Y',strtotime($r['created_at']))?></td><td><a aria-label="Ouvrir la fiche" href="?id=<?=$r['id']?>">›</a></td></tr><?php endforeach?></tbody></table></div>
<?php if(!$rows):?><p class="empty-state">Aucun résultat.</p><?php endif?>
<?php if(!$home && $pages>1):?><div class="pagination-links">
<?php if($n>1):?><a href="<?=h(listUrl($page,$filters,$n-1))?>">← Précédent</a><?php endif?>
<span>Page <?=$n?> sur <?=$pages?></span>
<?php if($n<$pages):?><a href="<?=h(listUrl($page,$filters,$n+1))?>">Suivant →</a><?php endif?></div><?php endif?>
</section>
<?php elseif(!$home && !in_array($page,['agenda','board','analytics','notifications','search','import','settings'],true)):require __DIR__.'/forms.php';endif?>
<?php require __DIR__.'/crm_pages.php';?>
</main>
<dialog class="tour-dialog" aria-labelledby="tour-title" aria-describedby="tour-copy"
 data-steps="<?=h(json_encode($tourSteps,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT))?>">
<div class="tour-mark"><i class="bi bi-compass"></i></div><p class="tour-count"></p>
<progress class="tour-progress" value="1" max="1"></progress>
<h2 id="tour-title"></h2><p id="tour-copy" class="tour-copy"></p>
<div class="tour-controls"><button type="button" class="tour-skip plain">Passer</button>
<div><button type="button" class="tour-back plain">Précédent</button><button type="button" class="tour-next">Suivant</button></div></div></dialog>
<script src="tour.js" defer></script>

<section class="chat-panel" id="chat-panel" hidden aria-label="Sillage assistant">
<header><div><b>Sillage Assistant</b><small class="chat-mode">Assistant CRM</small></div><div class="chat-header-actions"><button type="button" class="chat-clear secondary-button" title="Nouvelle conversation" aria-label="Nouvelle conversation"><i class="bi bi-plus-lg" aria-hidden="true"></i></button><button type="button" class="chat-close" aria-label="Fermer">×</button></div></header>
<?php if($admin):?><details class="router-settings"><summary>Connexion IA</summary>
<form class="router-form"><label>Clé OpenRouter pour cette session<input type="password" name="router_key" autocomplete="off" placeholder="Laisser vide pour tester la clé du serveur"></label>
<p>Le test envoie uniquement un message technique. Ensuite, OpenRouter reçoit la conversation et les données CRM utiles. Utilisez des données fictives pour la démo.</p>
<button type="submit">Tester la connexion</button> <button type="button" class="secondary-button forget-key" hidden>Retirer ma clé</button></form></details><?php endif?>
<div class="chat-log" role="log" aria-live="polite"><p class="chat-bubble">Bonjour ! Comment puis-je vous aider ?</p></div>
<p class="chat-status" role="status"></p>
<form class="chat-form" data-lead-id="<?= $lead?(int)$lead['id']:0 ?>"><input type="hidden" name="token" value="<?=h($token)?>">
<label class="visually-hidden" for="chat-input">Message</label><textarea id="chat-input" maxlength="4000" required placeholder="Demandez une action ou une information…"></textarea>
<button type="submit">Envoyer</button></form></section>
<script src="chat.js?v=4" defer></script>
<script src="crm-ui.js" defer></script>
<?php endif?></body></html>
