<?php
function inputField($label,$key,$value='',$type='text',$required=false,$max=120){?>
<label><?=h($label)?><?=$required?' *':''?><input type="<?=$type?>" name="<?=$key?>" value="<?=h($value)?>" maxlength="<?=$max?>" <?=$required?'required':''?>></label>
<?php }
function activityForm($a=[]){
 global $types,$action;
 $editing=isset($a['id']);
 $draft=($action??'')==='activity' && (string)($_POST['aid']??'0')===(string)($a['id']??0);
 $values=$draft?$_POST:$a;
 $scheduled=$draft?($values['scheduled']??''):date('Y-m-d\TH:i',strtotime($a['scheduled']??'now'));?>
<details class="box" <?=(!$editing || $draft)?'open':''?>><summary><?=$editing?'Modifier le suivi':'Ajouter un suivi'?></summary>
<form method="post"><?php postFields('activity')?>
<input type="hidden" name="aid" value="<?=$a['id']??0?>">
<label>Type<select name="kind"><?php options($types,$values['kind']??0)?></select></label>
<?php inputField('Date et heure','scheduled',$scheduled,'datetime-local',true);
inputField('Lieu ou canal (obligatoire pour une interaction)','context',$values['context']??'','text',false,150);?>
<label>Objet ou compte rendu *<textarea name="detail" maxlength="3000" required><?=h($values['detail']??'')?></textarea></label>
<button>Enregistrer le suivi</button></form></details>
<?php }
if($page==='users'):
$accounts=queryDB('SELECT id,name,email,active,admin FROM users ORDER BY name')->fetchAll();
?><section class="box account-overview"><h2>Vue des utilisateurs</h2>
<div class="account-stats"><div><strong><?=count($accounts)?></strong> Comptes</div>
<div><strong><?=count(array_filter($accounts,fn($a)=>$a['active']))?></strong> Actifs</div>
<div><strong><?=count(array_filter($accounts,fn($a)=>$a['admin']))?></strong> Administrateurs</div></div>
<p>Les administrateurs voient tous les leads et gèrent les comptes. Les commerciaux voient leurs propres leads.</p></section>
<?php
foreach([[],...$accounts] as $account):?>
<details class="box user-list"><summary><?php if($account):?><?=avatar($account['name'],$account['id'])?> <?=h($account['name'])?> <span class="role-badge"><?=$account['admin']?'Administrateur':'Commercial'?></span> <small><?=$account['active']?'Actif':'Désactivé'?> · <?=h($account['email'])?></small>
<?php else:?>+ Ajouter un utilisateur<?php endif?></summary>
<form method="post"><?php postFields('user')?>
<input type="hidden" name="uid" value="<?=$account['id']??0?>">
<?php inputField('Nom','name',$account['name']??'','text',true);
inputField('E-mail','email',$account['email']??'','email',true,190);
inputField($account?'Nouveau mot de passe (laisser vide pour conserver)':'Mot de passe (10 caractères minimum)','password','','password',!$account,72);?>
<label><input name="admin" type="checkbox" <?=!empty($account['admin'])?'checked':''?>> Administrateur</label>
<label><input name="active" type="checkbox" <?=($account['active']??true)?'checked':''?>> Compte actif</label>
<button>Enregistrer le compte</button></form></details>
<?php endforeach;else:
$locked=!empty($lead['archived']);
$data=($action??'')==='save'?$_POST:($lead?:[]);
?>
<div class="split"><div><section class="box lead-form">
<h2><?=$lead?($locked?'Fiche archivée':'Fiche du lead'):'Nouveau lead'?></h2>
<?php if($lead && !$locked):?><form class="quick-stage" method="post"><?php postFields('stage')?>
<label>Changer le statut<select name="stage"><?php options($stages,$lead['stage'])?></select></label>
<button>Mettre à jour</button></form><?php endif?>
<form method="post"><?php postFields('save')?>
<fieldset <?=$locked?'disabled':''?>>
<?php inputField('Nom complet','name',$data['name']??'','text',true);
inputField('Entreprise','company',$data['company']??'');?>
<p>Renseignez au moins un moyen de contact.</p>
<?php inputField('E-mail','email',$data['email']??'','email',false,190);
inputField('Téléphone','phone',$data['phone']??'','tel',false,40);
inputField('Source','source',$data['source']??'');?>
<label>Statut<select name="stage"><?php options($stages,$data['stage']??0)?></select></label>
<?php if($admin):?><label>Responsable<select name="owner" required>
<?php options(queryDB('SELECT id,name FROM users WHERE active=1 OR id=? ORDER BY name',[$lead['owner_id']??0])->fetchAll(PDO::FETCH_KEY_PAIR),$_POST['owner']??$lead['owner_id']??$user['id'])?>
</select></label><?php endif?>
<label>Notes<textarea name="notes" maxlength="5000"><?=h($data['notes']??'')?></textarea></label>
<label><input type="checkbox" name="allow_duplicate" value="1"> Confirmer si ce contact existe déjà</label>
<?php if(!$locked):?><div class="actions"><button>Enregistrer le lead</button><a href="?p=leads">Annuler</a></div><?php endif?>
</fieldset></form></section>
<?php if($lead && !$locked):
 $details=crmDetails($id);$custom=json_decode($details['custom_values']??'{}',true)?:[];
 $stats=crmLeadStats($id); ?>
<section class="box feature-panel"><h2>Priorité et informations</h2>
<p class="score-badge">Score <?=crmScore($lead['stage'],$details['priority'],$stats['last_contact'],$stats['next_action'])?> / 100</p>
<form method="post"><?php postFields('details')?>
<label>Priorité manuelle <select name="priority"><?php options(['Faible','Normale','Haute'],$details['priority'])?></select></label>
<label>Valeur estimée (MAD) <input type="number" name="amount" min="0" max="999999999999" step="0.01" value="<?=h($details['value_amount'])?>" required></label>
<label>Tags, séparés par des virgules <input name="tags" maxlength="500" value="<?=h($details['tags'])?>" placeholder="Industrie, Rabat"></label>
<?php foreach(queryDB('SELECT id,label FROM custom_fields ORDER BY id') as $f):
 inputField($f['label'],'custom_'.$f['id'],$custom[$f['id']]??'','text',false,500);endforeach?>
<button>Enregistrer les détails</button></form></section>
<?php endif?>
<?php if($lead):?><details class="mt-3"><summary><?=$locked?'Restaurer ce lead':'Supprimer ce lead (archiver)'?></summary><form method="post"><?php postFields('archive')?><p>L’historique sera conservé. Les leads archivés peuvent être restaurés depuis les archives.</p><button>Confirmer</button></form></details><?php endif?>
</div>
<?php if($lead):?><div>
<?php if(!$locked)activityForm();
$items=queryDB('SELECT a.*,u.name author FROM activities a JOIN users u ON u.id=a.author_id WHERE lead_id=? ORDER BY done, CASE WHEN done=0 THEN scheduled END ASC,scheduled DESC',[$id])->fetchAll();?>
<?php $history=is_string($_GET['history']??null)?$_GET['history']:'all';
if(!in_array($history,['all','open','done'],true))$history='all';
$kind=is_string($_GET['kind']??null)?$_GET['kind']:'all';
if(!in_array($kind,['all','0','1','2'],true))$kind='all';
$kindQuery=$kind==='all'?'':'&amp;kind='.$kind;
$allItems=$items;
if($kind!=='all')$items=array_values(array_filter($items,fn($a)=>(string)$a['kind']===$kind));
if($history!=='all')$items=array_values(array_filter($items,fn($a)=>(bool)$a['done']===($history==='done')));
$next=array_values(array_filter($allItems,fn($a)=>!$a['done']));?>
<section class="box activity-history"><h2>Suivi et historique</h2>
<?php if($next && !$locked):?><p class="next-action">Prochaine action · <?=date('d/m/Y H:i',strtotime($next[0]['scheduled']))?> · <?=h($types[$next[0]['kind']])?></p><?php endif?>
<div class="filter-tabs" aria-label="Type de suivi"><?php foreach(['all'=>'Tous les types','0'=>'Relances','1'=>'Rendez-vous','2'=>'Interactions'] as $key=>$label):?>
<a class="<?=$kind===(string)$key?'selected':''?>" href="?id=<?=$id?>&amp;history=<?=$history?>&amp;kind=<?=$key?>"><?=$label?></a><?php endforeach?></div>
<div class="filter-tabs" aria-label="État du suivi"><?php foreach(['all'=>'Tout','open'=>'À faire','done'=>'Terminé'] as $key=>$label):?>
<a class="<?=$history===$key?'selected':''?>" href="?id=<?=$id?>&history=<?=$key?><?=$kindQuery?>"><?=$label?></a><?php endforeach?></div>
<?php if(!$items)echo '<p>Aucune activité correspondante.</p>';
foreach($items as $a):?>
<article><b><?=$types[$a['kind']]?> · <?=date('d/m/Y H:i',strtotime($a['scheduled']))?></b>
<small><?=h($a['author'])?> · <?=h($a['context'])?> <?=$a['done']?'✓ Terminé':'À faire'?></small>
<p><?=h($a['detail'])?></p>
<?php if(!$locked && !$a['done']):activityForm($a);?>
<form method="post"><?php postFields('done')?><input type="hidden" name="aid" value="<?=$a['id']?>"><button>Clôturer</button></form>
<?php endif?></article><?php endforeach?></section></div><?php endif?></div>
<?php endif?>
