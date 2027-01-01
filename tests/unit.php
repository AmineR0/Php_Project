<?php
require __DIR__.'/../security.php';
require __DIR__.'/../crm_features.php';
function expect($condition,$message){
    if(!$condition){fwrite(STDERR,"FAIL: $message\n");exit(1);}
}
expect(validCsrf('abc','abc'),'matching CSRF token');
expect(!validCsrf('abc',['abc']),'reject malformed CSRF token');
expect(!validCsrf('abc','wrong'),'reject wrong CSRF token');
expect(csvSafe('=1+1')==="'=1+1",'escape spreadsheet formula');
expect(csvSafe('  @SUM(A1)')==="'  @SUM(A1)",'escape whitespace-prefixed formula');
expect(csvSafe('Amine')==='Amine','preserve ordinary values');
expect(crmTags('Finance, finance, Maroc')===['finance','Maroc'],'case-insensitive unique tags');
expect(crmScore(0,0,null,null)===15,'new lead score');
expect(crmScore(3,2,null,null)===100,'score capped at 100');
expect(crmScore(0,1,null,date('Y-m-d H:i:s',time()-3600))===35,'overdue follow-up score');
echo "Unit checks passed.\n";
