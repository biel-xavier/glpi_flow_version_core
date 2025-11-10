<?php

namespace Glpi\Flow;

use Glpi\Flow\Actions;
use Glpi\Flow\Validations;
use Glpi\Flow\Utils;
use Toolbox;

class Steps {
    
    const TABLE = 'glpi_plugin_flow_steps';

    public function getSteps($ticketId) {
        $consultStepsForTicketId = $this->getStepsDBQuery($ticketId);

        return $consultStepsForTicketId;
    }


    private function getStepsDBQuery($ticketId, $stepName = '') {
        /** @var \DBmysql $DB */
        global $DB;

        $criteria = [
            'FROM' => self::TABLE,
            'WHERE' => [self::TABLE . '.tickets_id' => $ticketId]
        ];
        if(!empty($stepName)) {
            $criteria['WHERE'][self::TABLE . '.flow_step'] = $stepName;
        }

        $steps = $DB->request($criteria);

        return iterator_to_array($steps, false);
    }

    public function registerStep($ticketId, $flowId, $step) {
        Toolbox::logInFile('php-errors', print_r($step, true));
        switch ($step['stepType']) {
            case "initial":
                $this->registerStepDBQuery($ticketId, $flowId, $step['stepName'], $step['stepType'], 1);
                break;
            case 'condition':
                $this->registerStepDBQuery($ticketId, $flowId, $step['stepName'], $step['stepType'], 1, 1);
                break;
            case 'end':
                $this->registerStepDBQuery($ticketId, $flowId, $step['stepName'], $step['stepType'], 0, 1);
                break;
            default:
                $this->registerStepDBQuery($ticketId, $flowId, $step['stepName'], $step['stepType']);
                break;

        }
    }

    public function registerStepDBQuery($ticketId, $flowId, $stepName, $stepType, $actionsApply = 0, $validSteps = 0) {
        /** @var \DBmysql $DB */
        global $DB;

        $table = 'glpi_plugin_flow_steps';
        $actualTime = $_SESSION['glpi_currenttime'];
        
        $DB->insert(
            self::TABLE,
            [
                'flows_id' => $flowId,
                'tickets_id' => $ticketId,
                'flow_step' => $stepName,
                'step_type' => $stepType,
                'actions_apply' => $actionsApply,
                'valid_steps' => $validSteps,
                'created_at' => $actualTime
            ]
        );
        // $query = "INSERT INTO " . self::TABLE . " (flows_id, tickets_id, flow_step, step_type, actions_apply, valid_steps, created_at) 
        // VALUES($flowId,$ticketId, '$stepName', '$stepType', $actionsApply, $validSteps, '$actualTime')";
        
        // $DB->query($query);
    }


    public function runActionsStep($step, $dataTicket) {
        $data = $dataTicket;
        
        $actions = new Actions();
        
        if($step['stepType'] == 'initial') {
            $this->applyActionsDBQuery($dataTicket['id']);

            return $data;
        }

        foreach(array_keys($step['actions']) as $action) {
            $alteredPost = $actions->$action($data, $step['actions'][$action]);
            unset($data);
            $data = $alteredPost;
        }

        $this->applyActionsDBQuery($dataTicket['id']);

        return $data;

    }

    private function applyActionsDBQuery($ticketId) {
        /** @var \DBmysql $DB */
        global $DB;

        $params = [
            self::TABLE . ".actions_apply" => 1
        ];

        $where = [
            self::TABLE . ".tickets_id" => $ticketId
        ];

        $DB->update(self::TABLE, $params, $where);
    }

    public function runValidationsSteps($step, $data) {
        $validationClass = new Validations();
        $utils = new Utils();
        $resultValidations = [];
        

        foreach($step['validations'] as $currentValidation) {
            if($currentValidation['base_for_consultation'] == 'form') {
                $function = $currentValidation['function'];
            
                $valueExpected = $currentValidation['value'];
    
                $validator = $currentValidation['validator'];

                $valueInForm =  $validationClass->getFieldValueInForm($data, $currentValidation);
                
                if(empty($valueInForm)) {
                    $resultValidations[] = ['validation' => $currentValidation['name'], 'status' => 'false'];  
                } else {
                    $statusValidation = $validationClass->$function($valueExpected, $valueInForm, $validator);
                    $resultValidations[] = ['validation' => $currentValidation['name'], 'status' => $statusValidation]; 
                }
                
            } else {
                $function = $currentValidation['function'];
            
                $valueExpected = $currentValidation['value'];
    
                $validator = $currentValidation['validator'];

                $field = $currentValidation['field'];

                $valueInDB = $validationClass->getFieldValueInDB($data['id'], $currentValidation);                
                
                if(empty($valueInDB)) {
                    $resultValidations[] = ['validation' => $currentValidation['name'], 'status' => 'false'];  
                } else {
                    $statusValidation = $validationClass->$function($valueExpected, $valueInDB[0][$field], $validator);
    
                    $resultValidations[] = ['validation' => $currentValidation['name'], 'status' => $statusValidation]; 
                }
            }
        }

        $validationsFalse = $utils->findInArrayValueExpected($resultValidations, 'status', 'false');

        if(!empty($validationsFalse)) {
            return ['failedValidations' => 'true',  'validations' => $validationsFalse];
        } else {
            $this->applyValidationsDBQuery($data['id']);

            return ['failedValidations' => 'false',  'validations' => $validationsFalse];
        } 
    }

    public function applyValidationsDBQuery($ticketId) {
        /** @var \DBmysql $DB */
        global $DB;

        $params = [
            self::TABLE . ".valid_steps" => 1
        ];

        $where = [
            self::TABLE . ".tickets_id" => $ticketId
        ];

        $DB->update(self::TABLE, $params, $where);
    }
}