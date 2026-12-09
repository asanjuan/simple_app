<?php

require_once 'lib/mpdf/vendor/autoload.php';

class TemplateEngine {
    protected $template;
    protected $data;

    public function __construct($template) {
        $this->template = $template;
    }

    public function render($data) {
        $this->data = $data;
        $output = $this->template;
        
        // Procesar estructuras
        //while (strpos($output, 'repeat=') !== false) {
            $output = $this->processRepeat($output);
        //}
        
        $output = $this->processIf($output);
        $output = $this->processVariables($output);

        return $output;
        
    }

    protected function processVariables($template) {
        return preg_replace_callback('/{(?:(\w+)\|)?(\w+(\.\w+)?)}/', function ($matches) {
            $keys = explode('.', $matches[2]);
            $value = $this->data[$keys[0]] ?? '';
            
            if (isset($keys[1]) && is_array($value)) {
                $value = $value[$keys[1]] ?? '';
            }

            if (!empty($matches[1])) {
                switch( strtolower($matches[1])){
                    case "num": $value = format_value($value); break;
                    case "r2": $value = round($value,2); break;
                    case "date":
                        $date = new DateTime($value);
                        $value = $date->format("d/m/Y");
                        break;
                    case "dt2":
                        $date = new DateTime($value);
                        $value = $date->format("d-m-Y");
                        break;
                }
                
            }
            
            return $value;
        }, $template);
    }

    protected function processRepeat($template) {
        return preg_replace_callback('/<([a-zA-Z0-9]+) data-repeat="(\w+) as (\w+)"(.*?)>(.*?)<\/\1>/s', function ($matches) {
            $tag = $matches[1];
            $list = $this->data[$matches[2]] ?? [];
            $itemVar = $matches[3];
            $attributes = $matches[4];
            $block = $matches[5];
            $result = '';
            
			foreach ($list as $item) {
                $tempEngine = new self($block);
                $renderedBlock = $tempEngine->render(array_merge($this->data, [$itemVar => $item]));
                $result .= "<$tag$attributes>$renderedBlock</$tag>";
            }
            
            return $result;
        }, $template);
    }

    protected function processIf($template) {
        return preg_replace_callback('/<([a-zA-Z0-9]+) if="(\w+(\.\w+)?)"(.*?)>(.*?)<\/\1>/s', function ($matches) {
            $tag = $matches[1];
            $keys = explode('.', $matches[2]);
            $value = $this->data[$keys[0]] ?? null;
            
            if (isset($keys[1]) && is_array($value)) {
                $value = $value[$keys[1]] ?? false;
            }
            
            return $value ? "<$tag{$matches[4]}>{$matches[5]}</$tag>" : '';
        }, $template);
    }

    
}



