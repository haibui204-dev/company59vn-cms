<?php
$p = $argv[1];
$db = new PDO('sqlite:'.$p);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$out = [];
$out['news'] = $db->query("select slug from oc_news where status=1 and slug is not null and slug<>'' limit 1")->fetchColumn();
$out['project'] = $db->query("select slug from oc_congtrinhxaydung where slug is not null and slug<>'' limit 1")->fetchColumn();
$out['investment'] = $db->query("select slug from oc_duandautu where slug is not null and slug<>'' limit 1")->fetchColumn();
$out['subsidiary'] = $db->query("select slug from oc_congtythanhvien where slug is not null and slug<>'' limit 1")->fetchColumn();
foreach ($out as $k => $v) echo $k, '=', $v, "\n";
