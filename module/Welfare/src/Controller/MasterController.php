<?php

namespace Welfare\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Laminas\Db\TableGateway\TableGateway;
use Welfare\Model As Welfare;

class MasterController extends AbstractActionController
{
	private $_container;
	protected $_table; 		// database table 
    protected $_user; 		// user detail
    protected $_login_id; 	// logined user id
    protected $_login_role; // logined user role
    protected $_author; 	// logined user id
    protected $_created; 	// current date to be used as created dated
    protected $_modified; 	// current date to be used as modified date
    protected $_config; 	// configuration details
    protected $_dir; 		// default file directory
    protected $_id; 		// route parameter id, usally used by crude
    protected $_auth; 		// checking authentication
    protected $_highest_role;// highest user role
    protected $_lowest_role;// loweset user role
	protected $_login_location_type; // login location type
	protected $_permission;// permission plugin
	protected $_password;// password plugin
	protected $_safedataObj; // safedata controller plugin
	protected $_connection; // database connection
	protected $_permissionObj; // permission plugin instance
	
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
   /**
	 * Laminas Default TableGateway
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefaultTable($table)
	{
		$this->_table = new TableGateway($table, $this->_container->get('Laminas\Db\Adapter\Adapter'));
		return $this->_table;
	}

    public function getDefinedTable($table)
    {
        $definedTable = $this->_container->get($table);
        return $definedTable;
    }
	/**
	* initial set up
	* general variables are defined here
	*/
	public function init()
	{
		$this->_auth = new AuthenticationService;
		if(!$this->_auth->hasIdentity()):
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
   	        $this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		if(!isset($this->_user)) {
		    $this->_user = $this->identity();
		}
		if(!isset($this->_login_id)){
			$this->_login_id = $this->_user->id; 
		}
		if(!isset($this->_login_role)){
			$this->_login_role = $this->_user->role; 
		}
		if(!isset($this->_highest_role)){
			$this->_highest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMax($column='id'); 	
		}
		if(!isset($this->_lowest_role)){
			$this->_lowest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMin($column='id'); 
		}
		if(!isset($this->_author)){
			$this->_author = $this->_user->id; 
		}
		if(!isset($this->_login_location_type)){
			$this->_login_location_type = $this->_user->location_type; 
		}
		
		$this->_id = $this->params()->fromRoute('id');
		
		$this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		$this->_safedataObj = $this->safedata();
		$this->_password = $this->password();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
		
		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
	}


    /**
     * Welfare Amount
     */
    public function welfareamountAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Welfare Scheme',
			'welfare' => $this->getDefinedTable(Welfare\WelfareAmountTable::class)->getAll(),
		));
		
	}    

    public function addwelfareamountAction()
{
    $this->init();
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost(); 
        $tmpid = 'W';
			$results = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->getLastCode($tmpid);
				//print_r($results);exit;
						if(empty($results)):
							$next_serial = "000001";
						else:
							$sheet_no_list = array();
							foreach($results as $result):
								array_push($sheet_no_list, substr($result['code'], -5));
							endforeach;
							//print_r(max($sheet_no_list));exit;
							$next_serial = max($sheet_no_list) + 1;
						endif;
						switch(strlen($next_serial)){
							case 1: $next_sl_serial = "00000".$next_serial; break;
							case 2: $next_sl_serial = "0000".$next_serial;  break;
							case 3: $next_sl_serial = "000".$next_serial;   break;
							case 4: $next_sl_serial = "00".$next_serial;   break;
                            case 5: $next_sl_serial = "0".$next_serial;   break;
							default: $next_sl_serial = $next_serial;      break;
						}            			
						$code = $tmpid.$next_sl_serial;
        $data = array(
           'code'   => $code,
           'amount' => $form['amount'],
           'no_year' => $form['years'],
           'description'         => $form['description'],
           'author'         =>$this->_author,
           'created'        =>$this->_created,
           'modified'       =>$this->_modified,
        );
        $data = $this->_safedataObj->rteSafe($data);
        $result = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->save($data);

        if($result > 0):
            $this->flashMessenger()->addMessage("success^ New Welfare Amount successfully added");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to add new  Welfare Amount ");
        endif;
        return $this->redirect()->toRoute('nomineemaster', array('action' => 'welfareamount'));
    }
    $ViewModel = new ViewModel([
       'title'              => 'Add Welfare Amount',
    ]);
    $ViewModel->setTerminal(True);
    return $ViewModel;
}
public function editwelfareamountAction()
{
    $this->init();
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost();
        $data = array(
            'id'=>$this->_id,
           'amount' => $form['amount'],
           'no_year' => $form['years'],
           'description'         => $form['description'],
           'modified'       =>$this->_modified,
        );
        $data = $this->_safedataObj->rteSafe($data);
        $result = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->save($data);

        if($result > 0):
            $this->flashMessenger()->addMessage("success^ Welfare Amount successfully Edited");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to edit  Welfare Amount ");
        endif;
        return $this->redirect()->toRoute('nomineemaster', array('action' => 'welfareamount'));
    }
    $ViewModel = new ViewModel([
       'title'              => 'Edit Welfare Amount',
       'amount' => $this->getDefinedTable(Welfare\WelfareAmountTable::class)->get($this->_id),

    ]);
    $ViewModel->setTerminal(True);
    return $ViewModel;
}
  
    /**
         * Add / Edit Nominee Master
         */
        public function semsoamountAction()
        {
            $this->init();		
            return new ViewModel(array(
                'title' => 'Semso Amount',
                'semso' => $this->getDefinedTable(Welfare\SemsoAmountTable::class)->getAll(),
            ));
            
        }    
        /**
         * Add Semso Amount
         */
        public function addsemsoamountAction()
        {
            $this->init();
            if($this->getRequest()->isPost()){
                $form = $this->getRequest()->getPost();
                $tmpid = 'S';
            $results = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->getLastCode($tmpid);
                    //print_r($results);exit;
            if(empty($results)):
                $next_serial = "000001";
            else:
                $sheet_no_list = array();
                foreach($results as $result):
                    array_push($sheet_no_list, substr($result['code'], -5));
                endforeach;
                //print_r(max($sheet_no_list));exit;
                $next_serial = max($sheet_no_list) + 1;
            endif;
            switch(strlen($next_serial)){
                case 1: $next_sl_serial = "00000".$next_serial; break;
                case 2: $next_sl_serial = "0000".$next_serial;  break;
                case 3: $next_sl_serial = "000".$next_serial;   break;
                case 4: $next_sl_serial = "00".$next_serial;   break;
                case 5: $next_sl_serial = "0".$next_serial;   break;
                default: $next_sl_serial = $next_serial;      break;
            }            			
            $code = $tmpid.$next_sl_serial;
            $data = array(
            'code'   => $code,
                    'amount' => $form['amount'],
                    'description'         => $form['description'],
                    'author'         =>$this->_author,
                    'created'        =>$this->_created,
                    'modified'       =>$this->_modified,
                    );
                    $data = $this->_safedataObj->rteSafe($data);
                    $result = $this->getDefinedTable(Welfare\SemsoAmountTable::class)->save($data);

                    if($result > 0):
                        $this->flashMessenger()->addMessage("success^ New Semso Amount successfully added");
                    else:
                        $this->flashMessenger()->addMessage("Failed^ Failed to add new  Semso Amount ");
                    endif;
                    return $this->redirect()->toRoute('nomineemaster', array('action' => 'semsoamount'));
                }
            $ViewModel = new ViewModel([
            'title'              => 'Add Semso Amount',
            ]);
            $ViewModel->setTerminal(True);
            return $ViewModel;
        }
        /**
         * Edit Semso Amount
         */
    public function editsemsoamountAction()
    {
        $this->init();
        if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
            $data = array(
                'id'=>$this->_id,
            'code'   => $form['code'],
            'amount' => $form['amount'],
            'description'         => $form['description'],
            'modified'       =>$this->_modified,
            );
            $data = $this->_safedataObj->rteSafe($data);
            $result = $this->getDefinedTable(Welfare\SemsoAmountTable::class)->save($data);

            if($result > 0):
                $this->flashMessenger()->addMessage("success^ Semso Amount successfully Edited");
            else:
                $this->flashMessenger()->addMessage("Failed^ Failed to edit  Semso Amount ");
            endif;
            return $this->redirect()->toRoute('nomineemaster', array('action' => 'Semsoamount'));
        }
        $ViewModel = new ViewModel([
        'title'              => 'Edit Semso Amount',
        'amount' => $this->getDefinedTable(Welfare\SemsoAmountTable::class)->get($this->_id),

        ]);
        $ViewModel->setTerminal(True);
        return $ViewModel;
    }
    /**
     * Relationship
     */
    public function relationshipAction()
    {
        $this->init();		
        return new ViewModel(array(
            'title' => 'Relationship',
            'relation' => $this->getDefinedTable(Welfare\RelationTable::class)->getAll(),
        ));
        
    }    

        public function addrelationshipAction()
        {
            $this->init();
            if($this->getRequest()->isPost()){
                $form = $this->getRequest()->getPost();
                $data = array(
                'relation'   => $form['relation'],
                'author'         =>$this->_author,
                'created'        =>$this->_created,
                'modified'       =>$this->_modified,
                );
                $data = $this->_safedataObj->rteSafe($data);
                $result = $this->getDefinedTable(Welfare\RelationTable::class)->save($data);

                if($result > 0):
                    $this->flashMessenger()->addMessage("success^ New Relationship successfully added");
                else:
                    $this->flashMessenger()->addMessage("Failed^ Failed to add new  relationship ");
                endif;
                return $this->redirect()->toRoute('nomineemaster', array('action' => 'relationship'));
            }
            $ViewModel = new ViewModel([
            'title'              => 'Add Relationship',
            ]);
            $ViewModel->setTerminal(True);
            return $ViewModel;
        }
    public function editrelationshipAction()
    {
        $this->init();
            if($this->getRequest()->isPost()){
                $form = $this->getRequest()->getPost();
                $data = array(
                    'id'=>$this->_id,
                'relation'   => $form['relation'],
                'modified'       =>$this->_modified,
                );
                $data = $this->_safedataObj->rteSafe($data);
                $result = $this->getDefinedTable(Welfare\RelationTable::class)->save($data);

                if($result > 0):
                    $this->flashMessenger()->addMessage("success^  Relationship successfully Edited");
                else:
                    $this->flashMessenger()->addMessage("Failed^ Failed to edit Relationship ");
                endif;
                return $this->redirect()->toRoute('nomineemaster', array('action' => 'relationship'));
        }
        $ViewModel = new ViewModel([
        'title'              => 'Edit Semso Amount',
        'relation' => $this->getDefinedTable(Welfare\RelationTable::class)->get($this->_id),

        ]);
        $ViewModel->setTerminal(True);
        return $ViewModel;
    }
    /**
     * Relationship
     */
    public function nomineecountAction()
    {
        $this->init();		
        return new ViewModel(array(
            'title' => 'Nominee Count',
            'count' => $this->getDefinedTable(Welfare\NomineeCountTable::class)->getAll(),
        ));
        
    }    

        public function editcountAction()
        {
            $this->init();
            if($this->getRequest()->isPost()){
                $form = $this->getRequest()->getPost();
                $data = array(
                'id'   => $this->_id,
                'count'         =>$form['count'],
                'modified'       =>$this->_modified,
                );
                $data = $this->_safedataObj->rteSafe($data);
                $result = $this->getDefinedTable(Welfare\NomineeCountTable::class)->save($data);

                if($result > 0):
                    $this->flashMessenger()->addMessage("success^ Nominee Count successfully edited");
                else:
                    $this->flashMessenger()->addMessage("Failed^ Failed to edit Nominee Count  ");
                endif;
                return $this->redirect()->toRoute('nomineemaster', array('action' => 'nomineecount'));
            }
            $ViewModel = new ViewModel([
            'title'              => 'Edit Nominee Count',
            'count'             => $this->getDefinedTable(Welfare\NomineeCountTable::class)->get(1),
            ]);
            $ViewModel->setTerminal(True);
            return $ViewModel;
        }
    /**
	 * checkavailability Action
	**/
	public function getcheckavailabilityAction()
	{
		$form = $this->getRequest()->getPost();
		
		switch ($form['type']) {
			case 'code':
				$code =$form['code'];
				// Check the item code existence ...
				$result = $this->getDefinedTable(Welfare\SemsoAmountTable::class)->isPresent('code', $code);
				break;

			case 'amount':
			//default:
				$item_name = $form['item_name'];
				// Check the item name existence ...
				$result = $this->getDefinedTable(Stock\ItemTable::class)->isPresent('name', $item_name);
				break;
		}
		
		echo json_encode(array(
					'valid' => $result,
		));
		exit;
	}
   /* checkavailability Action
	**/
	public function getcheckavailability1Action()
	{
		$form = $this->getRequest()->getPost();
		
		switch ($form['type']) {
			case 'code':
				$code =$form['code'];
				// Check the item code existence ...
				$result = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->isPresent('code', $code);
				break;

			case 'amount':
			//default:
				$amount = $form['amount'];
				// Check the item name existence ...
				$result = $this->getDefinedTable(Welfare\WelfareAmountTable::class)->isPresent('amount', $amount);
				break;
		}
		
		echo json_encode(array(
					'valid' => $result,
		));
		exit;
	}
}
