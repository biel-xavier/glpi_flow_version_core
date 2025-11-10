<?php

namespace Glpi\flow;

use Glpi\Flow\Utils;

use Toolbox;
class Actions {
    
    public function transfer_to_user($data, $userId) {
        if(gettype($userId) == 'string' && $userId == 'REQUESTER') {
            unset($data['_actors']['assign']);
            $requesterId = $data['_actors']['requester'][0]['items_id'];
            
            $emailUser = $this->getEmailUserDBQuery($requesterId);

            $makeDataActorAssign = [
                'itemtype' => 'User',
                'items_id' => $requesterId,
                'use_notification' => (empty($emailUser)) ? 0 : 1,
                'alternative_email' => '',
                'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                
            ];
    
            $data['_actors']['assign'][0] = $makeDataActorAssign;
            return $data;


        } else if(gettype($userId) == 'array') {

            unset($data['_actors']['assign']);

            $indexArr = 0;

            $makeActors = [];
            foreach($userId as $id) {
                $emailUser = $this->getEmailUserDBQuery($id);

                $makeDataActorAssign = [
                    'itemtype' => 'User',
                    'items_id' => $id,
                    'use_notification' => (empty($emailUser)) ? 0 : 1,
                    'alternative_email' => '',
                    'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                    
                ];

                array_push($makeActors, $makeDataActorAssign);
                //$makeActors[$indexArr] = $makeDataActorAssign;
                $indexArr = $indexArr + 1;
            }

            Toolbox::logInFile('php-errors', print_r($makeActors, true));
            
            $data['_actors']['assign'] = $makeActors;

            Toolbox::logInFile('php-errors', print_r($data, true));
            return $data;
            
        } else {
            unset($data['_actors']['assign']);

            $emailUser = $this->getEmailUserDBQuery($userId);
    
            $makeDataActorAssign = [
                'itemtype' => 'User',
                'items_id' => $userId,
                'use_notification' => (empty($emailUser)) ? 0 : 1,
                'alternative_email' => '',
                'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                
            ];
    
            $data['_actors']['assign'][0] = $makeDataActorAssign;
            return $data;
        }
      
    }

    public function insert_observer($data, $userId) {
        if(gettype($userId) == 'string' && $userId == 'REQUESTER') {
            unset($data['_actors']['observer']);
            $requesterId = $data['_actors']['observer'][0]['items_id'];
            
            $emailUser = $this->getEmailUserDBQuery($requesterId);

            $makeDataActorAssign = [
                'itemtype' => 'User',
                'items_id' => $requesterId,
                'use_notification' => (empty($emailUser)) ? 0 : 1,
                'alternative_email' => '',
                'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                
            ];
    
            $data['_actors']['observer'][0] = $makeDataActorAssign;
            return $data;


        } else {
            unset($data['_actors']['observer']);

            $emailUser = $this->getEmailUserDBQuery($userId);
    
            $makeDataActorAssign = [
                'itemtype' => 'User',
                'items_id' => $userId,
                'use_notification' => (empty($emailUser)) ? 0 : 1,
                'alternative_email' => '',
                'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                
            ];
    
            $data['_actors']['observer'][0] = $makeDataActorAssign;
            return $data;
        }
      
    }

    public function insert_more_observers($data, $userId) {
        unset($data['_actors']['observer']);

        $indexArr = 0;

        $makeActors = [];
        foreach($userId as $id) {
            $emailUser = $this->getEmailUserDBQuery($id);

            $makeDataActorAssign = [
                'itemtype' => 'User',
                'items_id' => $id,
                'use_notification' => (empty($emailUser)) ? 0 : 1,
                'alternative_email' => '',
                'default_email' => (empty($emailUser)) ? '' : $emailUser[0]['email']
                
            ];

            array_push($makeActors, $makeDataActorAssign);
            //$makeActors[$indexArr] = $makeDataActorAssign;
            $indexArr = $indexArr + 1;
        }
        
        $data['_actors']['observer'] = $makeActors;


        return $data;      
    }

    private function getEmailUserDBQuery($id) {
        /** @var \DBmysql $DB */
        global $DB;

        $criteria = [
            'SELECT' => ['glpi_useremails.email'],
            'FROM' => 'glpi_useremails',
            'WHERE' => [
                'users_id' => $id,
                'is_default' => 1
            ]
        ];

        $requestFlow = $DB->request($criteria);

        return iterator_to_array($requestFlow);
    }
    
    public function transfer_to_group($data, $groupId) {
        unset($data['_actors']['assign']);

        $makeDataGroupAssign = [
            'itemtype' => 'Group',
            'items_id' => $groupId,
            'use_notification' => 0,
            'alternative_email' => '',
            'default_email' => ''
            
        ];

        $data['_actors']['assign'][0] = $makeDataGroupAssign;
        return $data;
    }
    
    public function insert_sla_tto($data, $slaId) {
        $data['slas_id_tto'] = $slaId;

        return $data;
    }

    public function insert_task_template($data, $task_templateid) {
        $template = $this->getTemplateTaskDBQuery($task_templateid);

        Toolbox::logInFile('php-errors', print_r($template, true));
        $this-> insertTaskDBQuery($data['id'], $template[0]);

        return $data;
    }

    private function getTemplateTaskDBQuery($task_templateid) {
         /** @var \DBmysql $DB */
         global $DB;

        $criteria = [
            'SELECT' => [
                'id as id',
                'content as content',
                'taskcategories_id as taskcategories_id',
                'is_private as is_private',
                'users_id_tech as users_id_tech',
                'groups_id_tech as groups_id_tech'
            ],
            'FROM' => 'glpi_tasktemplates',
            'WHERE' => ['id' => $task_templateid]
        ];

        $template = $DB->request($criteria);

        return iterator_to_array($template, false);


    }

    private function insertTaskDBQuery($ticketId, $template) {
        /** @var \DBmysql $DB */
        global $DB;
        $tableName = 'glpi_tickettasks';
        
        $params = [
            "$tableName.uuid" => $this->generateUuidV4(), 
            "$tableName.tickets_id" => $ticketId, 
            "$tableName.taskcategories_id" => $template['taskcategories_id'], 
            "$tableName.users_id_editor" => 0, 
            "$tableName.users_id" => 2, 
            "$tableName.is_private" => $template['is_private'], 
            "$tableName.state" => 0, 
            "$tableName.content" => $template['content'], 
            "$tableName.actiontime" => 0,  
            "$tableName.users_id_tech" => $template['users_id_tech'], 
            "$tableName.groups_id_tech" => $template['groups_id_tech'], 
            "$tableName.tasktemplates_id" => $template['id'], 
            "$tableName.timeline_position" => 1, 
            "$tableName.date" => $_SESSION['glpi_currenttime'], 
            "$tableName.date_mod" => $_SESSION['glpi_currenttime'], 
            "$tableName.date_creation" => $_SESSION['glpi_currenttime']
        ];
        $data = $DB->insert($tableName, $params);
    }

    public function request_approval_to_user($data, $userId) {
        $entityForTicket = $this->requestEntityTicketDBQuery($data['id']);

        $this->insertApprovalToUserDBQuery($data, $userId, $entityForTicket[0]['entity']);

        return $data;
    }

    public function verify_user_and_insert_approval_to_user($data, $objectUsers) {
        $utils = new Utils();

        $userApproveSelected = $this->getFieldValueInDB($data['id'], $objectUsers);

        $dataComparation = $utils->findInArrayValueExpected($objectUsers['data_comparative'], 'value_database', $userApproveSelected[0][$objectUsers['field']]);

        $this->request_approval_to_user($data, $dataComparation[0]['value_insert']);

        $dataAltered = $this->transfer_to_user($data, $dataComparation[0]['value_insert']);
        $dataAltered = $this->insert_observer($dataAltered, $dataComparation[0]['value_insert']);

        return $dataAltered;
    }

    public function verify_user_and_transfer($data, $objectUsers) {
        $utils = new Utils();

        $userSelected = $this->getFieldValueInDB($data['id'], $objectUsers);

        $dataComparation = $utils->findInArrayValueExpected($objectUsers['data_comparative'], 'value_database', $userSelected[0][$objectUsers['field']]);


        $dataAltered = $this->transfer_to_user($data, $dataComparation[0]['value_insert']);

        return $dataAltered;
    }

    private function insertApprovalToUserDBQuery($data, $userId, $entityId) {
        /** @var \DBmysql $DB */
        global $DB;
        $tableName = 'glpi_ticketvalidations';

        $params = [
            "$tableName.entities_id" => $entityId,
            "$tableName.users_id" => 2, 
            "$tableName.tickets_id" => $data['id'], 
            "$tableName.users_id_validate" => $userId, 
            "$tableName.itemtype_target" => 'User', 
            "$tableName.items_id_target" => 2, 
            "$tableName.comment_submission" => "        ", 
            "$tableName.status" => 2, 
            "$tableName.submission_date" => $_SESSION['glpi_currenttime']
        ];

        $DB->insert($tableName, $params);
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

    private function generateUuidV4() {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),       // 8 caracteres
            mt_rand(0, 0xffff),                          // 4 caracteres
            mt_rand(0, 0x0fff) | 0x4000,                 // 4 caracteres (versão 4)
            mt_rand(0, 0x3fff) | 0x8000,                 // 4 caracteres (bits reservados)
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff) // 12 caracteres
        );
    }
    
    public function insert_tag($data, $tagId) {
        unset($data['_plugin_tag_tag_values']);
        $data['_plugin_tag_tag_values'][] = $tagId;
        return $data;
    }

    public function insert_status($data, $statusId) {
        $data['status'] = $statusId;
        return $data;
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