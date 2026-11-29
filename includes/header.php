<?php
$dir=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/')),'/');
if(preg_match('~/(dashboards|actions)$~',$dir))$dir=dirname($dir);
$base=($dir==='/'||$dir==='.')?'':$dir;
$siteUrl=static fn($p)=>$base.'/'.ltrim($p,'/');
$pageTitle=$pageTitle??'Rapha Healthcare Facility';
$isDashboard=str_contains(str_replace('\\','/',$_SERVER['SCRIPT_NAME']??''),'/dashboards/');
$role=$_SESSION['role']??'';
$sidebarItems=match($role){
'patient'=>[['Overview','#dashboard-home'],['Book appointment','#book'],['Appointments','#appointments'],['Medical records','#records'],['Invoices','#invoices'],['Payment history','#payments']],
'doctor'=>[['Overview','#dashboard-home'],['Professional profile','#profile'],['Appointments','#appointments']],
'admin'=>[['Overview','#dashboard-home'],['Services','#services'],['Appointments','#appointments'],['Accounts','#accounts'],['Payments','#payments']],
default=>[]
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Compassionate healthcare at Rapha Healthcare Facility">
<title><?=htmlspecialchars($pageTitle,ENT_QUOTES,'UTF-8')?></title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<?php if($isDashboard):?>
<style><?php readfile(__DIR__.'/../assets/css/style.css'); ?></style>
<?php else:?>
<link rel="stylesheet" href="<?=$siteUrl('assets/css/style.css')?>?v=<?=filemtime(__DIR__.'/../assets/css/style.css')?>">
<?php endif?>
</head>
<body class="<?= $isDashboard ? 'dashboard-page' : 'bg-white' ?> text-slate-800">
<header class="<?= $isDashboard ? 'dashboard-header' : '' ?> relative z-40 flex min-h-[76px] items-center justify-between gap-4 bg-[#102c4b] px-5 text-white md:px-[6%]">
  <a class="dashboard-brand flex items-center gap-3 font-bold" href="<?=$siteUrl('index.php')?>">
    <span class="grid h-10 w-10 place-items-center rounded-xl border border-white/50 text-xl">R</span>
    <span class="header-brand-copy"><span>Rapha<span class="block text-[10px] font-normal uppercase tracking-widest text-sky-200">Healthcare</span></span><?php if($isDashboard):?><small class="dashboard-greeting">Welcome back, <?=htmlspecialchars($_SESSION['full_name']??'Patient',ENT_QUOTES,'UTF-8')?></small><?php endif?></span>
  </a>
  <?php if($isDashboard):?>
  <div class="dashboard-header-actions"><a class="dashboard-home-link" href="<?=$siteUrl('dashboards/'.$role.'.php')?>">Dashboard</a><span class="facility-workspace">Facility workspace</span><a class="dashboard-logout" href="../logout.php">Log out</a><button id="sidebar-toggle" class="sidebar-toggle" type="button" aria-expanded="false" aria-controls="dashboard-sidebar">Menu</button></div>
  <?php else:?>
  <button class="menu-toggle md:hidden" type="button" aria-expanded="false">Menu</button>
  <nav class="hidden items-center gap-6 text-sm md:flex"><a href="<?=$siteUrl('index.php')?>">Home</a><a href="<?=$siteUrl('about.php')?>">About</a><a href="<?=$siteUrl('services.php')?>">Services</a><a href="<?=$siteUrl('doctors.php')?>">Our doctors</a><a href="<?=$siteUrl('contact.php')?>">Contact</a></nav>
  <div class="hidden items-center gap-4 text-sm sm:flex"><a href="<?=$siteUrl('login.php')?>">Log in</a><a class="rounded bg-emerald-700 px-4 py-2 font-semibold" href="<?=$siteUrl('register.php')?>">Patient registration</a></div>
  <?php endif?>
</header>
<?php if($isDashboard):?>
<aside id="dashboard-sidebar" class="dashboard-sidebar" aria-label="Dashboard navigation">
  <div class="sidebar-brand"><span class="sidebar-monogram">R</span><div><p class="sidebar-brand-name">Rapha Healthcare</p><p class="sidebar-role-label"><?=htmlspecialchars(ucfirst($role),ENT_QUOTES,'UTF-8')?> workspace</p></div></div>
  <p class="sidebar-label">WORKSPACE MENU</p>
  <nav class="sidebar-links"><?php foreach($sidebarItems as [$label,$anchor]):?><a class="sidebar-link" href="<?=$anchor?>"><?=htmlspecialchars($label,ENT_QUOTES,'UTF-8')?></a><?php endforeach?></nav>
  <div class="sidebar-bottom"><a href="<?=$siteUrl('index.php')?>">Visit public website</a></div>
</aside>
<button id="sidebar-backdrop" class="sidebar-backdrop" type="button" aria-label="Close navigation"></button>
<?php else:?>
<nav class="mobile-nav hidden flex-col gap-3 bg-[#102c4b] px-6 pb-5 text-white md:hidden"><a href="<?=$siteUrl('index.php')?>">Home</a><a href="<?=$siteUrl('about.php')?>">About</a><a href="<?=$siteUrl('services.php')?>">Services</a><a href="<?=$siteUrl('doctors.php')?>">Our doctors</a><a href="<?=$siteUrl('contact.php')?>">Contact</a><a href="<?=$siteUrl('login.php')?>">Log in</a><a href="<?=$siteUrl('register.php')?>">Register</a></nav>
<?php endif?>