<?php
if(PHP_SAPI!=='cli') exit;
if(!is_dir(__DIR__.'/data')) mkdir(__DIR__.'/data',0700);
require __DIR__.'/db.php';
$key=$sqlite?'INTEGER PRIMARY KEY':'INT AUTO_INCREMENT PRIMARY KEY';
$db->exec("CREATE TABLE IF NOT EXISTS users(
 id $key, name VARCHAR(120) NOT NULL, email VARCHAR(190) UNIQUE NOT NULL,
 password_hash VARCHAR(255) NOT NULL, admin INT DEFAULT 0, active INT DEFAULT 1)");
$db->exec("CREATE TABLE IF NOT EXISTS leads(
 id $key, owner_id INT NOT NULL, name VARCHAR(120) NOT NULL, company VARCHAR(120),
 email VARCHAR(190), phone VARCHAR(40), source VARCHAR(120), notes TEXT,
 stage INT NOT NULL, archived INT DEFAULT 0, created_at DATETIME NOT NULL,
 FOREIGN KEY(owner_id) REFERENCES users(id))");
$db->exec("CREATE TABLE IF NOT EXISTS activities(
 id $key, lead_id INT NOT NULL, author_id INT NOT NULL, kind INT NOT NULL,
 scheduled DATETIME NOT NULL, detail TEXT NOT NULL, context VARCHAR(150), done INT DEFAULT 0,
 FOREIGN KEY(lead_id) REFERENCES leads(id), FOREIGN KEY(author_id) REFERENCES users(id))");
require __DIR__.'/crm_features.php';
crmSchema();
crmIndexes();
if(queryDB('SELECT COUNT(*) FROM users')->fetchColumn()) exit("Base déjà initialisée.\n");
$demo=in_array('--demo',$argv,true);
if(!$demo && (strlen(getenv('ADMIN_PASSWORD')?:'')<12 || strlen(getenv('ADMIN_PASSWORD')?:'')>72)){fwrite(STDERR,"Définissez ADMIN_PASSWORD (12 à 72 caractères).\n");exit(1);}
$db->beginTransaction();
foreach(['Amine Rifai','Salma Idrissi'] as $i=>$name){
 queryDB('INSERT INTO users(name,email,password_hash,admin) VALUES(?,?,?,?)',
 [$name,$i?'salma@example.test':'admin@example.test',password_hash($demo?'Sillage-demo1':getenv('ADMIN_PASSWORD'),PASSWORD_DEFAULT),1-$i]);
 if(!$demo) break;
}
if($demo){
 $admin=queryDB('SELECT id FROM users WHERE admin=1')->fetchColumn();
 $rep=queryDB('SELECT id FROM users WHERE admin=0')->fetchColumn();
 $names=['Omar Alami','Hana Saidi','Ali Tazi','Sara Bennani','Anas Fassi','Yasmine Alaoui','Mehdi Naji','Lina El Amrani','Nora Chraibi','Samir Berrada','Adam Rami','Leila Zahra','Hiba Mansouri','Karim Lazrak','Rania Aziz','Ilyas Akram','Aya Ziani','Othmane Bennis','Hajar Idrissi','Amine Kabbaj','Nadia El Fassi','Youssef Amrani','Salma Benali','Rayan Alaoui'];
 $companies=['Atlas Studio','Mosaic','Novalis','Rimal','Casa Digital','Noria','Azul','Kenza Design','Medina Lab','Forma','Dune','Pulse'];
 foreach($names as $i=>$name){
  queryDB('INSERT INTO leads(owner_id,name,company,email,phone,source,notes,stage,created_at) VALUES(?,?,?,?,?,?,?,?,?)',
  [$i%3?$admin:$rep,$name,$companies[$i%12],strtolower(str_replace(' ','.',$name)).'@example.test','',['Site web','LinkedIn','Recommandation'][$i%3],'',[0,1,2,3,4,0,1,2,0,3,0,1,2,0,3,1,0,4,2,3,1,2,1,0][$i],date('Y-m-d H:i:s',strtotime('-'.(23-$i).' days'))]);
  $lead=$db->lastInsertId();
  if($i>=19){
   $k=$i-19;
   queryDB('INSERT INTO activities(lead_id,author_id,kind,scheduled,detail,context) VALUES(?,?,?,?,?,?)',
    [$lead,$admin,$k%2,date('Y-m-d',strtotime($k===4?'+1 day':'today')).' '.['09:30','11:00','14:30','16:00','10:00'][$k].':00',
    ['Rappeler après le devis','Présentation produit','Confirmer le budget','Démo de la solution','Suivi de la proposition'][$k],$k%2?'Visioconférence':'Téléphone']);
  }
 }
}
$db->commit();
if($demo && !getenv('DB_DSN')) touch(__DIR__.'/data/demo.flag');
echo "Base initialisée.\n";
