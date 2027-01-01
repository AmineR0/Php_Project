<?php
// Additional CRM data is stored separately so existing lead records remain usable.
function crmSchema() {
 global $db,$sqlite;
 $key=$sqlite?'INTEGER PRIMARY KEY':'INT AUTO_INCREMENT PRIMARY KEY';
 $db->exec("CREATE TABLE IF NOT EXISTS lead_details(
  lead_id INT PRIMARY KEY, priority INT DEFAULT 0, value_amount DECIMAL(14,2) DEFAULT 0,
  tags TEXT, custom_values TEXT, FOREIGN KEY(lead_id) REFERENCES leads(id))");
 $db->exec("CREATE TABLE IF NOT EXISTS custom_fields(
  id $key, label VARCHAR(120) NOT NULL UNIQUE)");
}
// Avoid running DDL for every normal web request; upgrade older installations on demand.
function crmEnsureSchema() {
 try {
  queryDB('SELECT lead_id FROM lead_details LIMIT 0');
  queryDB('SELECT id FROM custom_fields LIMIT 0');
 } catch (PDOException $e) {
  // Only missing-table errors should trigger an upgrade.
  if ($e->getCode()!=='42S02' && !($e->getCode()==='HY000' && str_contains($e->getMessage(),'no such table'))) throw $e;
  crmSchema();
 }
}
function crmIndexes() {
 global $db,$sqlite;
 $indexes=[
  'idx_leads_owner_archive'=>['leads','owner_id,archived,stage'],
  'idx_leads_archive_stage'=>['leads','archived,stage'],
  'idx_leads_created'=>['leads','created_at'],
  'idx_leads_email'=>['leads','email'],
  'idx_activities_lead_done_date'=>['activities','lead_id,done,scheduled'],
  'idx_activities_pending_date'=>['activities','done,scheduled'],
 ];
 foreach($indexes as $name=>[$table,$columns]){
  if($sqlite){$db->exec("CREATE INDEX IF NOT EXISTS $name ON $table($columns)");continue;}
  if(!queryDB('SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',[$table,$name])->fetchColumn())
   $db->exec("CREATE INDEX $name ON $table($columns)");
 }
}
function crmTags($text) {
 $tags=[];
 foreach(explode(',',(string)$text) as $tag){
  $tag=trim($tag);
  if($tag!=='' && mb_strlen($tag)<=40) $tags[mb_strtolower($tag)]=$tag;
 }
 return array_slice(array_values($tags),0,12);
}
function crmScore($stage,$priority,$lastContact,$nextAction) {
 $score=[15,30,50,85,0][(int)$stage]??0;
 $score+=min(2,max(0,(int)$priority))*10;
 if(!in_array((int)$stage,[3,4],true)){
  if($nextAction && $nextAction<date('Y-m-d H:i:s')) $score+=10;
  if($lastContact && $lastContact<date('Y-m-d H:i:s',strtotime('-30 days'))) $score+=5;
 }
 return min(100,$score);
}
function crmDuplicate($email,$phone,$scope,$exclude=0) {
 $email=(string)$email;
 $digits=preg_replace('/[^0-9]/','',(string)$phone);
 $conditions=[];$args=[$exclude];
 if($email!==''){ $conditions[]='LOWER(l.email)=?';$args[]=mb_strtolower($email); }
 // Compare common phone formatting consistently in PHP.
 if($digits!==''){
  foreach(queryDB("SELECT l.id,l.name,l.phone FROM leads l WHERE $scope AND l.id<>? AND l.archived=0 AND l.phone<>''",[$exclude]) as $row)
   if(preg_replace('/[^0-9]/','',(string)$row['phone'])===$digits) return $row;
 }
 if(!$conditions) return false;
 return queryDB("SELECT l.id,l.name FROM leads l WHERE $scope AND l.id<>? AND l.archived=0 AND (".implode(' OR ',$conditions).") LIMIT 1",$args)->fetch();
}
function crmDetails($id) {
 return queryDB('SELECT * FROM lead_details WHERE lead_id=?',[$id])->fetch() ?: [
  'priority'=>0,'value_amount'=>0,'tags'=>'','custom_values'=>'{}'];
}
function crmSaveDetails($id,$priority,$amount,$tags,$custom) {
 global $db;
 $db->beginTransaction();
 try {
  queryDB('DELETE FROM lead_details WHERE lead_id=?',[$id]);
  queryDB('INSERT INTO lead_details(lead_id,priority,value_amount,tags,custom_values) VALUES(?,?,?,?,?)',
   [$id,$priority,$amount,implode(', ',$tags),json_encode($custom,JSON_UNESCAPED_UNICODE)]);
  $db->commit();
 }catch(Throwable $e){$db->rollBack();throw $e;}
}
function crmLeadStats($id) {
 return queryDB('SELECT MAX(CASE WHEN done=1 THEN scheduled END) last_contact,
  MIN(CASE WHEN done=0 THEN scheduled END) next_action FROM activities WHERE lead_id=?',[$id])->fetch();
}
function crmAssistantContext($scope,$question='') {
 $counts=queryDB("SELECT stage,COUNT(*) n FROM leads l WHERE $scope AND archived=0 GROUP BY stage")->fetchAll();
 $where='';$args=[];$order='l.id DESC';
 if(preg_match('/inactif|inactive|not contacted|no contact|sans contact|30 jours|30 days|longtemps/iu',$question)){
  $where=" AND COALESCE((SELECT MAX(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=1),l.created_at)<?";
  $args[] = date('Y-m-d H:i:s',strtotime('-30 days'));
 }
 if(preg_match('/tomorrow|demain/iu',$question)){
  $where.=" AND EXISTS(SELECT 1 FROM activities a WHERE a.lead_id=l.id AND a.done=0 AND a.scheduled>=? AND a.scheduled<?)";
  $args[]=date('Y-m-d 00:00:00',strtotime('tomorrow'));$args[]=date('Y-m-d 00:00:00',strtotime('+2 days'));
 }elseif(preg_match('/today|aujourd.hui/iu',$question)){
  $where.=" AND EXISTS(SELECT 1 FROM activities a WHERE a.lead_id=l.id AND a.done=0 AND a.scheduled>=? AND a.scheduled<?)";
  $args[]=date('Y-m-d 00:00:00');$args[]=date('Y-m-d 00:00:00',strtotime('tomorrow'));
 }elseif(preg_match('/overdue|en retard/iu',$question)){
  $where.=" AND EXISTS(SELECT 1 FROM activities a WHERE a.lead_id=l.id AND a.done=0 AND a.scheduled<?)";
  $args[]=date('Y-m-d H:i:s');
 }
 $rows=queryDB("SELECT l.id,l.name,l.company,l.stage,l.created_at,
  (SELECT MAX(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=1) last_contact,
  (SELECT MIN(a.scheduled) FROM activities a WHERE a.lead_id=l.id AND a.done=0) next_action,
  d.priority,d.value_amount,d.tags
  FROM leads l LEFT JOIN lead_details d ON d.lead_id=l.id WHERE $scope AND l.archived=0 $where ORDER BY $order LIMIT 60",$args)->fetchAll();
 $events=queryDB("SELECT a.lead_id,l.name,a.kind,a.scheduled FROM activities a JOIN leads l ON l.id=a.lead_id
  WHERE $scope AND l.archived=0 AND a.done=0 ORDER BY a.scheduled LIMIT 40")->fetchAll();
 $team=queryDB("SELECT u.name,COUNT(*) total,SUM(CASE WHEN l.stage=3 THEN 1 ELSE 0 END) converted
  FROM leads l JOIN users u ON u.id=l.owner_id WHERE $scope AND l.archived=0 GROUP BY u.id,u.name")->fetchAll();
 return ['today'=>date('Y-m-d'),'stage_counts'=>$counts,'leads'=>$rows,'pending_actions'=>$events,'team'=>$team,
  'note'=>'At most 60 matching leads and 40 pending actions. Date and inactivity filters are applied for common questions.'];
}
