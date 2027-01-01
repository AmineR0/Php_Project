<?php
require __DIR__.'/security.php';
securityHeaders();
startSecureSession();
require __DIR__.'/db.php';
require __DIR__.'/crm_features.php';
require __DIR__.'/crm_actions.php';
crmEnsureSchema();
$token=$_SESSION['token']??=bin2hex(random_bytes(32));
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function go($url,$message=''){
 $_SESSION['message']=$message;
 header('Location: '.$url,true,303);exit;
}
function check($ok,$message='Opération impossible.'){
 if(!$ok) throw new DomainException($message);
}
function field($key,$max=120,$required=false){
 $value=trim(postText($key));
 check(mb_strlen($value)<=$max && (!$required || $value!==''),'Champ manquant ou trop long.');
 return $value;
}
function emailField($required=false){
 $mail=strtolower(field('email',190,$required));
 check($mail==='' || filter_var($mail,FILTER_VALIDATE_EMAIL),'Adresse e-mail invalide.');
 return $mail;
}
$user=queryDB('SELECT id,name,admin FROM users WHERE id=? AND active=1',[$_SESSION['uid']??0])->fetch();
$admin=$user && $user['admin'];
$scope=$admin?'1=1':'l.owner_id='.(int)($user['id']??0);
$id=is_scalar($_GET['id']??null)?max(0,(int)$_GET['id']):0;
$lead=$id && $user ? queryDB("SELECT l.*,u.name owner FROM leads l JOIN users u ON u.id=l.owner_id WHERE l.id=? AND $scope",[$id])->fetch():null;
$message=$_SESSION['message']??'';
unset($_SESSION['message']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 // Assistant endpoints always return JSON, including expired sessions or malformed requests.
 $chatAction=$_POST['action']??null;
 if(is_string($chatAction) && in_array($chatAction,['chat','chat_connect','chat_disconnect','chat_state','chat_apply','chat_cancel','chat_clear'],true)){
  require __DIR__.'/chatbot.php';
  if(!$user || !validCsrf($token,$_POST['token']??null))assistantJson(['error'=>'Session expirée. Actualisez la page.'],403);
  assistantHandle($chatAction,$user);
 }
 try{
  check(validCsrf($token,$_POST['token']??null),'Session expirée. Actualisez la page.');
  $action=field('action');
  if($action==='login'){
   $attempts=array_values(array_filter($_SESSION['login_attempts']??[],fn($t)=>$t>time()-300));
   check(count($attempts)<5,'Trop de tentatives. Réessayez dans quelques minutes.');
   $mail=emailField(true);
   $password=postText('password');
   $account=queryDB('SELECT * FROM users WHERE email=? AND active=1',[$mail])->fetch();
   // Verify even for an unknown account to reduce timing differences.
   $hash=$account['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
   $valid=strlen($password)<=72 && password_verify($password,$hash);
   if(!$account || !$valid){
    $attempts[]=time();$_SESSION['login_attempts']=$attempts;
    check(false,'Identifiants incorrects ou compte désactivé.');
   }
   if(password_needs_rehash($hash,PASSWORD_DEFAULT))
    queryDB('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$account['id']]);
   session_regenerate_id(true);
   $_SESSION=['uid'=>$account['id'],'last_seen'=>time()];
   go('./');
  }
  if($action==='logout'){endSecureSession();header('Location: ./',true,303);exit;}
  check($user);
  if($action==='user'){
   check($admin);
   $uid=(int)field('uid');
   $name=field('name',120,true);
   $mail=emailField(true);
   $role=isset($_POST['admin'])?1:0;
   $active=isset($_POST['active'])?1:0;
   check($uid!=$user['id'] || ($role && $active),'Gardez votre compte administrateur actif.');
   check(!queryDB('SELECT id FROM users WHERE email=? AND id<>?',[$mail,$uid])->fetch(),'Adresse déjà utilisée.');
   $pwd=postText('password');
   check(($uid && $pwd==='') || (strlen($pwd)>=10 && strlen($pwd)<=72),'Mot de passe de 10 à 72 octets requis.');
   if($uid){
    $values=[$name,$mail,$role,$active];
    if($pwd!=='') $values[]=password_hash($pwd,PASSWORD_DEFAULT);
    $values[]=$uid;
    queryDB('UPDATE users SET name=?,email=?,admin=?,active=?'.($pwd!==''?',password_hash=?':'').' WHERE id=?',$values);
   }else queryDB('INSERT INTO users(name,email,admin,active,password_hash) VALUES(?,?,?,?,?)',[$name,$mail,$role,$active,password_hash($pwd,PASSWORD_DEFAULT)]);
   go('?p=users','Compte enregistré.');
  }
  crmFeatureActions($action,$id,$lead,$scope,$admin,$user);
  if($id) check($lead);
  if($action==='set_archive'){
   check($lead);
   $archived=field('archived');
   check(in_array($archived,['0','1'],true),'État invalide.');
   queryDB('UPDATE leads SET archived=? WHERE id=?',[(int)$archived,$id]);
   go('?p=leads',$archived==='1'?'Lead archivé.':'Lead restauré.');
  }
  if($action==='archive' && $lead){
   queryDB("UPDATE leads SET archived=1-archived WHERE id=?",[$id]);
   go('?p=leads',$lead['archived']?'Lead restauré.':'Lead archivé.');
  }
  check(!$lead || !$lead['archived']);
  if($action==='chat_edit'){
   check($lead);
   $values=[];
   foreach(['name'=>120,'company'=>120,'email'=>190,'phone'=>40,'source'=>120,'notes'=>5000] as $key=>$max){
    if(array_key_exists($key,$_POST)) $values[$key]=$key==='email'?emailField():field($key,$max,$key==='name');
   }
   check(count($values)>0,'Aucune modification.');
   $mail=$values['email']??$lead['email'];
   $phone=$values['phone']??$lead['phone'];
   check($mail!=='' || $phone!=='','Indiquez un téléphone ou une adresse e-mail.');
   check($phone==='' || preg_match('/^[+0-9 ().-]+$/',$phone) && strlen(preg_replace('/\D/','',$phone))>=6,'Téléphone invalide.');
   check(!crmDuplicate((string)$mail,(string)$phone,$scope,$id),'Un contact avec cet e-mail ou téléphone existe déjà.');
   $sets=array_map(fn($key)=>$key.'=?',array_keys($values));
   queryDB('UPDATE leads SET '.implode(',',$sets).' WHERE id=?',[...array_values($values),$id]);
   go('?id='.$id,'Lead enregistré.');
  }
  if($action==='stage'){
   check($lead);
   $stage=field('stage');
   check(isset($stages[$stage]),'Statut invalide.');
   queryDB('UPDATE leads SET stage=? WHERE id=?',[$stage,$id]);
   go(($_POST['return_to']??'')==='board'?'?p=board':'?id='.$id,'Statut mis à jour.');
  }
  if($action==='save'){
   $mail=emailField();
   $phone=field('phone',40);
   check($mail!=='' || $phone!=='','Indiquez un téléphone ou une adresse e-mail.');
   check($phone==='' || preg_match('/^[+0-9 ().-]+$/',$phone) && strlen(preg_replace('/\D/','',$phone))>=6,'Téléphone invalide.');
   $stage=field('stage');
   check(isset($stages[$stage]));
   $owner=$admin?(int)field('owner'):$user['id'];
   check(queryDB('SELECT id FROM users WHERE id=? AND active=1',[$owner])->fetch(),'Choisissez un responsable actif.');
   $values=[field('name',120,true),field('company'),$mail,$phone,field('source'),field('notes',5000),$stage,$owner];
   $duplicate=crmDuplicate($mail,$phone,$scope,$id);
   check(!$duplicate || isset($_POST['allow_duplicate']),'Un contact avec cet e-mail ou téléphone existe déjà. Vérifiez la liste ou cochez la confirmation de doublon.');
   if($id) queryDB('UPDATE leads SET name=?,company=?,email=?,phone=?,source=?,notes=?,stage=?,owner_id=? WHERE id=?',[...$values,$id]);
   else{
    queryDB('INSERT INTO leads(name,company,email,phone,source,notes,stage,owner_id,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[...$values,date('Y-m-d H:i:s')]);
    $id=$db->lastInsertId();
   }
   go('?id='.$id,'Lead enregistré.');
  }
  check($lead);
  $aid=(int)field('aid');
  if($aid) check(queryDB('SELECT id FROM activities WHERE id=? AND lead_id=? AND done=0',[$aid,$id])->fetch());
  if($action==='done' && $aid){
   queryDB('UPDATE activities SET done=1 WHERE id=? AND lead_id=?',[$aid,$id]);
  }elseif($action==='activity'){
   $kind=field('kind');
   $when=field('scheduled');
   $date=DateTime::createFromFormat('!Y-m-d\TH:i',$when);
   check(isset($types[$kind]) && $date && $date->format('Y-m-d\TH:i')===$when,'Date ou type invalide.');
   $values=[$kind,$date->format('Y-m-d H:i:s'),field('detail',3000,true),field('context',150,$kind==2),(int)($kind==2)];
   if($aid) queryDB('UPDATE activities SET kind=?,scheduled=?,detail=?,context=?,done=? WHERE id=? AND lead_id=?',[...$values,$aid,$id]);
   else queryDB('INSERT INTO activities(kind,scheduled,detail,context,done,lead_id,author_id) VALUES(?,?,?,?,?,?,?)',[...$values,$id,$user['id']]);
  }else check(false);
  go('?id='.$id,'Suivi mis à jour.');
 }catch(DomainException $e){$message=$e->getMessage();}
}
if($id && $user && !$lead){http_response_code(404);$message='Fiche inaccessible.';}
$page=$lead?'detail':(is_string($_GET['p']??null)?$_GET['p']:'home');
if(!in_array($page,['detail','home','leads','board','agenda','archive','users','analytics','search','notifications','import','settings']) || (in_array($page,['users','settings'],true)&&!$admin) || ($page==='detail'&&!$lead)) $page='home';
require __DIR__.'/lead_filters.php';
if($user && $page==='leads' && ($_GET['export']??'')==='csv'){
 [$from,$params,$order]=leadSelection($scope);
 $sql='SELECT l.name,l.company,l.email,l.phone,l.source,l.stage,l.notes,l.created_at,u.name owner'.$from;
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="sillage-leads.csv"');
 echo "\xEF\xBB\xBF";
 $out=fopen('php://output','w');
 fputcsv($out,['Nom','Entreprise','E-mail','Téléphone','Source','Statut','Notes','Créé le','Responsable'],';','"','');
 foreach(queryDB($sql.' ORDER BY '.$order,$params) as $row){
  $row['stage']=$stages[$row['stage']];
  fputcsv($out,array_map('csvSafe',array_values($row)),';','"','');
 }
 fclose($out);exit;
}
