<?php
// Called after the usual sign-in check.
function crmFeatureActions($action,$id,$lead,$scope,$admin,$user) {
 global $db,$stages;
 if($action==='details'){
  check($lead && !$lead['archived']);
  $priority=field('priority');
  check(in_array($priority,['0','1','2'],true),'Priorité invalide.');
  $amount=field('amount',16);
  check($amount!=='' && is_numeric($amount) && (float)$amount>=0 && (float)$amount<=999999999999,'Montant invalide.');
  $custom=[];
  foreach(queryDB('SELECT id FROM custom_fields ORDER BY id') as $f)
   $custom[$f['id']]=field('custom_'.$f['id'],500);
  crmSaveDetails($id,$priority,$amount,crmTags(field('tags',500)),$custom);
  go('?id='.$id,'Détails enregistrés.');
 }
 if($action==='custom_field'){
  check($admin);
  $label=field('label',120,true);
  check(!queryDB('SELECT id FROM custom_fields WHERE label=?',[$label])->fetch(),'Ce champ existe déjà.');
  queryDB('INSERT INTO custom_fields(label) VALUES(?)',[$label]);
  go('?p=settings','Champ ajouté.');
 }
 if($action==='remove_field'){
  check($admin);
  queryDB('DELETE FROM custom_fields WHERE id=?',[(int)field('field_id')]);
  go('?p=settings','Champ supprimé.');
 }
 if($action==='import_preview'){
  $owner=$admin?(int)field('owner'):(int)$user['id'];
  check(queryDB('SELECT id FROM users WHERE id=? AND active=1',[$owner])->fetch(),'Responsable invalide.');
  $file=$_FILES['csv']??null;
  check($file && $file['error']===UPLOAD_ERR_OK && $file['size']<=2000000,'Fichier CSV requis, 2 Mo maximum.');
  $stream=fopen($file['tmp_name'],'r');
  check($stream,'Lecture impossible.');
  $line=fgets($stream);
  check($line!==false,'Fichier vide.');
  $delimiter=substr_count($line,';')>=substr_count($line,',')?';':',';
  rewind($stream);
  $header=fgetcsv($stream,0,$delimiter,'"','');
  $aliases=['nom'=>'name','name'=>'name','entreprise'=>'company','company'=>'company','e-mail'=>'email','email'=>'email','téléphone'=>'phone','telephone'=>'phone','phone'=>'phone','source'=>'source','notes'=>'notes','statut'=>'stage','stage'=>'stage'];
  $keys=[];
  foreach($header?:[] as $cell){
   $key=mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/','',(string)$cell)));
   $keys[]=$aliases[$key]??'';
  }
  check(in_array('name',$keys,true) && (in_array('email',$keys,true)||in_array('phone',$keys,true)),'Colonnes Nom et E-mail ou Téléphone requises.');
  $rows=[];$skipped=0;$seen=[];
  while(($line=fgetcsv($stream,0,$delimiter,'"',''))!==false){
   check(count($rows)+$skipped<500,'Limite de 500 lignes dépassée.');
   $r=[];
   foreach($keys as $i=>$key) if($key!=='') $r[$key]=trim((string)($line[$i]??''));
   $name=$r['name']??'';$email=mb_strtolower($r['email']??'');$phone=$r['phone']??'';
   $fingers=array_filter([$email!==''?'e:'.$email:null,$phone!==''?'p:'.preg_replace('/[^0-9]/','',$phone):null]);
   if($name==='' || mb_strlen($name)>120 || (!$email && !$phone) ||
      ($email!=='' && (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)) ||
      ($phone!=='' && (strlen($phone)>40 || !preg_match('/^[+0-9 ().-]+$/',$phone) || strlen(preg_replace('/\D/','',$phone))<6)) ||
      array_intersect($fingers,array_keys($seen)) || crmDuplicate($email,$phone,$scope)){ $skipped++;continue; }
   $stage=$r['stage']??'0';
   $stageKey=array_search(mb_strtolower($stage),array_map('mb_strtolower',$stages),true);
   if($stageKey!==false) $stage=(string)$stageKey;
   if(!isset($stages[$stage])) $stage='0';
   foreach($fingers as $finger) $seen[$finger]=true;
   $rows[]=[ $name,mb_substr($r['company']??'',0,120),$email,$phone,mb_substr($r['source']??'',0,120),mb_substr($r['notes']??'',0,5000),(int)$stage ];
  }
  fclose($stream);
  $_SESSION['crm_import']=['rows'=>$rows,'skipped'=>$skipped,'owner'=>$owner];
  go('?p=import','Aperçu prêt.');
 }
 if($action==='import_commit'){
  $preview=$_SESSION['crm_import']??null;
  check($preview && $preview['rows'],'Aucun aperçu à importer.');
  $owner=$admin?(int)$preview['owner']:(int)$user['id'];
  check(queryDB('SELECT id FROM users WHERE id=? AND active=1',[$owner])->fetch(),'Responsable invalide.');
  $count=0;$skipped=(int)$preview['skipped'];
  $db->beginTransaction();
  try {
   foreach($preview['rows'] as $r){
    if(crmDuplicate($r[2],$r[3],$scope)){ $skipped++;continue; }
    queryDB('INSERT INTO leads(name,company,email,phone,source,notes,stage,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[...$r,$owner,date('Y-m-d H:i:s')]);
    $count++;
   }
   $db->commit();
  }catch(Throwable $e){$db->rollBack();throw $e;}
  unset($_SESSION['crm_import']);
  go('?p=leads',"$count lead(s) importé(s), $skipped ignoré(s).");
 }
 if($action==='import_cancel'){unset($_SESSION['crm_import']);go('?p=import');}
}
