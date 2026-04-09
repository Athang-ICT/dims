<?php
namespace Organization\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Organization\Model As Organization;
use Acl\Model As Acl;
use Administration\Model As Administration;
class InmasterController extends AbstractActionController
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
	/** xxxxxxxxxxxxxxxxxxxxxxxxxx---------- Equipment Master-------------------xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx */
	public function equipmentmAction()
	{
		$this->init();
		
        return new ViewModel(array(
			'title'             => 'Inventory Master',
            'equipment'         => $this->getDefinedTable(Organization\EquipmentmasterTable::class)->getAll(),
			'locationObj'       => $this->getDefinedTable(Administration\LocationTable::class),
			'organizationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
		)); 
	}
	/**ADD equipment master --------------------------------------------------------------------------------------------------*/
	public function addequipmentmAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
				'name'              => $form['equip'],
				'author'          =>$this->_author,
				'created'         =>$this->_created,
				'modified'        =>$this->_modified,
			);
			$data =  $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Organization\EquipmentmasterTable::class)->save($data);
			if($result > 0):
			$this->flashMessenger()->addMessage("success^ New Bank reference type successfully added");
			else:
			$this->flashMessenger()->addMessage("Failed^ Failed to add new Financial");
			endif;
			return $this->redirect()->toRoute('im', array('action'=>'equipmentm'));
		}
		$ViewModel = new ViewModel(array(
			'title'         =>'Add Equipment Master',
			'financial'     => $this->getDefinedTable(Organization\FinancialTable::class)->getAll(),
			'locations'     => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** EDIT EQUIPMENT MASTER------------------------------------------------------------------------------------------- */
	public function editequipmentmAction()
	{
		$this->init();
		$id = $this->_id;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
				'id'              => $this->_id,
				'name'        => $form['equip'],
				'author' =>$this->_author,
				'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result=$this->getDefinedTable(Organization\EquipmentmasterTable::class)->save($data);
			if($result > 0):
			$this->flashmessenger()->addMessage("success^ Financial Information successfully updated ");
			else:
			$this->flashmessenger()->addMessage("error^ Failed to update Financial Information");
			endif;
			return $this->redirect()->toRoute('im', array('action'=>'equipmentm'));
		}
		$ViewModel = new ViewModel(array(
			'title'            =>'Edit Equipment Master',
			'equipment'        => $this->getDefinedTable(Organization\EquipmentmasterTable::class)->get($this->_id),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** xxxxxxxxxxxxxxxxxxxxxxxxxx---------- Furniture Master-------------------xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx */
	public function furnituremAction()
	{
		$this->init();
		
        return new ViewModel(array(
			'title'             => 'Furniture Master',
            'furniture'         => $this->getDefinedTable(Organization\FurnituremasterTable::class)->getAll(),
			'locationObj'       => $this->getDefinedTable(Administration\LocationTable::class),
			'organizationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
		)); 
	}
	/**ADD equipment master --------------------------------------------------------------------------------------------------*/
	public function addfurnituremAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
				'name'              => $form['furniture'],
				'author'          =>$this->_author,
				'created'         =>$this->_created,
				'modified'        =>$this->_modified,
			);
			$data =  $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Organization\FurnituremasterTable::class)->save($data);
			if($result > 0):
			$this->flashMessenger()->addMessage("success^ New Bank reference type successfully added");
			else:
			$this->flashMessenger()->addMessage("Failed^ Failed to add new Financial");
			endif;
			return $this->redirect()->toRoute('im', array('action'=>'furniturem'));
		}
		$ViewModel = new ViewModel(array(
			'title'         =>'Add Furniture Master',
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** EDIT EQUIPMENT MASTER------------------------------------------------------------------------------------------- */
	public function editfurnituremAction()
	{
		$this->init();
		$id = $this->_id;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
				'id'              => $this->_id,
				'name'        => $form['furniture'],
				'author' =>$this->_author,
				'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result=$this->getDefinedTable(Organization\FurnituremasterTable::class)->save($data);
			if($result > 0):
			$this->flashmessenger()->addMessage("success^ Financial Information successfully updated ");
			else:
			$this->flashmessenger()->addMessage("error^ Failed to update Financial Information");
			endif;
			return $this->redirect()->toRoute('im', array('action'=>'furniturem'));
		}
		$ViewModel = new ViewModel(array(
			'title'            =>'Edit Furniture Master',
			'furniture'        => $this->getDefinedTable(Organization\FurnituremasterTable::class)->get($this->_id),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
}
