<?php

namespace Glpi\Flow;

use Html;
use Session;
use Ticket;

class Utils {
    public function findInArrayValueExpected($dataArray, $keyName, $valueExpected) {
        $result = [];
        foreach ($dataArray as $array) {
            if (isset($array[$keyName]) && $array[$keyName] === $valueExpected) {
                $result[] = $array; // Adiciona o array ao resultado
            }
        }
        return $result;  
    }

    public function filterArray($array, $keyName, $value) {

        return array_filter($array, fn($item) => !isset($item[$keyName]) || stripos($item[$keyName], $value) === false);;
    }

    public function alertValidationsRecused($validationsFalse, $data) {
        $messageAlert = "[Alerta Fluxo SI]⚠️</br>Não foi possível seguir para a próxima etapa.</br>As validações abaixo identificaram que os campos necessários estão vazios:</br>";
        foreach($validationsFalse as $validation) {
            $validationName = $validation['validation'];
            $messageAlert .= "$validationName</br>";
        }
        Session::addMessageAfterRedirect(
            __($messageAlert),
            true,
            INFO,
            true
        );
        
        Html::redirect(Ticket::getFormURLWithID($data["id"]));
            
    }

    public function treatFlowData($flow) {
        $flowData = $flow;

        $jsonToArray = json_decode($flowData[0]['json_data'], true);

        $flowData[0]['json_data'] = $this->objectToArray($jsonToArray);

        return $flowData[0];
    }

    public function objectToArray($data) {
        if (is_object($data)) {
            $data = (array) $data;
        }
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->objectToArray($value);
            }
        }
        return $data;
    }

}