<?php
require __DIR__.'/../db.php';
require __DIR__.'/../crm_features.php';
require __DIR__.'/../assistant_actions.php';
function verify($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$admin=queryDB('SELECT id,name,admin FROM users WHERE admin=1 LIMIT 1')->fetch();
$rep=queryDB('SELECT id,name,admin FROM users WHERE admin=0 LIMIT 1')->fetch();
verify($admin&&$rep,'Demo users required');
$lead=queryDB('SELECT id FROM leads WHERE owner_id=? AND archived=0 LIMIT 1',[$admin['id']])->fetchColumn();
$db->beginTransaction();
try{
 $preview=assistantMutation(['type'=>'edit','id'=>$lead,'notes'=>'Assistant preview'],$admin);
 verify(str_contains($preview['summary'],'Assistant preview'),'preview summary');
 verify(queryDB('SELECT notes FROM leads WHERE id=?',[$lead])->fetchColumn()!=='Assistant preview','preview must not write');
 assistantMutation(['type'=>'edit','id'=>$lead,'notes'=>'Assistant applied','priority'=>2,'amount'=>1234,'tags'=>'test, demo'],$admin,true);
 verify(queryDB('SELECT notes FROM leads WHERE id=?',[$lead])->fetchColumn()==='Assistant applied','edit record');
 verify((int)crmDetails($lead)['priority']===2,'edit details');
 try{assistantMutation(['type'=>'edit','id'=>$lead,'notes'=>'unauthorized'],$rep,true);throw new RuntimeException('scope bypass');}catch(DomainException $expected){}
 assistantMutation(['type'=>'add_field','label'=>'Assistant test field'],$admin,true);
 $fid=queryDB('SELECT id FROM custom_fields WHERE label=?',['Assistant test field'])->fetchColumn();
 assistantMutation(['type'=>'details','id'=>$lead,'custom'=>[$fid=>'value']],$admin,true);
 verify(json_decode(crmDetails($lead)['custom_values'],true)[$fid]==='value','custom field value');
 $p=assistantMutation(['type'=>'create_user','name'=>'Assistant demo','email'=>'assistant-user@example.test'],$admin);
 verify($p['password']===true,'password requirement');
 assistantMutation(['type'=>'create_user','name'=>'Assistant demo','email'=>'assistant-user@example.test'],$admin,true,'Approved-Test-Password');
 $hash=queryDB('SELECT password_hash FROM users WHERE email=?',['assistant-user@example.test'])->fetchColumn();
 verify(password_verify('Approved-Test-Password',$hash),'password hashed');
 try{assistantMutation(['type'=>'edit_user','uid'=>$admin['id'],'active'=>0],$admin,true);throw new RuntimeException('admin self-lockout');}catch(DomainException $expected){}
 try{assistantMutation(['type'=>'add_field','label'=>'Forbidden'],$rep,true);throw new RuntimeException('admin access bypass');}catch(DomainException $expected){}
}finally{$db->rollBack();}
echo "Assistant action checks passed.\n";
require_once __DIR__.'/../chatbot.php';
foreach(['Bonjour','{"reply":"Bonjour"}',"```json\n{\"reply\":\"Bonjour\"}\n```"] as $content){
 $result=assistantDecode(json_encode(['choices'=>[['message'=>['content'=>$content]]]]));
 verify(str_starts_with($result['reply'],'Bonjour')&&empty($result['actions']),'provider reply parsing');
}
