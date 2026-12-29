<?php
// Shared by the lead list and CSV export so both show the same selection.
function leadSelection($scope, $archived=false) {
 global $stages;
 $q=is_string($_GET['q']??null)?trim($_GET['q']):'';
 $stage=is_string($_GET['stage']??null)?$_GET['stage']:'';
 $owner=is_string($_GET['owner']??null)?$_GET['owner']:'';
 $tag=is_string($_GET['tag']??null)?trim(mb_substr($_GET['tag'],0,40)):'';
 $sort=is_string($_GET['sort']??null)?$_GET['sort']:'recent';
 $orders=['recent'=>'l.id DESC','name'=>'l.name ASC,l.id DESC','old'=>'l.id ASC','stage'=>'l.stage ASC,l.id DESC'];
 if(!isset($orders[$sort])) $sort='recent';
 $sql=" FROM leads l JOIN users u ON u.id=l.owner_id WHERE $scope AND l.archived=?";
 $params=[(int)$archived];
 if($q!==''){
  $sql.=' AND (l.name LIKE ? OR l.company LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.source LIKE ?)';
  array_push($params,...array_fill(0,5,"%$q%"));
 }
 if($stage!=='' && isset($stages[$stage])){ $sql.=' AND l.stage=?'; $params[]=$stage; }
 else $stage='';
 if($tag!==''){ $sql.=' AND EXISTS(SELECT 1 FROM lead_details d WHERE d.lead_id=l.id AND d.tags LIKE ?)';$params[]='%'.$tag.'%'; }
 if(ctype_digit($owner) && (int)$owner>0){ $sql.=' AND l.owner_id=?'; $params[]=(int)$owner; }
 else $owner='';
 return [$sql,$params,$orders[$sort],compact('q','stage','owner','sort','tag')];
}
function listUrl($page,$filters,$number=1) {
 $params=['p'=>$page]+array_filter($filters,fn($v)=>$v!=='' && $v!==null);
 if($number>1) $params['n']=$number;
 return '?'.http_build_query($params);
}
