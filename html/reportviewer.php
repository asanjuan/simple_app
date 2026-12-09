<?php
require_once 'autoload.php';
require_once 'lib/mpdf/vendor/autoload.php';

login_test();

$template_id = $_GET['template_id'];
$item =  $_GET['item'];

// Obtenemos el contenido de la plantilla
$template = query1("select * from app_report_templates where id = " . quote($template_id));

if ($_POST['operation'] == "pdf") {
	//obtenemos los datos del informe
	$data = [];

	$consultas =  query("select * from app_report_queries where id_template = " . quote($template_id));
	foreach ($consultas as $consulta) {
		$nombre = $consulta['nombre'];
		$sql = $consulta['query'];
		$sql = str_replace("{item}", quote($item), $sql);
		//trace($sql);

		if ($consulta['resultado'] == "unique") {
			$data[$nombre] = query1($sql);
		} else {
			$data[$nombre] = query($sql);
			//dump($data[$nombre]);
		}
	}

	$code = $template['template_code'];
	$engine = new TemplateEngine($template['template']);
	$content = $engine->render($data);


	//estilos básicos para tablas y ancho del informe. De momento solo formato vertical.
	$reportcontent = "
	<html>
		<head>
		<style>
			body {
				font-family: Arial, sans-serif;
				background-color: #fff;
				padding: 0;
			}
			td, th {
				border: none;	
				padding: 8px;
			}
			@media print {
				body {
					transform: scale(1) !important;
					zoom: 1 !important;
				}
				.new-page {
					page-break-before: always;
				}
				pagebreak {
					page-break-before: always;
				}
				* {
					-webkit-print-color-adjust: exact !important;
					print-color-adjust: exact !important;
				}
			}
		</style>
		". $code ."
		</head>
		<body>" . $content . "</body>
	</html>";



	$mpdf = new \Mpdf\Mpdf(['tempDir' => __DIR__ . '/tmp']);

	$mpdf->WriteHTML($reportcontent);
	$mpdf->curlAllowUnsafeSslRequests = true;
	$mpdf->setFooter('Página {PAGENO} de {nbpg}');
	$mpdf->Output($template['nombre'] . '.pdf', 'D');
} else {
	//echo $reportcontent;
	include('templates/report_viewer.php');
}
//include ('templates/main_tailwind.php');
