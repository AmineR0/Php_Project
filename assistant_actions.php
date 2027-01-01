<?php
// All assistant reads and writes use fixed queries and the signed-in user's scope.
function assistantScope(array $user): string {
 return !empty($user['admin'])?'1=1':'l.owner_id='.(int)$user['id'];
}
function assistantRequire($condition,string $message='Opération non autorisée.'): void {
 if(!$condition) throw new DomainException($message);
}
function assistantString($value,int $max=120,bool $required=false): string {
 assistantRequire(is_string($value),'Valeur texte invalide.');
 $value=trim($value);
 assistantRequire(mb_strlen($value)<=$max && (!$required || $value!==''),'Champ manquant ou trop long.');
 return $value;
}
function assistantInt($value,int $min=1,int $max=2147483647): int {
 assistantRequire(is_int($value) || (is_string($value)&&preg_match('/^\d{1,10}$/D',$value)),'Identifiant ou nombre invalide.');
 $n=(int)$value;assistantRequire($n>=$min && $n<=$max,'Nombre hors limites.');return $n;
}
function assistantLead(array $user,$id,bool $allowArchived=false): array {
 $id=assistantInt($id);$scope=assistantScope($user);
 $lead=queryDB("SELECT l.* FROM leads l WHERE l.id=? AND $scope",[$id])->fetch();
 assistantRequire($lead && ($allowArchived || !$lead['archived']),'Lead introuvable, archivé ou inaccessible.');
 return $lead;
}
function assistantEmail($value,bool $required=false): string {
 $mail=mb_strtolower(assistantString($value,190,$required));
 assistantRequire($mail==='' || filter_var($mail,FILTER_VALIDATE_EMAIL),'Adresse e-mail invalide.');return $mail;
}
function assistantPhone($value): string {
 $phone=assistantString($value,40);
 assistantRequire($phone==='' || (preg_match('/^[+0-9 ().-]+$/D',$phone) && strlen(preg_replace('/\D/','',$phone))>=6),'Téléphone invalide.');return $phone;
}
function assistantOwner(array $user,$owner): int {
 $owner=assistantInt($owner);assistantRequire(!empty($user['admin']) || $owner===(int)$user['id'],'Seul un administrateur peut changer le responsable.');
 assistantRequire(queryDB('SELECT id FROM users WHERE id=? AND active=1',[$owner])->fetchColumn(),'Responsable actif introuvable.');return $owner;
}
function assistantDate($value): string {
 $when=assistantString($value,16,true);
 $date=DateTime::createFromFormat('!Y-m-d\TH:i',$when);
 assistantRequire($date && $date->format('Y-m-d\TH:i')===$when,'Date invalide (AAAA-MM-JJTHH:MM).');
 return $date->format('Y-m-d H:i:s');
}
function assistantSummary(array $values): string {
 $labels=['name'=>'Nom','company'=>'Entreprise','email'=>'E-mail','phone'=>'Téléphone','source'=>'Source','notes'=>'Notes','stage'=>'Statut','owner_id'=>'Responsable ID','priority'=>'Priorité','value_amount'=>'Valeur MAD','tags'=>'Tags','kind'=>'Type','scheduled'=>'Date','detail'=>'Objet','context'=>'Canal','done'=>'Terminé','admin'=>'Administrateur','active'=>'Actif'];
 global $stages,$types;
 $result=[];
 foreach($values as $key=>$value){
  if($key==='stage')$value=$stages[(int)$value]??$value;
  if($key==='kind')$value=$types[(int)$value]??$value;
  if($key==='priority')$value=['Faible','Normale','Haute'][(int)$value]??$value;
  $result[]=($labels[$key]??$key).': '.($value===''?'(vide)':(string)$value);
 }
 return implode(' · ',$result);
}
function assistantDetails(array $action,array $lead,bool $run): string {
 $old=$lead['id']?crmDetails($lead['id']):['priority'=>0,'value_amount'=>0,'tags'=>'','custom_values'=>'{}'];
 $priority=array_key_exists('priority',$action)?assistantInt($action['priority'],0,2):(int)$old['priority'];
 $amount=$old['value_amount'];
 if(array_key_exists('amount',$action)){
  $amount=$action['amount'];
  assistantRequire((is_int($amount)||is_float($amount)||is_string($amount)) && is_numeric($amount) && is_finite((float)$amount) && (float)$amount>=0 && (float)$amount<=999999999999,'Valeur estimée invalide.');
  $amount=number_format((float)$amount,2,'.','');
 }
 $tags=array_key_exists('tags',$action)?implode(', ',crmTags(assistantString($action['tags'],500))):(string)$old['tags'];
 $custom=json_decode($old['custom_values']??'{}',true)?:[];
 $changes=[];
 foreach(['priority'=>$priority,'amount'=>$amount,'tags'=>$tags] as $key=>$val)if(array_key_exists($key,$action))$changes[$key==='amount'?'value_amount':$key]=$val;
 if(array_key_exists('custom',$action)){
  assistantRequire(is_array($action['custom']) && count($action['custom'])<=30,'Champs personnalisés invalides.');
  foreach($action['custom'] as $fid=>$value){
   $fid=assistantInt($fid);$label=queryDB('SELECT label FROM custom_fields WHERE id=?',[$fid])->fetchColumn();
   assistantRequire($label!==false,'Champ personnalisé introuvable.');
   $custom[$fid]=assistantString($value,500);$changes[$label]=$custom[$fid];
  }
 }
 assistantRequire($changes,'Aucune information à modifier.');
 if($run){
  queryDB('DELETE FROM lead_details WHERE lead_id=?',[$lead['id']]);
  queryDB('INSERT INTO lead_details(lead_id,priority,value_amount,tags,custom_values) VALUES(?,?,?,?,?)',[$lead['id'],$priority,$amount,$tags,json_encode($custom,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
 }
 return assistantSummary($changes);
}
// Called with $run=false to show a preview and with $run=true inside a transaction.
// Never executes model-supplied SQL, PHP, links or arbitrary fields.
function assistantMutation(array $a,array $user,bool $run=false,string $password=''): array {
 global $db,$stages;
 $type=assistantString($a['type']??'',40,true);$scope=assistantScope($user);
 $admin=!empty($user['admin']);$link='?p=leads';$summary='';$title='';$needsPassword=false;
 if(in_array($type,['create','edit','stage','assign'],true)){
  $creating=$type==='create';
  $lead=$creating?['id'=>0,'name'=>'','company'=>'','email'=>'','phone'=>'','source'=>'','notes'=>'','stage'=>0,'owner_id'=>$user['id']]:assistantLead($user,$a['id']??null);
  $changes=[];
  foreach(['name'=>120,'company'=>120,'email'=>190,'phone'=>40,'source'=>120,'notes'=>5000] as $key=>$max){
   if(array_key_exists($key,$a)){
    $changes[$key]=match($key){'email'=>assistantEmail($a[$key]),'phone'=>assistantPhone($a[$key]),default=>assistantString($a[$key],$max,$key==='name')};
   }
  }
  if(array_key_exists('stage',$a))$changes['stage']=assistantInt($a['stage'],0,4);
  if(array_key_exists('owner_id',$a))$changes['owner_id']=assistantOwner($user,$a['owner_id']);
  $detailKeys=array_intersect_key($a,array_flip(['priority','amount','tags','custom']));
  assistantRequire($creating || $changes || $detailKeys,'Aucune modification demandée.');
  $next=array_replace($lead,$changes);
  assistantRequire((string)$next['name']!=='' && ((string)$next['email']!=='' || (string)$next['phone']!==''),'Nom et au moins un moyen de contact requis.');
  if($creating || isset($changes['email']) || isset($changes['phone']))
   assistantRequire(!crmDuplicate((string)$next['email'],(string)$next['phone'],$scope,(int)$lead['id']),'Un lead utilise déjà cet e-mail ou téléphone.');
  if($detailKeys)assistantDetails($detailKeys,$lead,false);
  if($run){
   if($creating){
    queryDB('INSERT INTO leads(name,company,email,phone,source,notes,stage,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[$next['name'],$next['company'],$next['email'],$next['phone'],$next['source'],$next['notes'],$next['stage'],$next['owner_id'],date('Y-m-d H:i:s')]);
    $next['id']=(int)$db->lastInsertId();
   }elseif($changes){
    $sets=array_map(fn($k)=>$k.'=?',array_keys($changes));
    queryDB('UPDATE leads SET '.implode(',',$sets).' WHERE id=?',[...array_values($changes),$lead['id']]);
   }
   if($detailKeys)assistantDetails($detailKeys,$next,true);
  }
  $title=$creating?'Créer le lead '.$next['name']:'Modifier '.$lead['name'].' (#'.$lead['id'].')';
  $summary=implode(' · ',array_filter([assistantSummary($changes),$detailKeys?assistantDetails($detailKeys,$lead,false):'']));
  if($next['id'])$link='?id='.$next['id'];
 }elseif($type==='details'){
  $lead=assistantLead($user,$a['id']??null);
  $summary=assistantDetails($a,$lead,$run);$title='Modifier les détails de '.$lead['name'];$link='?id='.$lead['id'];
 }elseif(in_array($type,['archive','restore'],true)){
  $lead=assistantLead($user,$a['id']??null,true);$archived=$type==='archive'?1:0;
  assistantRequire((int)$lead['archived']!==$archived,'Le lead est déjà dans cet état.');
  if($run)queryDB('UPDATE leads SET archived=? WHERE id=?',[$archived,$lead['id']]);
  $title=($archived?'Archiver ':'Restaurer ').$lead['name'];$summary='Lead #'.$lead['id'].' · Historique conservé.';$link='?id='.$lead['id'];
 }elseif(in_array($type,['schedule','edit_activity','done','reopen_activity'],true)){
  $lead=assistantLead($user,$a['id']??null);$existing=null;
  if($type!=='schedule'){
   $aid=assistantInt($a['aid']??null);$existing=queryDB('SELECT * FROM activities WHERE id=? AND lead_id=?',[$aid,$lead['id']])->fetch();
   assistantRequire($existing,'Activité introuvable pour ce lead.');
  }
  if(in_array($type,['done','reopen_activity'],true)){
   $done=$type==='done'?1:0;
   assistantRequire((int)$existing['done']!==$done,'Activité déjà dans cet état.');
   assistantRequire($done===1 || (int)$existing['kind']!==2,'Une interaction reste terminée.');
   if($run)queryDB('UPDATE activities SET done=? WHERE id=? AND lead_id=?',[$done,$aid,$lead['id']]);
   $title=$done?'Terminer le suivi':'Rouvrir le suivi';$summary=$existing['detail'].' · '.$lead['name'].' · #'.$aid;
  }else{
   $kind=isset($a['kind'])?assistantInt($a['kind'],0,2):(int)($existing['kind']??0);
   $when=isset($a['scheduled'])?assistantDate($a['scheduled']):($existing['scheduled']??null);
   assistantRequire($when,'Choisissez une date et une heure.');
   $detail=assistantString($a['detail']??$existing['detail']??'',3000,true);
   $context=assistantString($a['context']??$existing['context']??'',150,$kind===2);
   $done=(int)($kind===2 || !empty($existing['done']));
   if($run){
    if($existing)queryDB('UPDATE activities SET kind=?,scheduled=?,detail=?,context=?,done=? WHERE id=? AND lead_id=?',[$kind,$when,$detail,$context,$done,$aid,$lead['id']]);
    else queryDB('INSERT INTO activities(kind,scheduled,detail,context,done,lead_id,author_id) VALUES(?,?,?,?,?,?,?)',[$kind,$when,$detail,$context,$done,$lead['id'],$user['id']]);
   }
   $title=($existing?'Modifier le suivi de ':'Planifier pour ').$lead['name'];
   $summary=assistantSummary(['kind'=>$kind,'scheduled'=>$when,'detail'=>$detail,'context'=>$context]);
  }
  $link='?id='.$lead['id'];
 }elseif(in_array($type,['add_field','remove_field'],true)){
  assistantRequire($admin);
  if($type==='add_field'){
   $label=assistantString($a['label']??'',120,true);assistantRequire(!queryDB('SELECT id FROM custom_fields WHERE label=?',[$label])->fetchColumn(),'Ce champ existe déjà.');
   if($run)queryDB('INSERT INTO custom_fields(label) VALUES(?)',[$label]);
   $title='Ajouter le champ personnalisé';$summary=$label;
  }else{
   $fid=assistantInt($a['field_id']??null);$label=queryDB('SELECT label FROM custom_fields WHERE id=?',[$fid])->fetchColumn();
   assistantRequire($label!==false,'Champ introuvable.');
   if($run)queryDB('DELETE FROM custom_fields WHERE id=?',[$fid]);
   $title='Supprimer le champ personnalisé';$summary=$label.' · Le champ ne sera plus affiché.';
  }
  $link='?p=settings';
 }elseif(in_array($type,['create_user','edit_user','reset_password'],true)){
  assistantRequire($admin);
  $creating=$type==='create_user';
  $account=$creating?['id'=>0,'name'=>'','email'=>'','admin'=>0,'active'=>1]:queryDB('SELECT id,name,email,admin,active FROM users WHERE id=?',[assistantInt($a['uid']??null)])->fetch();
  assistantRequire($account,'Utilisateur introuvable.');
  $changes=[];
  foreach(['name','email','admin','active'] as $k)if(array_key_exists($k,$a))$changes[$k]=match($k){'name'=>assistantString($a[$k],120,true),'email'=>assistantEmail($a[$k],true),default=>assistantInt($a[$k],0,1)};
  $next=array_replace($account,$changes);$needsPassword=$creating || $type==='reset_password';
  assistantRequire($changes || $needsPassword,'Aucune modification.');
  assistantRequire($next['name']!=='' && $next['email']!=='','Nom et adresse e-mail requis.');
  assistantRequire((int)$account['id']!==(int)$user['id'] || ($next['admin'] && $next['active']),'Gardez votre propre compte administrateur actif.');
  assistantRequire(!queryDB('SELECT id FROM users WHERE email=? AND id<>?',[$next['email'],$account['id']])->fetchColumn(),'Adresse déjà utilisée.');
  if($run){
   if($needsPassword)assistantRequire(strlen($password)>=10 && strlen($password)<=72,'Saisissez un mot de passe de 10 à 72 octets dans la confirmation.');
   if($creating)queryDB('INSERT INTO users(name,email,admin,active,password_hash) VALUES(?,?,?,?,?)',[$next['name'],$next['email'],$next['admin'],$next['active'],password_hash($password,PASSWORD_DEFAULT)]);
   else{
    if($needsPassword)$changes['password_hash']=password_hash($password,PASSWORD_DEFAULT);
    $sets=array_map(fn($k)=>$k.'=?',array_keys($changes));queryDB('UPDATE users SET '.implode(',',$sets).' WHERE id=?',[...array_values($changes),$account['id']]);
   }
  }
  $title=($creating?'Créer le compte ':($needsPassword?'Réinitialiser le mot de passe de ':'Modifier le compte ')).$next['name'];
  // Never store or display any password value or hash.
  unset($changes['password_hash']);
  $summary=assistantSummary($changes).($needsPassword?' · Mot de passe à saisir directement dans la confirmation.':'');$link='?p=users';
 }else throw new DomainException('Action non prise en charge.');
 return ['title'=>$title,'summary'=>trim($summary),'link'=>$link,'password'=>$needsPassword];
}
