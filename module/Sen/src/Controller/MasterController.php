<?php
namespace Sen\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Sen\Model As Sen;

class MasterController extends AbstractActionController
{ private $_container;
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
	 *  Question
	 */
	public function questionAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Question',
			'question' => $this->getDefinedTable(Sen\QuestionTable::class)->getAll(),
		));
		
	} 

	public function addquestionAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'question' => $form['question'],
					'author' => $this->_author,
					'created' => $this->_created,
                    'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Sen\QuestionTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Question successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Question");
			endif;
			return $this->redirect()->toRoute('senmaster',array('action' => 'question'));			 
		}
		$ViewModel = new ViewModel(['title' => 'Add Question',]);		 
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}

	public function editquestionAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form=$this->getRequest()->getPost();
			$data=array(
					'id' => $this->_id,
					'question' => $form['question'],
					
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Sen\QuestionTable::class)->save($data);
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ Employee Category successfully updated");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to update Employee Category");
			endif;
			return $this->redirect()->toRoute('senmaster',array('action' => 'question'));
		}	
		$ViewModel = new ViewModel(array(
			'title' => 'Edit Question',
			'question' => $this->getDefinedTable(Sen\QuestionTable::class)->get($this->_id),	
		));		 
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}
	
// reponse
		 
	public function responseAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Response',
			'response' => $this->getDefinedTable(Sen\ResponseTable::class)->getAll(),
		));
		
	} 


	public function addresponseAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'response' => $form['response'],
					'author'	=> $this->_author,
					'created' => $this->_created,
                    'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Sen\ResponseTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Response successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Response");
			endif;
			return $this->redirect()->toRoute('senmaster',array('action' => 'response'));			 
		}
		$ViewModel = new ViewModel(['title' => 'Add Response',]);		 
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}
	

		public function editresponseAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form=$this->getRequest()->getPost();
			$data=array(
					'id' => $this->_id,
					'response' => $form['response'],
					
					
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Sen\ResponseTable::class)->save($data);
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ Response successfully updated");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to update Response");
			endif;
			return $this->redirect()->toRoute('senmaster',array('action' => 'response'));
		}	
		$ViewModel = new ViewModel(array(
			'title' => 'Edit Question',
			'response' => $this->getDefinedTable(Sen\ResponseTable::class)->get($this->_id),	
		));		 
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}
	

}
