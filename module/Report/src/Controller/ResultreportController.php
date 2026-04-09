<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Hr\Model As Hr;
use Academic\Model As Academic;
use Sen\Model As Sen;
class ResultreportController extends AbstractActionController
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
		$identity = $this->identity();
		if(!$this->_auth->hasIdentity() && !$identity):
	       	return $this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		//echo 'You have right to access this page!-ASAP'; exit;
		
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		if(!isset($this->_user)) {
		    $this->_user = $identity ?: $this->_auth->getIdentity();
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
		return null;
	}
	/**
	 * ACADEMIC MODULE
	 * RESULT REPORT
	 * 
	 */
	public function rreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      	 = $this->getRequest()->getPost();
			$location       = $form['location'];
			$year=$form['year'];
			$result=$form['result'];
			$program=$form['program'];
		}else{
			$location ='-1';
			$year =date('Y');
			$result='-1';
			$program='-1';
			
		}
		$data = array(
			'location'    => $location,
			'year'=>$year,
			'result'=>$result,				
			'program' => $program,
		);
	$resultlist = $this->getDefinedTable(Academic\ClassStudentTable::class)->getResult($data);
	//echo '<pre>';print_r($form['sen']);exit;
	$ViewModel = new ViewModel(array(
		'title' 			=> "Result Report",
		'locationObj' 		=> $this->getDefinedTable(Administration\LocationTable::class),
		'positiontitle'		=> $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
		'qlevelObj'         => $this->getDefinedTable(Hr\QualificationTable::class),
		'empstatusObj'      => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
		'qualification'     => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
		'data'              => $data,
		'resultlist'        => $resultlist,
		'programObj'        => $this->getDefinedTable(Academic\ProgramTable::class),
		'employeeObj'		=> $this->getDefinedTable(Hr\EmployeeTable::class),
		'location'          =>$this->getDefinedTable(Administration\LocationTable::class)->getAll(),
	));
	return $ViewModel;
	}
}
