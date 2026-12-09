
<div class="flex-columns">
	
	<div>
	<h1>
		<i class="fas <?php if ($metadata['icon']!="") echo $metadata['icon']; else echo "fa-table-cells-large"; ?>"></i>
		<?= $metadata["plural_name"] ?></h1>
	</div>
	
		<?php 
		
		//ahora los informes 
		if (count($reports)>0){
			$html = '<div class="toolbar">';

			$html .= '<div class="rpt-dropdown boton-enlace "> <span >Seleccionar Informe ▼</span> <div class="rpt-dropdown-content">';
			foreach ($reports as $rpt){
				$html .= '<a href="#" onclick="abrirModal(\'reportviewer.php?template_id='.$rpt['id'].'&item='.$item.'\',\'Report viewer\')" >'.$rpt['nombre'].'</a>';
			}
			$html .= '</div></div>';
			$html .= '</div>';
			echo $html;
		}

		?>
			
		

	<div class="flex-expand scrollable">
		<div class="flex-columns">
			<div class="flex-expand" style="width: 100%">
				<div id="maingrid" class="datagrid flex-columns"  
				data-gridurl="forms/subgrid.php<?php echo ( get_Focus_mode() ? "?focusmode=true" : "") ?>"
				data-view-id="<?=$primera_vista?>"
				data-field="" data-value="" 
				data-enabled="<?=$grid_enabled?>"
				data-page-size="<?php echo get_config("VIEW_PAGE_SIZE") ; ?>">
					Loading...
				</div>
				</div>
			</div>
			
		</div>
	</div>

	<?php
	if (DebugLog::count() >0 ){
	?>
	<div class="form" id="custom"> 
		<h3>Debug</h3>
	<?php
		
		echo array2html( DebugLog::get() ,"debug");

	?>  
	</div>
	<?php	
	} // fin debug html
  ?>

</div>	

