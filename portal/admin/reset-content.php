<?php
/** Admin-only reset of learning resources; preserves curriculum IDs and all student data. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_admin();
$tables=['lectures','notes','questions']; $counts=[];
foreach($tables as $table){$counts[$table]=(int)q_val('SELECT COUNT(*) FROM '.quote_ident($table),[],0);}
$done=false; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 if(($_POST['confirm_phrase']??'')!=='CLEAR LEARNING CONTENT'){$error='Confirmation phrase did not match. Nothing was deleted.';}
 else{try{db()->beginTransaction();foreach($tables as $table){q('DELETE FROM '.quote_ident($table));}db()->commit();$done=true;foreach($tables as $table){$counts[$table]=0;}}
 catch(Throwable $e){if(db()->inTransaction()){db()->rollBack();}error_log('Learning content reset failed: '.$e->getMessage());$error='Reset failed. No partial changes were committed.';}}
}
$ADMIN=['type'=>'reset-content']; require __DIR__.'/_top.php';
?>
<div class="admin-wrap"><div class="page-head"><div class="eyebrow">Maintenance</div><h1>Reset learning resources</h1><p class="muted">Clear existing lecture, notes and question entries to start with the new blank chapter layout.</p></div>
<?php if($done):?><div class="flash flash-ok">Learning resources cleared. Subjects, units, chapters, accounts and student progress were preserved.</div><?php elseif($error):?><div class="flash flash-error"><?=e($error)?></div><?php endif;?>
<div class="card"><h2>Records affected</h2><ul><li>Lectures: <?= (int)$counts['lectures']?></li><li>Notes: <?= (int)$counts['notes']?></li><li>Questions: <?= (int)$counts['questions']?></li></ul>
<h3>Preserved</h3><ul><li>Subjects, units and chapter metadata</li><li>Administrator and student accounts</li><li>Chapter progress, study logs, attempts and answer history</li></ul>
<?php if(!$done):?><form method="post" class="stack gap-m"><?=csrf_field()?><label for="confirm_phrase">Type <b>CLEAR LEARNING CONTENT</b> to confirm</label><input id="confirm_phrase" name="confirm_phrase" autocomplete="off" required><button class="btn btn-primary" type="submit">Clear learning resources</button><a class="btn btn-ghost" href="<?=e(url('portal/admin/index.php'))?>">Cancel</a></form><?php else:?><a class="btn btn-primary" href="<?=e(url('portal/admin/index.php'))?>">Return to Admin Panel</a><?php endif;?></div></div>
<?php require __DIR__.'/_bottom.php'; ?>
