<?php 

login_test();


clear_calling_stack();
//push_calling_url();

$entidad = $_GET['controller'];
if (!isValidTableName($entidad) ){
	die();
}
$metadata = EntityManager::GetEntity($entidad);
$vistas = EntityManager::GetVistas($metadata['id']);
$primera_vista = $vistas[0]["id"];
foreach ($vistas as $vista){
	if ($vista['inicial']==1){
		$primera_vista = $vista['id'];
	}
}
$metadata = EntityManager::GetEntity($entidad);
$grid_enabled = 1;



$is_admin = SecurityManager::UserIsAdmin($_SESSION['userid']);
$allowed = $is_admin;
//le decimos los informes que tiene la entidad 
$reports = EntityManager::GetReports($metadata['id'],1); //1 es para los informes de la lista, 0 para los informes de la ficha

if (!$is_admin){
	$perms = SecurityManager::GetEntityPermission($metadata['id'],$_SESSION['userid']);
	if ($perms!=null){
		$allowed = boolval($perms['read_access']);
	}	
	
}

if ($allowed){
	include('templates/list_form.php');
}else{
	include('templates/denied.php');
}
