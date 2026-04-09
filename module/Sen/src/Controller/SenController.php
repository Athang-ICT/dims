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
use Hr\Model As Hr;
class senController extends AbstractActionController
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
	 *  SEN action
	 */
	public function senAction()
	{
		$this->init();	
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
		$source_locs=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author ,'location');
		if($this->getRequest()->isPost())
			{
				$form     = $this->getRequest()->getPost();
				$dratshang = isset($form['dratshang']) ? $form['dratshang'] :  $source_locs;
			}else{
				$dratshang =  $source_locs;
			}
		
			$data = array(
				'dratshang' => $dratshang,
			);
		
			$allRecords = $this->getDefinedTable(Sen\SenDetailTable::class)->getByDratshang($data);
		// Filter to get unique monk_id records (only first occurrence of each monk)
		$uniqueMonks = [];
		$seenMonkIds = [];
		
		foreach ($allRecords as $record) {
			$monkId = $record['monk_id'];
			if (!in_array($monkId, $seenMonkIds)) {
				$seenMonkIds[] = $monkId;
				$uniqueMonks[] = $record;
			}
		}
		
		return new ViewModel(array(
			'title' => 'Question',
			'sendetail' => $uniqueMonks, // Pass only unique monks
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'cidObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'admin_location' => $admin_loc_array,
			'source_locs'=> $source_locs,
			'role'=>$this->_highest_role ,
			'data'=>$data,
		));
	}
	/**
	*	Add new Sen action
	**/
	public function addsenAction()
	{
		$this->init();
		$admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'admin_location');
		$admin_loc_array = explode(',',$admin_locs);
		$source_locs=$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author ,'location');

		// ------------------ Handle POST submission ------------------
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			
			// Get dratshang and monk from form
			$dratshang_id = $form['dratshang'];
			$monk_id = $form['full_name'];
			
			// Get all responses (array of question_id => response)
			$responses = isset($form['response']) ? $form['response'] : [];
			
			// Save each question-response pair
			$savedCount = 0;
			foreach ($responses as $question_id => $response_value) {
				$data = [
					'question' => $question_id,
					'response' => $response_value,
					'dratshang' => $dratshang_id,
					'monk_id' => $monk_id,
					'author' => $this->_author,
					'created' => $this->_created,
					'modified' => $this->_modified,
				];
				$data = $this->_safedataObj->rteSafe($data);
				// Save to database
				$result = $this->getDefinedTable(Sen\SenDetailTable::class)->save($data);
				if ($result > 0) {
					$savedCount++;
				}
			}

			if ($savedCount > 0):
				$this->flashMessenger()->addMessage("success^ {$savedCount} Question(s) successfully added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add questions");
			endif;

			// Redirect after submission
			return $this->redirect()->toRoute('sen', ['action' => 'view','id' => $monk_id]);
		}

		// ------------------ Prepare ViewModel ------------------
		return new ViewModel(array(
			'title' => 'Add Sen',
			'dratshangs' => $this->getDefinedTable(Administration\LocationTable::class)->getAll(),
			'questions' => $this->getDefinedTable(Sen\QuestionTable::class)->getAll(),
			'responses' => $this->getDefinedTable(Sen\ResponseTable::class)->getAll(),
			'locationObj'   => $this->getDefinedTable(Administration\LocationTable::class),
			'admin_location' => $admin_loc_array,
			'source_locs'=>$source_locs,
			// 'name' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($data),
		
		));

	}

	//get names of student of that particular dratshang 
	public function getnameAction()
	{		
		$form = $this->getRequest()->getPost();
		$empId = $form['empId'];
		
		// Get all monks for this dratshang with position_title 14 and sen 'yes'
		$block = $this->getDefinedTable(Hr\EmployeeTable::class)->get([
			'location'        => $empId,
			'position_title'  => 81,
			'sen' => 1,
		]);
		//For hinding monks who have already created sen in dropdown
		// Get all monk IDs that already have sen records for this dratshang
		$existingSenMonks = $this->getDefinedTable(Sen\SenDetailTable::class)->get([
			'dratshang' => $empId,
		]);
		
		// crate an array to store the existing monk_id
		$existingMonkIds = [];
		foreach($existingSenMonks as $existingSen):
			$existingMonkIds[] = $existingSen['monk_id'];
		endforeach;
		
		//  dropdown with filtered monks (hide those with existing sen records)
		$full_name = "<option value=''>Select Student</option>";
		foreach($block as $blocks):
			// Hide monks that already have sen records
			if(!in_array($blocks['id'], $existingMonkIds)):
				$full_name .="<option value='".$blocks['id']."'>".$blocks['full_name']."</option>";
			endif;
		endforeach;
		
		echo json_encode(array(
			'full_name' => $full_name,
		));
		exit;
	}

	/**
	 * sen view action 
	 */
	public function viewAction()
	{
		$this->init();
		$monk_id = $this->_id;
		return new ViewModel([
			'title'     => 'View',
			'monk_id'   => $monk_id,
			'resultSet' => $this->getDefinedTable(Sen\SenDetailTable::class) ->getAll($monk_id),
			'quesObj' => $this->getDefinedTable(Sen\QuestionTable::class),
			'resObj' => $this->getDefinedTable(Sen\ResponseTable::class),
			'monkObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
		]);
	}
	/**
	 * EDIT SEN action
	 **/ 
	public function editsenAction()
	{
		$this->init();
		$monk_id =$this->_id; 
		
		if ($this->getRequest()->isPost()) {
  	    $form = $this->getRequest()->getPost();
        $question = $form['question']; // array of question_id => [id, response]
		$response = $form['response'];
		$id=$form['id'];
		$orgainization=$this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($monk_id,'location');
		//print_r($id);exit;
		if(!empty($id)){
			for($i=0;$i<sizeof($id);$i++){
				$saveData = [
					'id'       => $id[$i],   // existing row id
					'question' => $question[$i],
					'response' => $response[$i+1],
					'modified' => $this->_modified,
				];
				$this->getDefinedTable(Sen\SenDetailTable::class)->save($saveData);
			}
			if(sizeof($id)<sizeof($question)){
				for($i=sizeof($id);$i<sizeof($question);$i++){
					$saveData = [
						'question' => $question[$i],
						'response' => $response[$i+1],
						'monk_id'=>$monk_id,
						'dratshang'=>$orgainization,
						'author' => $this->_author,
						'created' => $this->_created,
						'modified' => $this->_modified,
					];
					$this->getDefinedTable(Sen\SenDetailTable::class)->save($saveData);
				}
			}
		}
		else{
			for($i=$sizeof($id);$i<sizeof($question);$i++){
			$saveData = [
				'question' => $question[$i],
				'response' => $response[$i+1],
				'monk_id'=>$monk_id,
				'dratshang'=>$orgainization,
				'author' => $this->_author,
				'created' => $this->_created,
                'modified' => $this->_modified,

			];
			$this->getDefinedTable(Sen\SenDetailTable::class)->save($saveData);}
		}//exit;

		$this->flashMessenger()->addMessage("success^ Responses successfully updated");
		return $this->redirect()->toRoute('sen', [ 'action' => 'view','id' => $monk_id]);
	}
	$ViewModel = new ViewModel(array(
		'title' => ' Question',
		'monk_id'   => $monk_id,
		'quesObj' =>$this->getDefinedTable(Sen\QuestionTable::class),
		'resObj' =>$this->getDefinedTable(Sen\ResponseTable::class),
		'resultSet' => $this->getDefinedTable(Sen\SenDetailTable::class),
		'responses' => $this->getDefinedTable(Sen\ResponseTable::class)->getAll(),
		'monkObj' => $this->getDefinedTable(Hr\EmployeeTable::class),

	));		 
	$ViewModel->setTerminal(false);
	return $ViewModel;	
	}
}
?>
