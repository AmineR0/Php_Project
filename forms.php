<?php
function inputField($label,$key,$value='',$type='text',$required=false,$max=120){?>
<label><?=h($label)?><?=$required?' *':''?><input type="<?=$type?>" name="<?=$key?>" value="<?=h($value)?>" maxlength="<?=$max?>" <?=$required?'required':''?>></label>
<?php }
function activityForm($a=[]){
 global $types;
 $editing=isset($a['id']);?>
<details class="box" <?=$editing?'':'open'?>><summary><?=$editing?'Modifier le suivi':'Ajouter un suivi'?></summary>
<form method="post"><?php postFields('activity')?>
<input type="hidden" name="aid" value="<?=$a['id']??0?>">
<label>Type<select name="kind"><?php options($types,$a['kind']??0)?></select></label>
<?php inputField('Date et heure','scheduled',date('Y-m-d\TH:i',strtotime($a['scheduled']??'now')),'datetime-local',true);
inputField('Lieu ou canal (obligatoire pour une interaction)','context',$a['context']??'','text',false,150);?>
<label>Objet ou compte rendu *<textarea name="detail" maxlength="3000" required><?=h($a['detail']??'')?></textarea></label>
<button>Enregistrer le suivi</button></form></details>
<?php }
if($page==='users'):
$accounts=queryDB('SELECT id,name,email,active,admin FROM users ORDER BY name')->fetchAll();
foreach([[],...$accounts] as $account):?>
<details class="box"><summary><?=!$account?'+ Ajouter un utilisateur':h($account['name']).' · '.($account['admin']?'Administrateur':'Commercial').($account['active']?'':' · Désactivé')?></summary>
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
<div class="split"><div><section class="box">
<h2><?=$lead?($locked?'Fiche archivée':'Fiche du lead'):'Nouveau lead'?></h2>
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
<?php if(!$locked):?><div class="actions"><button>Enregistrer le lead</button><a href="?p=leads">Annuler</a></div><?php endif?>
</fieldset></form></section>
<?php if($lead):?><details class="mt-3"><summary><?=$locked?'Restaurer':'Archiver'?> ce lead</summary><form method="post"><?php postFields('archive')?><p>L’historique sera conservé. Seuls les leads actifs apparaissent dans l’agenda.</p><button>Confirmer</button></form></details><?php endif?>
</div>
<?php if($lead):?><div>
<?php if(!$locked)activityForm();
$items=queryDB('SELECT a.*,u.name author FROM activities a JOIN users u ON u.id=a.author_id WHERE lead_id=? ORDER BY done, CASE WHEN done=0 THEN scheduled END ASC,scheduled DESC',[$id])->fetchAll();?>
<section class="box"><h2>Suivi et historique</h2>
<?php if(!$items)echo '<p>Aucune activité enregistrée.</p>';
foreach($items as $a):?>
<article><b><?=$types[$a['kind']]?> · <?=date('d/m/Y H:i',strtotime($a['scheduled']))?></b>
<small><?=h($a['author'])?> · <?=h($a['context'])?> <?=$a['done']?'✓ Terminé':'À faire'?></small>
<p><?=h($a['detail'])?></p>
<?php if(!$locked && !$a['done']):activityForm($a);?>
<form method="post"><?php postFields('done')?><input type="hidden" name="aid" value="<?=$a['id']?>"><button>Clôturer</button></form>
<?php endif?></article><?php endforeach?></section></div><?php endif?></div>
<?php endif?>
