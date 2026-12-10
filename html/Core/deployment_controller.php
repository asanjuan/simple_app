<?php


// interfaz para aplicar el despliegue de un 
interface IDeploymentProvider
{
    public function init($entityname, $priority);

    public function export($id);

    public function apply($json);

    public function validate($json);

    public function priority();
}


class DeploymentRegistry
{
    private static array $adapters = [
        'app_modules'   =>  ['class' => generic_deployment::class, 'priority' => 0 ],
        'app_entities'  =>  ['class' => EntityDeployment::class, 'priority' => 1 ],
        'app_dominios'  =>  ['class' => DomainDeployment::class, 'priority' => 3 ],
        'app_report_templates'  =>  ['class' => ReportDeployment::class, 'priority' => 4 ],
        'app_proceso_entidad'  =>  ['class' => ProcessDeployment::class, 'priority' => 5 ],
        'app_plugins'   =>  ['class' => PluginDeployment::class, 'priority' => 6 ],
    ];

    public static function get(string $type): IDeploymentProvider
    {
        $class = generic_deployment::class;
        $priority = 999999;
        if (key_exists($type, self::$adapters)){
            $class = self::$adapters[$type]['class'];
            $priority = self::$adapters[$type]['priority'];
        }
        $obj = new $class();
        $obj->init($type,$priority);

        return $obj;
    }
    public static function getPriority(string $type)
    {
        $priority = 999999;
        if (key_exists($type, self::$adapters)){
            $priority = self::$adapters[$type]['priority'];
        }
        return $priority;
    }
}

class generic_deployment implements IDeploymentProvider
{
    public $entityname = "";
    public $priority = 1000000;

    public function init($entityname , $priority){
        $this->entityName = $entityname;
        $this->priority = $priority;
    }

    public function export($id){
        return json_encode( dbgetbyid( $this->entityName, $id ) );
    }

    public function apply($json){
        $record = json_decode($json, true);
        dbupsert($this->entityName, $record);
    }

    public function validate($json){
        return ($json != "");
    }

    public function priority(){
        return $this->priority;
    }
}

class EntityDeployment extends generic_deployment
{

    public function export($id){

        $entity_obj = [];
        $entity_obj["entity"] = dbgetbyid( $this->entityName, $id ) ;
        $entity_obj["columns"] = query("select * from app_entity_columns where id_entity = " . quote($id ));
        $entity_obj["views"] = query("select * from app_views where id_entity = " . quote($id ));
        $entity_obj["forms"] = query("select * from app_forms where id_entity = " . quote($id ));
        $entity_obj["form_tabs"] = $this->get_form_tabs( $id );
        $entity_obj["form_areas"] = $this->get_form_areas( $id );
        $entity_obj["form_sections"] = $this->get_form_sections( $id );
        $entity_obj["form_controls"] = $this->get_user_controls( $id );

        return json_encode($entity_obj);
    }

    function get_user_controls($id){

        return query("select us.* 
                from 
                app_entities e 
                inner join app_forms s on s.id_entity = e.id
                inner join app_form_areas a on a.id_form = s.id
                inner join app_form_sections sec on sec.id_area = a.id
                inner join app_user_controls us on us.id_seccion = sec.id
                where e.id=". quote($id ));
    }

    function get_form_sections($id){

        return query("select sec.* 
                from 
                app_entities e 
                inner join app_forms s on s.id_entity = e.id
                inner join app_form_areas a on a.id_form = s.id
                inner join app_form_sections sec on sec.id_area = a.id
                where e.id=". quote($id ));
    }

    function get_form_areas($id){

        return query("select a.* 
                from 
                app_entities e 
                inner join app_forms s on s.id_entity = e.id
                inner join app_form_areas a on a.id_form = s.id
                where e.id=". quote($id ));
    }

    function get_form_tabs($id){

        return query("select t.* 
                from 
                app_entities e 
                inner join app_forms s on s.id_entity = e.id
                inner join app_form_tabs t on t.id_form = s.id
                where e.id=". quote($id ));
    }

    public function apply($json){

        $record = json_decode($json, true);
        dbupsert($this->entityName, $record["entity"]);

        foreach($record["columns"] as $colunm){
            dbupsert("app_entity_columns", $colunm);
        }

        self::deployEntity($record);
        
        foreach($record["views"] as $element){
            dbupsert("app_views", $element);
        }
        foreach($record["forms"] as $element){
            dbupsert("app_forms", $element);
        }
        foreach($record["form_tabs"] as $element){
            dbupsert("app_form_tabs", $element);
        }
        foreach($record["form_areas"] as $element){
            dbupsert("app_form_areas", $element);
        }
        foreach($record["form_sections"] as $element){
            dbupsert("app_form_sections", $element);
        }
        foreach($record["form_controls"] as $element){
            dbupsert("app_user_controls", $element);
        }

    }
    
    /*
	FUNCIONES AUXILIARES
	*/

	public static function deployEntity(array $definition)
	{
		$pdo = get_DB();
		
		$table = $definition["entity"]["entity"];

		if (!self::tableExists($pdo, $table))
		{
			//crea la tabla con la estructura básica: id, campo principal y fechas de auditoría
            self::createTable($definition["entity"]);
		}

        //ahora hay que replicar las columnas que faltam. 
        
		$dbColumns = self::getTableColumns($table);
        $ignore_columns = ['id', 'fecha_creacion', 'fecha_modificacion'];
        $ignore_types = ['calc'];

		foreach ($definition["columns"] as $column)
		{
			$name = $column["dbcolumn"];

            if (in_array($name, $ignore_columns, true) || in_array($column['type'], $ignore_types, true)){
                continue;
            }

			if (!isset($dbColumns[$name]))
			{
				//trace("creando ".$column["dbcolumn"]);
                self::addColumn($pdo, $table, $column);
				continue;
			}

			$newType = EntityManager::getDBtype($column['type'],$column['max']);

			if (strtoupper($dbColumns[$name]["Type"]) != strtoupper($newType))
			{
				//trace("modificando ".$column["dbcolumn"]);
                self::modifyColumn($pdo, $table, $column);
			}
		}

        

	}



    public static function getTableColumns($table)
    {
        $stmt=query("SHOW COLUMNS FROM `$table`");

        $cols=[];

        foreach($stmt as $row)
        {
            if ( $row["Type"] == "int(11)" ) $row["Type"] = "int";
            $cols[$row["Field"]]=$row;
        }

        return $cols;
    }
    public static function tableExists(PDO $pdo,$table)
	{
		$stmt=$pdo->prepare("
			SELECT COUNT(*)
			FROM information_schema.tables
			WHERE table_schema=DATABASE()
			AND table_name=?
		");

		$stmt->execute([$table]);

		return $stmt->fetchColumn()>0;
	}

    public static function createTable($datos){
        $tabla = $datos['entity'];
        $campo_principal = $datos['campo_principal'];
        
        $sql = "create table $tabla ( 
                id char(32) not null primary KEY,";
        if ($campo_principal != ""){
            $sql .= " $campo_principal varchar(100) null,";
        } 

        $sql .= " fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP  )";
        query($sql);
    }

    public static function addColumn(PDO $pdo,$table,$column)
	{
		$sql="ALTER TABLE `$table`
			ADD ". self::columnSql($column);

		$pdo->exec($sql);
	}
    public static function modifyColumn(PDO $pdo,$table,$column)
	{
		$sql="ALTER TABLE `$table`
			MODIFY ".self::columnSql($column);

		$pdo->exec($sql);
	}
    public static function columnSql(array $c)
	{
		$name=$c["dbcolumn"];

		$sql="`$name` ".EntityManager::getDBtype($c['type'],$c['max']);
		/*
		if($c["required"])
			$sql.=" NOT NULL";
		else
			$sql.=" NULL";

		if($c["value"]!==null)
		{
			$sql.=" DEFAULT ".defaultValue($c);
		}
		*/
		return $sql;
	}
}

class DomainDeployment  extends generic_deployment
{
    public function export($id){

        $entity_obj = [];
        $entity_obj["domain"] = dbgetbyid( $this->entityName, $id ) ;
        $entity_obj["options"] = query("select * from app_optionsets where id_dominio = " . quote($id ));

        return json_encode($entity_obj);

    }

    public function apply($json){
        $record = json_decode($json, true);
        dbupsert($this->entityName, $record["domain"]);

        foreach($record["options"] as $option){
            dbupsert("app_optionsets", $option);
        }

    }
}


class ReportDeployment  extends generic_deployment
{
    public function export($id){

        $entity_obj = [];
        $entity_obj["template"] = dbgetbyid( $this->entityName, $id ) ;
        $entity_obj["queries"] = query("select * from app_report_queries where id_template = " . quote($id ));

        return json_encode($entity_obj);

    }

    public function apply($json){
        $record = json_decode($json, true);
        dbupsert($this->entityName, $record["template"]);

        foreach($record["queries"] as $option){
            dbupsert("app_report_queries", $option);
        }

    }
}


class ProcessDeployment  extends generic_deployment
{
    public function export($id){

        $entity_obj = [];
        $entity_obj["process"] = dbgetbyid( $this->entityName, $id ) ;
        $entity_obj["phases"] = query("select * from app_fases_proceso where id_proceso = " . quote($id ));
        $entity_obj["transitions"] = query("select * from app_transiciones_proceso where id_proceso = " . quote($id ));
        return json_encode($entity_obj);

    }

    public function apply($json){
        $record = json_decode($json, true);
        dbupsert($this->entityName, $record["process"]);
        $id = $record["process"]['id'];
        
        dbdelete("app_transiciones_proceso", ['id_proceso'=> $id]);
        dbdelete("app_fases_proceso", ['id_proceso'=> $id]);

        foreach($record["phases"] as $option){
            dbupsert("app_fases_proceso", $option);
        }
        foreach($record["transitions"] as $option){
            dbupsert("app_transiciones_proceso", $option);
        }

    }
}


class PluginDeployment  extends generic_deployment
{

    public function apply($json){
        $datos = json_decode($json, true);
        dbupsert($this->entityName, $datos);
        

        //obtenemos el modulo
        $fichero = $datos['filename'];
        $id_entity = $datos['id_entity'];
        $metadata = EntityManager::GetEntityById($id_entity);
        $module = EntityManager::GetModuleById($metadata['id_module']);
        $filename = "modules/".$module['folder']."/plugins/".$fichero;
        $directorio = "modules/".$module['folder']."/plugins/";
    
        if (!file_exists($directorio)){
            mkdir($directorio, 0777, true);
        }
               
        //publicamos el fichero
        $f = file_put_contents($filename, $datos['code']);

    }
}
