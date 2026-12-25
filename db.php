<?php
date_default_timezone_set('Africa/Casablanca');
$stages=['Nouveau','Contacté','En négociation','Converti','Perdu'];
$types=['Relance','Rendez-vous','Interaction'];
$dsn=getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=sillage_crm_646fbe65;charset=utf8mb4';
$sqlite=str_starts_with($dsn,'sqlite:');
$db=new PDO($dsn,getenv('DB_USER')?:'root',getenv('DB_PASS')?:'',[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES=>false
]);
if($sqlite) $db->exec('PRAGMA foreign_keys=ON');
function queryDB($sql,$values=[]){
 global $db;
 $stmt=$db->prepare($sql);
 $stmt->execute($values);
 return $stmt;
}
