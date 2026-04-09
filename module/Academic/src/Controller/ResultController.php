<?php
namespace Academic\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Accounts\Model As Accounts;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Academic\Model As Academic;
use Hr\Model As Hr;

class ResultController extends AbstractActionController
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
    protected $_safedataObj; //safedata controller plugin
    protected $_connection; //Transaction connection
    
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
	/**
	 * User defined Model
	 * Table name as the parameter
	 * returns obj
	 */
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
		
		$this->_config = $this->_container->get('Config');
		
		$this->_user = $this->identity();		
		$this->_login_id = $this->_user->id;  
		$this->_login_role = $this->_user->role;  
		$this->_author = $this->_user->id;  
		
		$this->_id = $this->params()->fromRoute('id');
		
	    $this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		//$this->_dir =realpath($fileManagerDir);

		//$this->_safedataObj =  $this->SafeDataPlugin();
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

	}
	
	public function indexAction()
	{
		$this->init();
		
		return new ViewModel( array(
				'module' => "Academic menu",
		) );
	}
	/**
	 * Result Report
	**/
	public function resultAction()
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
				$program='12';
				
			}

			$data = array(
				'location'    => $location,
				'year'=>$year,
				'result'=>$result,				
				'program' => $program,
			);
		$resultlist = $this->getDefinedTable(Academic\ResultTable::class)->getResult($data);
		$user_id=$this->_login_id;
		if(!in_array($this->_login_role,[6,99,100])){
			
		$monk_id=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($user_id,'employee');
			$result_id = $this->getDefinedTable(Academic\ResultTable::class)->getColumn(array('monk_id'=>$monk_id,'academic_year'=>date('Y')),'id');
			$this->redirect()->toRoute('result', array('action' => 'marksheet', 'id' => $result_id)); 
		}
		//
		//echo '<pre>';print_r($form['sen']);exit;
		$ViewModel = new ViewModel(array(
				'title' 			=> "Result Report",
				'locationObj' 		=> $this->getDefinedTable(Administration\LocationTable::class),
				'positiontitle'		=> $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
				'qlevelObj'         => $this->getDefinedTable(Hr\QualificationTable::class),
				'empstatusObj'      => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
				'qualification' => $this->getDefinedTable(Academic\ProgramTable::class)->get(array('pre_result'=>1)),
				'data'              => $data,
				'resultlist'          => $resultlist,
				'programObj' => $this->getDefinedTable(Academic\ProgramTable::class),
				'subjectObj' => $this->getDefinedTable(Academic\SubjectTable::class),
				'coursecatalogObj' => $this->getDefinedTable(Academic\CourseCatalogTable::class),
				'employeeObj'		=> $this->getDefinedTable(Hr\EmployeeTable::class),
				'resultdObj' 		=> $this->getDefinedTable(Academic\ResultDetailsTable::class),
				'resultObj' 		=> $this->getDefinedTable(Academic\ResultTable::class),
				'location'          =>$this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			));
		 return $ViewModel;
		}
/**
	 * Marksheet action
	 */
	public function marksheetAction()
	{
		$this->init();
		
		$result =$this->getDefinedTable(Academic\ResultTable::class)->get(array('id'=>$this->_id));
		foreach($result as $results);
		//  print_r($classroom);
		//  exit;
		return new ViewModel( array(
			'title' => "Result",
			'class_id'=>$this->_id,
			'student' =>$this->getDefinedTable(Academic\ClassStudentTable::class)->get(array('id'=>$this->_id)),
			'result' => $result,
			'resultdetails' => $this->getDefinedTable(Academic\ResultDetailsTable::class),
			'resultObj' => $this->getDefinedTable(Academic\ResultTable::class),
			'subjectObj'=>$this->getDefinedTable(Academic\SubjectTable::class),
			'coursectObj'=>$this->getDefinedTable(Academic\CourseCatalogTable::class),
			'classes' => $this->getDefinedTable(Academic\ClassTable::class),
			'monk' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($results['monk_id']),
			'studentObj' => $this->getDefinedTable(Academic\StudentTable::class),
			'organization' => $this->getDefinedTable(Administration\LocationTable::class),
			'program' => $this->getDefinedTable(Academic\ProgramTable::class),
			'dzongkhag' => $this->getDefinedTable(Administration\DistrictTable::class),
			'gewog' => $this->getDefinedTable(Administration\BlockTable::class),
			'village' => $this->getDefinedTable(Administration\VillageTable::class),
		));
	}

}
