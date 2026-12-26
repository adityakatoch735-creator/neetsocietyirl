<?php
/** Rows that still point at the deleted cascade-smoke tree; 0 means the cascade was complete. */
require __DIR__ . '/../includes/bootstrap.php';
$q = "SELECT id FROM chapters WHERE code = 'CSMC'";
echo (int) q_val("SELECT COUNT(*) FROM units WHERE code = 'CSMU'")
   + (int) q_val("SELECT COUNT(*) FROM chapters WHERE code = 'CSMC'")
   + (int) q_val("SELECT COUNT(*) FROM subjects WHERE slug = 'casc-smoke'")
   + (int) q_val("SELECT COUNT(*) FROM lectures WHERE title = 'Cascade Lecture'")
   + (int) q_val("SELECT COUNT(*) FROM notes WHERE title = 'Cascade Note'")
   + (int) q_val("SELECT COUNT(*) FROM questions WHERE question = 'Cascade question?'") . "\n";
