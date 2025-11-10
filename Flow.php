<?php

namespace Glpi\Flow;

use Glpi\Flow\Steps;
use Glpi\Flow\Utils;
use Toolbox;

class Flow {
    
    public function verifyIfExistFlowForTicket($ticketId, $categorie) {

        $entity = $this->requestEntityTicketDBQuery($ticketId);

        $flowReturned = $this->getFlowDBQuery($entity[0]['entity'], $categorie);

        return $flowReturned;
    }

    private function getFlowDBQuery ($entity, $categorie) {
        /** @var \DBmysql $DB */
        global $DB;

        $criteria = [
            'FROM' => 'glpi_plugin_flow_flows',
            'WHERE' => [
                'glpi_plugin_flow_flows.entities_id' => $entity,
                'glpi_plugin_flow_flows.itilcategories_id' => $categorie
            ]
        ];

        $requestFlow = $DB->request($criteria);

        return iterator_to_array($requestFlow, false);
    }



    private function requestEntityTicketDBQuery($ticketId) {
        /** @var \DBmysql $DB */
        global $DB;
        
        $criteria = [
            'SELECT' => ['entities_id as entity'],
            'FROM' => 'glpi_tickets',
            'WHERE' => ['id' => $ticketId]
        ];

        $entity = $DB->request($criteria);

        return iterator_to_array($entity, false);
    }

    public function processFlow($data) {
        $steps = new Steps();
        $utils = new Utils();

        //Verifica se para o ticket, tem fluxo a ser seguido de acordo 
        $flowRequest = $this->verifyIfExistFlowForTicket($data['id'], $data['itilcategories_id']);
        
        if(empty($flowRequest)) {
            return $data;
        }

        $flowData = $utils->treatFlowData($flowRequest);

        $verifyStepsPerTicket = $steps->getSteps($data['id']);
        
        //Se não houver registro de etapa, registra a primeira etapa
        if(empty($verifyStepsPerTicket)) {

            $stepInitial = $utils->findInArrayValueExpected($flowData['json_data'], 'stepType', 'initial');
      
            $steps->registerStep($data['id'], $flowData['id'], $stepInitial[0]);
        }

        
        $verifyStepsPerTicket = $steps->getSteps($data['id']);

        //Se estiver no step End, não executa nenhuma ação e retorna o $_POST
        $stepEnd = $utils->findInArrayValueExpected($verifyStepsPerTicket, 'step_type', 'end');

        if(!empty($stepEnd)) {
            return $data;
        }


        //Se houver etapa pendente de validação, processa a mesma
        $stepPendingValidation = $utils->findInArrayValueExpected($verifyStepsPerTicket, 'valid_steps', 0);
        
        $nextStep = '';

        $stepCurrent = [];

        if(!empty($stepPendingValidation)) {

            $stepCurrent = $utils->findInArrayValueExpected($flowData['json_data'], 'stepName', $stepPendingValidation[0]['flow_step']);
            
            if($stepCurrent[0]['stepType'] != 'condition') {
                $validationsPassed[] = $steps->runValidationsSteps($stepCurrent[0], $data);
                // Se alguma validação falhar, irá retornar erro em tela e não irá prosseguir    
                
                if($validationsPassed[0]['failedValidations'] == 'true' && $stepCurrent[0]['stepType'] != 'condition') {
                    
                    $utils->alertValidationsRecused($validationsPassed[0]['validations'], $data);
                }

                $nextStep = $stepCurrent[0]['nextStep'];
            }
        }

        
        $stepCurrent = $utils->findInArrayValueExpected($flowData['json_data'], 'stepName', $nextStep);

        if($stepCurrent[0]['stepType'] == 'condition') {

            $steps->registerStep($data['id'], $flowData['id'], $stepCurrent[0]);
            $validationsProcesseds[] = $steps->runValidationsSteps($stepCurrent[0], $data);
            
            if($validationsProcesseds[0]['failedValidations'] == "false") {
                $nextStep = $stepCurrent[0]['nextStepCasePositive'];
            } else {
                $nextStep = $stepCurrent[0]['nextStepCaseNegative'];
            }   
        }
        
        // caso não houver pendente de validação, verifica se há etapas pendentes de serem processadas  
        
        $stepCurrent = $utils->findInArrayValueExpected($flowData['json_data'], 'stepName', $nextStep);

        $steps->registerStep($data['id'], $flowData['id'], $stepCurrent[0]);
    
        $dataAltered = $steps->runActionsStep($stepCurrent[0], $data);
    
        return $dataAltered;
    }
    
}