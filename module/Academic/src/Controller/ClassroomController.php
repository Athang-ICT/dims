<?php
namespace Academic\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Laminas\Mvc\MvcEvent;
use Interop\Container\ContainerInterface;
use Administration\Model as Administration;
use Acl\Model as Acl;
use Hr\Model as Hr;
use Academic\Model as Academic;


class ClassroomController extends AbstractActionController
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
		
		$this->_id = $this->params()->fromRoute('id');
		
		$this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
		
		//$this->_permissionObj =  $this->PermissionPlugin();
		//$this->_permissionObj->permission($this->getEvent());	
	}
	/**
	 * index Action of MasterController
	 */
    public function indexAction()
    {  
    	$this->init(); 
		
        return new ViewModel([
			'title' => 'ClassRoom Menu',
		]);
	}
	/**
	 * Initiate academic action
	 */
	public function initiateacademicAction()
	{
		$this->init();
		    $id = $this->_id;
		
		$academicdetail = $this->getDefinedTable(Academic\ClassRoomTable::class)->get(array('organization'=>$id));
		
			
		
        return new ViewModel(array(
			'title'            => 'Academic Details',
			'paginator'        => $academicdetail,
			'academic_year'  => $this->getDefinedTable(Academic\ClassStudentTable::class)->getDistinct('academic_year'),
			'batch'  => $this->getDefinedTable(Academic\ClassStudentTable::class)->getDistinct('academic_year'),
			'districts'  => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'level'  => $this->getDefinedTable(Administration\OrganizationlevelTable::class),
			'program'  => $this->getDefinedTable(Academic\ProgramTable::class),
			'organization'  => $this->getDefinedTable(Administration\LocationTable::class)->get(array('id'=>$id)),
			'org'  => $this->getDefinedTable(Administration\LocationTable::class),
		)); 
	}
	/**
	 * add Initiate academic details
	 */
    public function addinitiateacademicAction()
    {
		$this->init();
		$page = $this->_id;
		// print_r($page);
		// exit;
	
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$year = strtr($form['start_date'], '/', '-');
			$year = date('Y', strtotime($year));
			$program=$this->getDefinedTable(Academic\ProgramTable::class)->get(array('id'=>$form['program']));
			foreach($program as $level)
			// print_r($level);
			// exit;
			$data = array(
				'class_name'     =>$form['class_name'],
				'start_date'     =>$form['start_date'],
				'end_date'       =>$form['end_date'],
				'academic_year'  => $year,
				'organization'   => $page,
				'level'          => $level['level'],
				'batch'          => $year,
				'program'         =>$form['program'],
				'status'         =>1,
				'author'         => $this->_author,
				'created'        => $this->_created,
				'modified'       => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\ClassRoomTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added new academic detail."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new academic detail.");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'initiateacademic', 'page'=>$this->_id, 'id'=>$page));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Create Class',
			'page'         => $page,
			'academic_year'  => $this->getDefinedTable(Academic\StudentTable::class)->getDistinct('registration_year'),
			'batch'  => $this->getDefinedTable(Academic\StudentTable::class)->getDistinct('registration_year'),
			'districts'  => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'courses'  => $this->getDefinedTable(Academic\CourseTable::class)->getAll(),
			'classes'  => $this->getDefinedTable(Academic\ClassTable::class)->getAll(),
			'classobj'  => $this->getDefinedTable(Academic\ClassTable::class),
			//'classroom'  => $this->getDefinedTable(Academic\ClassRoomTable::class)->get(array('organization'=>$page)),
			'program'     =>$this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 *  edit Initiate academic details
	 **/
	public function editinitiateacademicAction()
	{
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", (string) $id);
		$academic_id = $array_id[0];
		$page = (sizeof($array_id) > 1) ? $array_id[1] : '';
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year = strtr($form['start_date'], '/', '-');
			$year = date('Y', strtotime($year));
			$data = array(
				'id' => $form['id'],
				'class_name'     =>$form['class_name'],
				'start_date'     =>$form['start_date'],
				'end_date'       =>$form['end_date'],
				'academic_year'  => $year,
				'level'          => $form['level'],
				'batch'          => $year,
				'capacity'       =>$form['capacity'],
				'course'         =>$form['course'],
				'status'         =>1,
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified
			);
			//print_r($data);exit;
			$result = $this->getDefinedTable(Academic\ClassRoomTable::class)->save($data);

			if ($result):
				$this->flashMessenger()->addMessage("success^ Successfully edited academic detail.");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit lacademic detail.");
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'initiateacademic', 'page'=>$this->_id, 'id'=>$id));
		}
		$ViewModel = new ViewModel(
			array(
				'title' => 'Edit Class detail',
				'page' => $page,
				'academic' => $this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id),
				'organization' => $this->getDefinedTable(Administration\LocationTable::class)->get(array('status' => 1)),
				'classes' => $this->getDefinedTable(Academic\ClassTable::class)->get(array('status' => 1)),
				'course'=>$this->getDefinedTable(Academic\CourseTable::class)->get(array('status' => 1)),
			)
		);
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 *View Initiate academic action
	 */
		public function classroomAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$year = $form['year'];
		}else{
			
			$year = date('Y');
		}	
		$user_id=$this->_login_id;
		$user_location=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($user_id,'location');
		if(!in_array($this->_login_role,[99,100,6])){
			$organization = $this->getDefinedTable(Administration\LocationTable::class)->get($user_location);
		}
		else{
		$organization = $this->getDefinedTable(Administration\LocationTable::class)->getAll();
		}
		
        return new ViewModel(array(
			'title'            => 'Organization List',
			'organization'        => $organization,
			'year'				=>$year,
			'regionObj'       => $this->getDefinedTable(Administration\RegionTable::class),
			'locationtypeObj' => $this->getDefinedTable(Administration\LocationTypeTable::class),
			'districtObj'     => $this->getDefinedTable(Administration\DistrictTable::class),
			'locationObj'     => $this->getDefinedTable(Administration\LocationTable::class),
			'orglevel'         => $this->getDefinedTable(Administration\OrganizationlevelTable::class),
			//'classroom' => $this->getDefinedTable(Academic\classroomTable::class)->getData($year),
			'classroomObj' => $this->getDefinedTable(Academic\ClassRoomTable::class),
		)); 
		
	}
	/**
	 * Student List action
	 */
	public function studentlistAction()
	{
		$this->init();
		$academic = $this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id);
		foreach($academic as $academics);
		$studentlist = $this->getDefinedTable(Academic\ClassStudentTable::class)->get(array('aca_classroom_id'=>$academics['id']));
        return new ViewModel(array(
			'title'            => 'Student List',
			'studentlist'        => $studentlist,
			'student'  => $this->getDefinedTable(Hr\EmployeeTable::class),
			'academic' => $academic,
			'organization'  => $this->getDefinedTable(Administration\LocationTable::class),
			'level'  => $this->getDefinedTable(Administration\OrganizationlevelTable::class),
			'program'  => $this->getDefinedTable(Academic\ProgramTable::class),
		)); 
	}
		
public function generateclassAction()
{
    $this->init();

    $year = $this->params()->fromRoute('id');

    $organizations = $this->getDefinedTable(Administration\LocationTable::class)->getAll();
    $successCount = 0;

    foreach ($organizations as $org) {
		$programs      = $this->getDefinedTable(Academic\ProgramTable::class)->get(array('level'=>$org['organization_level']));
		if(!empty($programs)){
			foreach ($programs as $p) {

				// Optional: Only match programs with org level if needed
				// if ($p['level'] != $org['organization_level']) continue;
	
				$data = [
					'organization'    => $org['id'], 
					'class_name'     => $p['name'],// org name
					'program'         => $p['id'],        // program id
					'level'           => $p['level'],     // program level
					'status'            => 1,           
					'batch'           => $year,         // batch year
					'academic_year'   => $year,
					'start_date'   => $year.'-01-01',
					'end_date'   => $year.'-12-31',
					'author' => $this->_author,
					'created' => $this->_created,
					'modified' => $this->_modified
				];
	
				$result = $this->getDefinedTable(Academic\ClassRoomTable::class)->save($data);
	
				if ($result) {
					$successCount++;
				}
			}
       
        }
    }

    if ($successCount > 0) {
        $this->flashMessenger()->addMessage("success^ $successCount classes generated successfully for $year");
    } else {
        $this->flashMessenger()->addMessage("error^ No classes generated. Try again.");
    }

    return $this->redirect()->toRoute('classroom', ['action' => 'classroom']);
}

	/**
	 * add student list
	 */
    public function addstudentlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
				$data = array(
					'aca_classroom_id'  => $form['id'],
					'monk_id'       => $form['student'],
					'academic_year' => $form['academic_year'],
					'batch'         => $form['batch'],
					'organization'  => $form['organization'],
					'class'         => $form['class'],
					'program'      	=> $form['program'],
					'author'        => $this->_author,
					'created'       => $this->_created,
					'modified'      => $this->_modified
				);
				//print_r($data);exit;
				$result = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($data);
				if($result):
					$this->flashMessenger()->addMessage("success^ Successfully added a student to this classroom."); 	             
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add  student to this classroom.");	 	             
				endif;
				return $this->redirect()->toRoute('classroom', array('action' => 'studentlist','id'=>$form['id']));
			}
		$ViewModel = new ViewModel([
			'title'        => 'Add Student List',
			'page'         => $page,
			'studentlist' =>$this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id),
			'studentObj'  => $this->getDefinedTable(Academic\StudentTable::class),
			'class'  => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel; 
	}

	public function updateAction()
	{
		$this->init();
		$id = $this->_id;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
		        	'id'          => $this->_id,
					'result'    					=> $form['result'], // 1 or 0 as stored in DB `result` column
					'author'       			=> $this->_author,
					'modified'      			=> $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($data); 	
			$classroom_id='';
			if($result):    
				$classStudent = $this->getDefinedTable(Academic\ClassStudentTable::class)->get($id);
				foreach($classStudent as $cs);
				$nextyear=$cs['academic_year']+1;
				$nextp='';
				if($form['result']==1){
					$level=$this->getDefinedTable(Academic\ProgramTable::class)->getColumn($cs['program'],'program_level');
					$next_level=$level+1;
					$nextp=$this->getDefinedTable(Academic\ProgramTable::class)->getColumn(array('program_level'=>$next_level),'id');;
				}
				else{
					$nextp=$cs['program'];	
				}	
				$classroom=$this->getDefinedTable(Academic\ClassRoomTable::class)->get(array('academic_year'=>$nextyear,'program'=>$nextp,'organization'=>$cs['organization']));
					foreach($classroom as $classrooms);
					$classroom_id=$classrooms['id'];
					$curri_data= array(
						'aca_classroom_id'=>$classrooms['id'],
						'monk_id'=>$cs['monk_id'], // 1 or 0 as stored in DB `result` column
						'academic_year'=>$classrooms['academic_year'],
						'batch'=>$classrooms['batch'],
						'organization'=>$classrooms['organization'],
						'class'=>$classrooms['class_name'],
						'program'=>$classrooms['program'],
						'author'       			=> $this->_author,
						'created'  	=>$this->_created,
						'modified'    => $this->_modified,
				);
				$curri_data = $this->_safedataObj->rteSafe($curri_data);
				$result1 = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($curri_data); 	
				$emp_data= array(
					'id'=>$cs['monk_id'], // 1 or 0 as stored in DB `result` column
					'class'=>$classrooms['program'],
					'modified'      			=> $this->_modified,
			);
			$emp_data = $this->_safedataObj->rteSafe($emp_data);
			$result2 = $this->getDefinedTable(Hr\EmployeeTable::class)->save($emp_data); 
				$this->flashMessenger()->addMessage("success^ Successfully Updated result.");
				return $this->redirect()->toRoute('classroom', array('action' =>'studentlist','id' => $classroom_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to Updated result.");
				return $this->redirect()->toRoute('classroom', array('action' =>'studentlist','id' => $classroom_id));
			endif;
		
		}
		

		$ViewModel = new ViewModel(array(
				'title'      => 'Update Result',
				'id'  => $id,
				'academic' =>$this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id),
				'student'  => $this->getDefinedTable(Hr\EmployeeTable::class),
				'studentlist' => $this->getDefinedTable(Academic\ClassStudentTable::class)->get($this->_id),
				'students'  => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
				'program'  => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
				'result' => $this->getDefinedTable(Academic\ResultTable::class)->get($this->_id),
				//'monk_id' => $monk_id,
				//'aca_classroom_id' => $aca_classroom_id,
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;	
	}
	/**
	 * edit student list
	 */
    public function editstudentlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'id'            => $form['id'],
				'aca_classroom_id'=>$form['aca_classroom_id'],
				'monk_id'       => $form['student'],
				'author'        => $this->_author,
				'created'       => $this->_created,
				'modified'      => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added a student to this classroom."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add  student to this classroom.");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'studentlist', 'page'=>$this->_id, 'id'=>$form['aca_classroom_id']));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Edit Student',
			'page'         => $page,
			'classStudent' =>$this->getDefinedTable(Academic\ClassStudentTable::class)->get($this->_id),
			'student'  => $this->getDefinedTable(Hr\EmployeeTable::class),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 * class Teacher  List action
	 */
	public function classteacherlistAction()
	{
		$this->init();
		$academic = $this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id);
		foreach($academic as $academics);
		$classteacherlist = $this->getDefinedTable(Academic\ClassTeacherTable::class)->get(array('aca_classroom_id'=>$academics['id']));
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($classteacherlist));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(10);
		$paginator->setPageRange(8);
        return new ViewModel(array(
			'title'            => 'Class taecher List',
			'paginator'        => $paginator,
			'page'             => $page,
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			'academic' => $academic,
			'organization'  => $this->getDefinedTable(Administration\LocationTable::class),
			'class'  => $this->getDefinedTable(Academic\ClassTable::class),
			'program'  => $this->getDefinedTable(Academic\ProgramTable::class),
		)); 
	}
	/**
	 * add class teacher list
	 */
    public function addclassteacherlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'aca_classroom_id'  => $form['id'],
				'monk_id'       => $form['student'],
				'academic_year' => $form['academic_year'],
				'batch'         => $form['batch'],
				'organization'  => $form['organization'],
				'class'         => $form['class'],
				'course'      	=> $form['course'],
				'program'      	=> $form['program'],
				'author'        => $this->_author,
				'created'       => $this->_created,
				'modified'      => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\ClassTeacherTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added a classteacher to this classroom."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add  classteacher to this classroom.");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'classteacherlist', 'page'=>$this->_id, 'id'=>$form['id']));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Add Class Teacher',
			'page'         => $page,
			'studentlist' =>$this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id),
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			'class'  => $this->getDefinedTable(Academic\ClassTable::class)->getAll(),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 * edit class teacher list
	 */
    public function editclassteacherlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'id'                  =>$form['id'],
				'aca_classroom_id'  => $form['aca_classroom_id'],
				'monk_id'       => $form['student'],
				'author'              => $this->_author,
				'created'             => $this->_created,
				'modified'            => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\ClassTeacherTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added a classteacher to this classroom."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add  classteacher to this classroom.");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'classteacherlist', 'page'=>$this->_id, 'id'=>$form['aca_classroom_id']));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Edit Class Teacher',
			'page'         => $page,
			'classTeacher' =>$this->getDefinedTable(Academic\ClassTeacherTable::class)->get($this->_id),
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
	 *  Subject Teacher  assigned to subjects  action
	 */
	public function subjectteacherlistAction()
	{
		$this->init();
		$academic = $this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id);
		foreach($academic as $academics);
		$subjectteacherlist = $this->getDefinedTable(Academic\SubjectTeacherTable::class)->get(array('aca_clurriculum_id'=>$academics['id']));
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($subjectteacherlist));
		
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(10);
		$paginator->setPageRange(8);
        return new ViewModel(array(
			'title'            => 'Class taecher List',
			'paginator'        => $paginator,
			'page'             => $page,
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			'subject'  => $this->getDefinedTable(Academic\SubjectTable::class),
			'academic' => $academic,
			'organization'  => $this->getDefinedTable(Administration\LocationTable::class),
			'class'  => $this->getDefinedTable(Academic\ClassTable::class),
			'program'  => $this->getDefinedTable(Academic\ProgramTable::class),
		)); 
	}
	/**
	 * add subjects and  teachers list
	 */
    public function addsubjectteacherlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'aca_clurriculum_id'  => $form['id'],
				'monk_id'       => $form['staff'],
				'academic_year' => $form['academic_year'],
				'batch'         => $form['batch'],
				'organization'  => $form['organization'],
				'class'         => $form['class'],
				'course'      	=> $form['course'],
				'program'      	=> $form['program'],
				'subject'		=> $form['subject'],
				'author'        => $this->_author,
				'created'       => $this->_created,
				'modified'      => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\SubjectTeacherTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added Subject and Subject Teacher to this classroom."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add  Subject and Subject Teacher to this classroom");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'subjectteacherlist', 'page'=>$this->_id, 'id'=>$form['id']));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Add Subject Teacher',
			'page'         => $page,
			'studentlist' =>$this->getDefinedTable(Academic\ClassRoomTable::class)->get($this->_id),
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			'subject'  => $this->getDefinedTable(Academic\SubjectTable::class),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
		/**
	 * edit subjects and  teachers list
	 */
    public function editsubjectteacherlistAction()
    {
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'id'                  =>$form['id'],
				'aca_clurriculum_id'  => $form['aca_classroom_id'],
				'monk_id'       => $form['student'],
				'author'        => $this->_author,
				'created'       => $this->_created,
				'modified'      => $this->_modified
			);
			$result = $this->getDefinedTable(Academic\SubjectTeacherTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully added Subject and Subject Teacher to this classroom."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add  Subject and Subject Teacher to this classroom");	 	             
			endif;
			return $this->redirect()->toRoute('classroom/paginator', array('action' => 'subjectteacherlist', 'page'=>$this->_id, 'id'=>$form['aca_classroom_id']));
		}
		$ViewModel = new ViewModel([
			'title'        => 'Edit Subject Teacher',
			'page'         => $page,
			'subjectTeacher' =>$this->getDefinedTable(Academic\SubjectTeacherTable::class)->get($this->_id),
			'student'  => $this->getDefinedTable(Academic\StudentTable::class),
			'subject'  => $this->getDefinedTable(Academic\SubjectTable::class),
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 * editactivity Action
	 */
	public function editactivityAction()
	{
		$this->init();
		$id = $this->_id;
		$array_id = explode("_", (string) $id);
		$activity_id = $array_id[0];
		$page = (sizeof($array_id)>1)?$array_id[1]:'';
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(
				'id'             => $form['activity_id'],
				'activity'       => $form['activity'],
				'department'     => $form['department'],
				'prefix'         => $form['prefix'],
				'status'         => $form['status'],
				'author'         => $this->_author,
				'modified'       => $this->_modified
			);
			$result = $this->getDefinedTable(Administration\ActivityTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully edited activity."); 	             
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit activity.");	 	             
			endif;
			return $this->redirect()->toRoute('setmaster/paginator',array('action'=>'activity','page'=>$this->_id, 'id'=>$form['department']));
		}
		$ViewModel = new ViewModel(array(
				'title'         => 'Edit Activity',
				'page'          => $page,
				'departments'   => $this->getDefinedTable(Administration\DepartmentTable::class)->get(array('status'=>'1')),
				'activities'    => $this->getDefinedTable(Administration\ActivityTable::class)->get($activity_id),
		));		 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 * result action
	 */
	public function resultAction()
	{
		$this->init();
		
		$student =$this->getDefinedTable(Academic\ClassStudentTable::class)->get(array('id'=>$this->_id));
		foreach($student as $students);
		//  print_r($classroom);
		//  exit;
		return new ViewModel( array(
			'title' => "Result",
			'class_id'=>$this->_id,
			'student' =>$this->getDefinedTable(Academic\ClassStudentTable::class)->get(array('id'=>$this->_id)),
			'result' => $this->getDefinedTable(Academic\ResultTable::class)->get(array('class_student_id'=>$this->_id)),
			'resultdetails' => $this->getDefinedTable(Academic\ResultDetailsTable::class),
			'subjectObj'=>$this->getDefinedTable(Academic\SubjectTable::class),
			'coursectObj'=>$this->getDefinedTable(Academic\CourseCatalogTable::class),
			'classes' => $this->getDefinedTable(Academic\ClassTable::class),
			'monk' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($students['monk_id']),
			'studentObj' => $this->getDefinedTable(Academic\StudentTable::class),
			'organization' => $this->getDefinedTable(Administration\LocationTable::class),
			'program' => $this->getDefinedTable(Academic\ProgramTable::class),
			'dzongkhag' => $this->getDefinedTable(Administration\DistrictTable::class),
			'gewog' => $this->getDefinedTable(Administration\BlockTable::class),
			'village' => $this->getDefinedTable(Administration\VillageTable::class),
		));
	}
	/**
	 * result action
	 */
	public function addresultAction()
	{
		$this->init();
		if($this->getRequest()->isPost()):
			$form = $this->getRequest()->getPost();
			//$percentage=($form['scored_marks']/$form['total_marks'])*100;
			if($form['result_id'] > 0 ){
				$data = array(
					'id'	 => $form['result_id'],
					'class_student_id'=>$this->_id,
					'monk_id'	 => $form['monk_id'],
					'academic_year'	 => $form['academic_year'],
					'batch'		 => $form['batch'],
					'organization'	 => $form['organization'],
					'class'			 => $form['class'],
					'aca_classroom'=>$form['aca_classroom'],
					'index_no'		 => $form['index_no'],
					'author'         => $this->_author,
					'created'        => $this->_created,
					'modified'       => $this->_modified
				);
				$result = $this->getDefinedTable(Academic\ResultTable::class)->save($data);

				$detail_id = $form['detail_id'];
				$result_id = $result;
				$subject = $form['subject'];
				$marks =$form['marks'];
				for($i=0;$i<sizeof($subject);$i++){
					if(sizeof($detail_id) > 0 ){
						/* Update result details*/
						$data2 = array(
						'id'  => $detail_id[$i],
						'result_id'  =>$result_id,
						'subject'  =>$subject[$i],
						'marks'  => $marks[$i],
						'author' =>$this->_author,					
						'modified' =>$this->_modified,
						);
						$result2 = $this->getDefinedTable(Academic\ResultDetailsTable::class)->save($data2);
					}
				}
			}
				
			else{
				$data = array(
					'monk_id'	 => $form['monk_id'],
					'class_student_id'=>$this->_id,
					'academic_year'	 => $form['academic_year'],
					'batch'		 => $form['batch'],
					'index_no'		 => $form['index_no'],
					'organization'	 => $form['organization'],
					'aca_classroom'=>$form['aca_classroom'],
					'class'			 => $form['class'],
					'author'         => $this->_author,
					'created'        => $this->_created,
					'modified'       => $this->_modified
				);
				$result = $this->getDefinedTable(Academic\ResultTable::class)->save($data);
				$result_id = $result;
				$subject = $form['subject'];
				$marks =$form['marks'];
				for($i=0;$i<sizeof($subject);$i++){
	
						/* Insert result details*/
						$data2 = array(					
							'result_id'  =>$result_id,
							'subject'  =>$subject[$i],
							'marks'  => $marks[$i],
							'author' =>$this->_author,					
							'modified' =>$this->_modified,
						);	
						$result2 = $this->getDefinedTable(Academic\ResultDetailsTable::class)->save($data2);				
					}
			}	
			if($result > 0):
				
				
					$this->flashMessenger()->addMessage("success^ Successfully added");
					else:
					$this->flashMessenger()->addMessage("Failed^ Failed to add");
					endif; 	
					$this->redirect()->toRoute('classroom', array('action' => 'result','id'=>$this->_id));				
			
		
							
		endif; 
		return new ViewModel(array(
			'title' => "Result",
		));
	}
	/**
	 * Confirm Result action
	 */
	public function confirmresultAction()
	{
		$this->init();
		$id=$this->_id;
		// print_r($id);
		// exit;
		if($this->getRequest()->isPost()):
			$form = $this->getRequest()->getPost();
			$scored_marks=$form['scored_marks'];
			$total_marks=$form['total_marks'];
			$percentage=($scored_marks/$total_marks)*100;
			// print_r($percentage);
			// exit;
			if($percentage<40):$pass=0;else:$pass=1;endif;
			$data = array(
				'id'	 		=> $form['result_id'],
				'scored_marks'	=> $scored_marks,
				'percentage'	=> $percentage,
				'status'	     => 4,
				'result'	    	 =>$pass,
				'author'         => $this->_author,
				'created'        => $this->_created,
				'modified'       => $this->_modified
			);
			//echo"<pre>"; print_r($data); exit;
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\ResultTable::class)->save($data);
			//update result in class student table
			$student = array(
				'id'          => $id,
				'result'    					=> $pass, // 1 or 0 as stored in DB `result` column
				'modified'      			=> $this->_modified,
			);
			$student = $this->_safedataObj->rteSafe($student);
			$student = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($student); 
			$classStudent = $this->getDefinedTable(Academic\ClassStudentTable::class)->get($id);
			$nextp='';
			foreach($classStudent as $cs);
			if($pass==1){
				$nextp=$cs['program']+1;
			}
			else{
				$nextp=$cs['program'];	
				$nextyear=$cs['academic_year']+1;	
				$classroom=$this->getDefinedTable(Academic\ClassRoomTable::class)->get(array('academic_year'=>$nextyear,'program'=>$nextp,'organization'=>$cs['organization']));
					foreach($classroom as $classrooms);
					$classroom_id=$classrooms['id'];
					$curri_data= array(
						'aca_classroom_id'=>$classrooms['id'],
						'monk_id'=>$cs['monk_id'], // 1 or 0 as stored in DB `result` column
						'academic_year'=>$classrooms['academic_year'],
						'batch'=>$classrooms['batch'],
						'organization'=>$classrooms['organization'],
						'class'=>$classrooms['class_name'],
						'program'=>$classrooms['program'],
						'author'       			=> $this->_author,
						'created'  	=>$this->_id,
						'modified'      			=> $this->_modified,
				);
				$curri_data = $this->_safedataObj->rteSafe($curri_data);
				$result1 = $this->getDefinedTable(Academic\ClassStudentTable::class)->save($curri_data);
			}	

			//Update class in employee table	 		
		$emp_data= array(
			'id'=>$cs['monk_id'], // 1 or 0 as stored in DB `result` column
			'class'=>$nextp,
			'modified' => $this->_modified,
		);
		$result2 = $this->getDefinedTable(Hr\EmployeeTable::class)->save($emp_data); 
		if($result2 > 0):
			$this->flashMessenger()->addMessage("success^ Successfully confirmed the results");
			else:
			$this->flashMessenger()->addMessage("Failed^ Failed to confirm the results");
			endif; 	
				$this->redirect()->toRoute('classroom', array('action' => 'result','id'=>$id));				
				
			endif; 
		$ViewModel = new ViewModel(array(
			'title'     => 'Confirm Result',
			'classroom' => $this->getDefinedTable(Academic\ClassStudentTable::class)->get(array('id'=>$this->_id)),
			'result' => $this->getDefinedTable(Academic\ResultTable::class)->get(array('class_student_id'=>$this->_id)),
			'subject'=>$this->getDefinedTable(Academic\SubjectTable::class),
			'resultdetails' => $this->getDefinedTable(Academic\ResultDetailsTable::class),
		));
	$ViewModel->setTerminal(True);
	return $ViewModel;
	}
}