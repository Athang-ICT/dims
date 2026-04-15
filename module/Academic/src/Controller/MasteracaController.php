<?php
namespace Academic\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Academic\Model As Academic;
use Hr\Model As Hr;

class MasteracaController extends AbstractActionController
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
	protected $_permission; // permission plugin
	protected $_safedataObj; // safedata controller plugin
	protected $_connection; // database connection
	protected $_permissionObj; // permission plugin instance
	protected $_highest_role; // highest user role
	protected $_lowest_role; // lowest user role
    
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

		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
	}
	/**
	 *  index action
	 */
	public function indexAction()
	{
		$this->init();
		return new ViewModel(array(
			'title' => 'Index',
		));	
	}

	/**
	 *  index action
	 */
	public function academicdetailsAction()
	{
		$this->init();
	
		return new ViewModel(array(
			'title' => 'Academic Details',
			'students' => $this->getDefinedTable(Academic\StudentTable::class)->getAll(),
			'organization' => $this->getDefinedTable(Administration\DepartmentTable::class),
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'classes'=> $this->getDefinedTable(Academic\ClassTable::class),
			
       ));	
	}
	/**
	 *  Add Academic details action
	 */
	public function addacademicdetailAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(					
					'organization' => $form['department'],
					'course' => $form['classes'],
					'std_id'=>$form['name'],
					'yor'=>$form['yor'],
					'tsenzin_no'=>$form['tsenzin_no'],
					'place_of_registration'=>$form['place_of_registration'],
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\StudentTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Class successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Class");
			endif;
			return $this->redirect()->toRoute('masteraca',array('action' => 'academicdetails'));			 
		}
		$ViewModel = new ViewModel([
			   'title'      	=> 'Edit Academic Details',
			   'departments' 	=> $this->getDefinedTable(Administration\DepartmentTable::class)->getAll(),
			   'employee' 	=> $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			   'classes' 	=> $this->getDefinedTable(Academic\ClassTable::class)->getAll(),
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 * Get classes via org type
	 */
	public function getclassAction()
	{
			
		$form = $this->getRequest()->getPost();
		$orgId =$form['orgId'];
		$org = $this->getDefinedTable(Academic\ClassTable::class)->get(array('organization'=>$orgId));
		$emp = $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('e.position_level'=>13,'e.department'=>$orgId));
		$student = "<option value=''></option>";
		foreach($emp as $emps):
			$student.="<option value='".$emps['id']."'>".$emps['full_name']."</option>";
		endforeach;
		$class = "<option value=''></option>";
		foreach($org as $orgs):
			$class.="<option value='".$orgs['id']."'>".$orgs['class']."</option>";
		endforeach;
		echo json_encode(array(
				'class' => $class,
				'student' => $student,
		));
		exit;
	}
	public function getstudentAction()
	{		
		$form = $this->getRequest()->getPost();
		$classId = $form['classId'];
		$sub = $this->getDefinedTable(Academic\SubjectTable::class)->get(array('class_id'=>$classId));
		$stu = $this->getDefinedTable(Academic\StudentTable::class)->get(array('f.course'=>$classId));
		
		$subject = "<option value=''></option>";
		foreach($sub as $subs):
			$subject.="<option value='".$subs['id']."'>".$subs['subject']."</option>";
		endforeach;
		$student = "<option value=''></option>";
		foreach($stu as $stus):
			$student.="<option value='".$stus['id']."'>".$this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($stus['id'],'full_name')."</option>";
		endforeach;
		echo json_encode(array(
				'subject' => $subject,
				'student' => $student,
		));
		exit;
	}
	/**
	 *  Class action
	 */
	public function programlevelAction()
	{
		$this->init();  
		//echo "<pre>"; print_r($this->_permission);exit;
		return new ViewModel(array(
				'title'        => 'Program Level',
				'paginator'    => $this->getDefinedTable(Academic\ProgramLevelTable::class)->getAll(),
		)); 
	}
	/**
	 * Add program level action
	 */
	public function addprogramlevelAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'level' => $form['level'],
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\ProgramLevelTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Program Level successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Program Level");
			endif;
			return $this->redirect()->toRoute('masteraca',array('action' => 'programlevel'));			 
		}
		$ViewModel = new ViewModel([
			   'title'      	=> 'Add Program Level',
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** 
	 *  Edit program level Action
	 */
	public function editprogramlevelAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
				'id'=>$this->_id,
					'level' => $form['level'],
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\ProgramLevelTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Class successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Class");
			endif;
			return $this->redirect()->toRoute('masteraca',array('action' => 'programlevel'));			 
		}
		$ViewModel = new ViewModel([
			   'title'      	=> 'Edit Program Level',
			   'plevel'=>$this->getDefinedTable(Academic\ProgramLevelTable::class)->get($this->_id),
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 *  Program action
	 */
	public function programAction()
	{
		$this->init();  
		//echo "<pre>"; print_r($this->_permission);exit;
		$programlists = $this->getDefinedTable(Academic\ProgramTable::class)->getAll();
			
		
		return new ViewModel(array(
				'title'        => 'Program',
				'paginator'    => $programlists,
				'levels'        => $this->getDefinedTable(Administration\OrganizationlevelTable::class),
				'plevels'        => $this->getDefinedTable(Academic\ProgramLevelTable::class)
		)); 
	}
	/**
	 * Add program action
	 */
	public function addprogramAction()
	{
		$this->init();	
		//$id=$this->_id;
		// print_r($id);
		// exit;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'name'   =>$form['name'],
					'level' => $form['level'],
					'name_dzo'   =>$form['name_dzo'],
					'program_level' => $form['program_level'],
					'pre_result' => $form['pre_result'],
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\ProgramTable::class)->save($data);
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Program successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Program");
			endif;
			return $this->redirect()->toRoute('masteraca',array('action' => 'program'));			 
		}
		$ViewModel = new ViewModel([
			   'title'      	=> 'Create Program',
			   'levels'          => $this->getDefinedTable(Administration\OrganizationlevelTable::class)->getAll(),
			   'plevels'          => $this->getDefinedTable(Academic\ProgramLevelTable::class)->getAll(),
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** 
	 *  Edit class Action
	 */
	public function editprogramAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();	
			$data = [
				'id'		=> $this->_id, 
				'name'   =>$form['name'],
				'name_dzo'   =>$form['name_dzo'],
				'level' => $form['level'],
				'program_level' => $form['program_level'],
				'pre_result' => $form['pre_result'],
				'modified' =>$this->_modified,
			];
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Academic\ProgramTable::class)->save($data);
			if($result){
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully edited Program.");
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to edit Program.");
			}
			return $this->redirect()->toRoute('masteraca',array('action' => 'program'));			 
		}		
		$ViewModel = new ViewModel([
			'title'      	=> 'Edit Program',
			'program'        => $this->getDefinedTable(Academic\ProgramTable::class)->get($this->_id),
			'level'        =>  $this->getDefinedTable(Administration\OrganizationlevelTable::class)->getAll(),
			'plevels'          => $this->getDefinedTable(Academic\ProgramLevelTable::class)->getAll(),
		]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 *  Course action
	 */
	public function coursecatalogAction()
	{
		$this->init();  
		//echo "<pre>"; print_r($this->_permission);exit;
		$courselists = $this->getDefinedTable(Academic\CourseCatalogTable::class)->getAll();
		
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($courselists));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(10);
		$paginator->setPageRange(8);
		return new ViewModel(array(
				'title'        => 'Course Catalog',
				'paginator'    => $paginator,
				'page'         => $page,
				'levels'       =>$this->getDefinedTable(Academic\ProgramTable::class),
		)); 
	}
	/**
	 * Add Course action
	 */
	public function addcoursecatalogAction()
	{
		$this->init();	
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'name'   =>$form['name'],
					'name_dzo'   =>$form['name_dzo'],
					'code'   =>$form['code'],
					'level' => $form['level'],
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\CourseCatalogTable::class)->save($data);	
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Course successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Course");
			endif;
			return $this->redirect()->toRoute('masteraca',array('action' => 'coursecatalog'));			 
		}
		$ViewModel = new ViewModel([
			   'title' 	=> 'Create Course',
			   'class'  =>  $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),    
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** 
	 *  Edit class Action
	 */
	public function editcoursecatalogAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();	
			$data = [
				'id'		=> $this->_id, 
				'name' => $form['name'],
				'code' => $form['code'],
				'level' => $form['level'],
				'name_dzo'   =>$form['name_dzo'],
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			];
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Academic\CourseCatalogTable::class)->save($data);
			if($result){
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully edited course.");
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to edit course.");
			}
			return $this->redirect()->toRoute('masteraca',array('action' => 'coursecatalog'));			 
		}		
		$ViewModel = new ViewModel([
			   'title'      	=> 'Edit Course',
			   'courses'        => $this->getDefinedTable(Academic\CourseCatalogTable::class)->get($this->_id),
				'level'         =>$this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 *  Subject action
	 */
	public function subjectAction()
	{
		$this->init();
		$class_id = $this->getDefinedTable(Academic\ProgramTable::class)->get($this->_id);
		foreach($class_id as $class_ids);
		// print_r($class_ids);
		// exit;
		$subjectlists = $this->getDefinedTable(Academic\SubjectTable::class)->get(array('program'=>$class_ids['id']));
		
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($subjectlists));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(10);
		$paginator->setPageRange(8);
		return new ViewModel(array(
				'title'        => 'Subjects',
				'paginator'    => $paginator,
				'page'         => $page,
				'program' =>$this->getDefinedTable(Academic\ProgramTable::class),
				'subjectObj' =>$this->getDefinedTable(Academic\CourseCatalogTable::class),
				'program_id' => $this->getDefinedTable(Academic\ProgramTable::class)->get($this->_id),
       ));	
	}
	/**
	 * Add Subject action
	 */
	public function addsubjectAction()
	{
		$this->init();	
		$cls=$this->getDefinedTable(Academic\ProgramTable::class)->get($this->_id);
		foreach($cls as $row);
		//print_r($cls);exit();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$data = array(	
					'program' => $row['id'],
					'subject' => $form['subject'],
					'author' =>$this->_author, 
					'created' =>$this->_created,
					'modified' =>$this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Academic\SubjectTable::class)->save($data);
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ New Subject successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add new Subject");
			endif;
			// $class_id = $this->getDefinedTable(Academic\ClassTable::class)->get($this->_id);
			// foreach($class_id as $cls);
			return $this->redirect()->toRoute('masteraca',array('action' => 'subject','id'=>$row['id']));			 
		}
		$ViewModel = new ViewModel([
			   'title'      	=> 'Add Subject',
			   'program' 	=> $this->getDefinedTable(Academic\ProgramTable::class)->get($this->_id),
			   'clsobject'=> $this->getDefinedTable(Academic\ProgramTable::class),
			   'subject'=>$this->getDefinedTable(Academic\SubjectTable::class),
			   'course'=>$this->getDefinedTable(Academic\CourseCatalogTable::class)->get(array('level'=>array('-1',$row['id']))),
		]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/** 
	 *  Edit Subject Action
	 */
	public function editsubjectAction()
	{
		$this->init();
		$page = $this->_id;
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();	
			$data = [
				'id'	  => $this->_id, 
				'subject' => $form['subject'],
				//'standard' => $form['standard'],
				'author' =>$this->_author,
				'created' =>$this->_created,
				'modified' =>$this->_modified,
			];
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Academic\SubjectTable::class)->save($data);
			if($result){
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully edited subject.");
			}else {
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to edit subject.");
			}
			 $class_id = $this->getDefinedTable(Academic\SubjectTable::class)->get($this->_id);
			foreach($class_id as $cls);
			return $this->redirect()->toRoute('masteraca/paginator', array('action' => 'subject', 'page'=>$this->_id, 'id'=>$cls['standard']));
			//return $this->redirect()->toRoute('masteraca',array('action' => 'subject','id'=>$cls['standard']));
		}		
		$ViewModel = new ViewModel([
			   'title'      	=> 'Edit Subject',
			   'subject'       => $this->getDefinedTable(Academic\SubjectTable::class)->get($this->_id),
			   'class'        => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			  'course'=>$this->getDefinedTable(Academic\CourseCatalogTable::class)->get(array('level'=>array('-1',$this->_id))),
		]);		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
}
?>
