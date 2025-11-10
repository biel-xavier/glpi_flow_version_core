<?php

namespace Glpi\Flow;

use Toolbox;

class Validations {
    
    public function verify_length($valueExpected, $ValueInDB, $validator) {
        if(gettype($ValueInDB) == 'string') {
            switch ($validator) {
                case "MAJOR":
                    if(strlen($ValueInDB) > $valueExpected) return 'true';
                    return 'false';              
                case "MINOR":
                    if(strlen($ValueInDB) < $valueExpected) return 'true';
                    return 'false';
                case "EQUAL":
                    if(strlen($ValueInDB) == $valueExpected) return 'true';
                    return 'false';
            }
        } else {
            switch ($validator) {
                case "MAJOR":
                    if(count($ValueInDB) > $valueExpected) return 'true';
                    return 'false';              
                case "MINOR":
                    if(count($ValueInDB) < $valueExpected) return 'true';
                    return 'false';
                case "EQUAL":
                    if(count($ValueInDB) == $valueExpected) return 'true';
                    return 'false';
            }

        }
    }

    public function verify_value($valueExpected, $ValueInDB, $validator) {
        switch ($validator) {
            case "EQUAL":
                if($ValueInDB == $valueExpected) {
                    return 'true';
                } else {
                    return 'false';
                }
            case "DIFFERENT":
                if($ValueInDB != $valueExpected) {
                    return 'true';
                } else {
                    return 'false';
                }
            case "MAJOR":
                if($ValueInDB > $valueExpected) {
                    return 'true';
                } else {
                    return 'false';
                }
            case "MINOR":
                if($ValueInDB < $valueExpected) {
                    return 'true';
                } else {
                    return 'false';
                }
        }

    }

    public function getFieldValueInForm($data, $validation) {
        
        $fieldIndex = $validation['fieldIndex'];                
                
        $fieldInIndex = $validation['field'];

        if(empty($data[$fieldIndex][$fieldInIndex])) {
            return [];
        }

        return $data[$fieldIndex][$fieldInIndex];
    }
    
    public function getFieldValueInDB($ticketId, $validation) {

        $criteria = [
            'SELECT' => [$validation['field']],
            'FROM' => $validation['table'],
            'WHERE' => [
                $validation['fieldIndex'] => $ticketId   
            ]
        ];

        if(array_key_exists('othersWhereField', $validation)) {

            foreach($validation['othersWhereField'] as $otherWhereField) {
                
                $criteria['WHERE'][$otherWhereField['field']] =  $otherWhereField['value'];
            }
        }

        if(array_key_exists('orderBy', $validation)) {

            foreach($validation['orderBy'] as $orderBy) {
                $field = $orderBy['field'];
                $order = $orderBy['order'];

                $criteria['ORDERBY'][] = "$field $order";
            }
        }
        
        $value = $this->getFieldValueDBQuery($ticketId, $validation, $criteria);

        return $value;
    }

    private function getFieldValueDBQuery($ticketId, $validation, $criteria) {
        /** @var \DBmysql $DB */
        global $DB;

        $fieldValue = $DB->request($criteria);

        return iterator_to_array($fieldValue, false);
    }
}