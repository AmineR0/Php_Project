<?php
date_default_timezone_set('Africa/Casablanca');
$stages=['Nouveau','Contacté','En négociation','Converti','Perdu'];
$types=['Relance','Rendez-vous','Interaction'];
$localFile=__DIR__.'/data/mysql-local.json';
$local=is_file($localFile)?json_decode(file_get_contents($localFile),true):[];
if(!is_array($local)) $local=[];
$dsn=getenv('DB_DSN') ?: ($local['dsn']??'mysql:host=127.0.0.1;port=3306;dbname=sillage_crm_646fbe65;charset=utf8mb4');
$sqlite=str_starts_with($dsn,'sqlite:');
$db=new PDO($dsn,getenv('DB_USER')?:($local['user']??'root'),getenv('DB_PASS')!==false?getenv('DB_PASS'):($local['password']??''),[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES=>false
]);
if($sqlite){$db->exec('PRAGMA foreign_keys=ON');$db->exec('PRAGMA busy_timeout=5000');}
function queryDB($sql,$values=[]){
 global $db;
 $stmt=$db->prepare($sql);
 $stmt->execute($values);
 return $stmt;
}
