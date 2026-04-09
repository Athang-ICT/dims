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
class GeneralreportController extends AbstractActionController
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
	 * HR General Report
	**/
	public function hrreportAction()
	{
		 $this->init();
		if($this->getRequest()->isPost())
		{
			$form      	 = $this->getRequest()->getPost();
			$location       = $form['location'];
			$position_title    = $form['position_title'];
			$start_dob=$form['start_dob'];
			$end_dob=$form['end_dob'];
			$sen=$form['sen'];
			$qualification=$form['qualification'];
			$monk_id = isset($form['monk_id']) ? $form['monk_id'] : '-1';
			$tsenzin   = $form['tsenzin'];
		}else{
			$location ='-1';
			$position_title = '-1';
			$start_dob =date('Y-m-d');
			$end_dob=date('Y-m-d');
			$sen='-1';
			$qualification='-1';
			$monk_id = '-1';
			$tsenzin   = '-1';
		}
		$data = array(
			'location'    => $location,
			'position_title'  => $position_title,
			'start_dob'=>$start_dob,
			'sen'=>$sen,
			'end_dob'=>$end_dob,
			'qualification'=>$qualification,		
			'monk_id'=>$monk_id,			
			'tsenzin' => $tsenzin,
		);
	$monklist = $this->getDefinedTable(Hr\EmployeeTable::class)->getReportlist($data);
	//echo '<pre>';print_r($form['sen']);exit;
	$ViewModel = new ViewModel(array(
			'title' 			=> "HR Report",
			'locationObj' 		=> $this->getDefinedTable(Administration\LocationTable::class),
			'positiontitle'		=> $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
			'activityObj'    	=> $this->getDefinedTable(Administration\ActivityTable::class),
			'positionObj'  		=> $this->getDefinedTable(Hr\PositiontitleTable::class),
			'qlevelObj'         => $this->getDefinedTable(Hr\QualificationTable::class),
			'empstatusObj'      => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
			'qualification' => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			'data'              => $data,
			'monklist'          => $monklist,
			'qualificationObj' => $this->getDefinedTable(Academic\ProgramTable::class),
			'employeeObj'		=> $this->getDefinedTable(Hr\EmployeeTable::class),
			'location'          =>$this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		));
		return $ViewModel;
	}
	/**
	 * HR droped out report
	**/
	public function hrdereportAction()
	{
		 $this->init();
		if($this->getRequest()->isPost())
		{
			$form     = $this->getRequest()->getPost();
			$location = isset($form['location']) ? $form['location'] : '-1';
			$status = isset($form['status']) ? $form['status'] : '-1';
		}else{
			$location = '-1';
		}
		$data = array(
			'location' => $location,
			 'status'   => '2' 
		);
		$monklist = $this->getDefinedTable(Hr\EmployeeTable::class)->getReport($data);
		$ViewModel = new ViewModel(array(
			'title'        => "Deregistered Report",
			'locationObj'  => $this->getDefinedTable(Administration\LocationTable::class),
			'statusObj'  => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
			'empstatusObj' => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
			'data'         => $data,
			'monklist'     => $monklist,
			'employeeObj'  => $this->getDefinedTable(Hr\EmployeeTable::class),
			'location'     => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
		));
	
		return $ViewModel;
	}
}
