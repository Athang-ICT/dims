<?php
namespace Hr\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Db\Sql\Where;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Administration\Model As Administration;
use Hr\Model As Hr;
use Academic\Model As Academic;
class EmployeeController extends AbstractActionController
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
     protected $_maxSize;     // max upload size
     protected $_fileExts;    // allowed file extensions
	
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
		$this->_modified = date('Y-m-d H:i:s');		
		$fileManagerConfig = (isset($this->_config['file_manager']) && is_array($this->_config['file_manager']))
			? $this->_config['file_manager']
			: array();
		$fileManagerDir = (isset($fileManagerConfig['dir']) && is_string($fileManagerConfig['dir']) && $fileManagerConfig['dir'] !== '')
			? $fileManagerConfig['dir']
			: 'data/uploads';
		$this->_maxSize = isset($fileManagerConfig['maxSize']) ? (int) $fileManagerConfig['maxSize'] : 30000000;
		$this->_fileExts = (isset($fileManagerConfig['file_types']) && is_array($fileManagerConfig['file_types']))
			? $fileManagerConfig['file_types']
			: array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx', 'xlsx', 'tif', 'xml', 'raw', 'see', 'fld', 'dwg');
		if (!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777, true);
		}
		$resolvedDir = realpath($fileManagerDir);
		$this->_dir = ($resolvedDir !== false) ? $resolvedDir : $fileManagerDir;
		$this->_safedataObj = $this->safedata();
		$this->_password = $this->password();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
		
		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
	}

	private function getCsrfToken()
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			@session_start();
		}
		if (empty($_SESSION['employee_csrf_token'])) {
			$_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['employee_csrf_token'];
	}

	private function isValidCsrfToken($token)
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			@session_start();
		}
		if (empty($_SESSION['employee_csrf_token']) || !is_string($token) || $token === '') {
			return false;
		}
		return hash_equals($_SESSION['employee_csrf_token'], $token);
	}

	private function validateCsrfOrRedirect(array $form, array $routeParams)
	{
		$token = isset($form['csrf_token']) ? $form['csrf_token'] : '';
		if (!$this->isValidCsrfToken($token)) {
			$this->flashMessenger()->addMessage('error^ Invalid or expired form token. Please try again.');
			return $this->redirect()->toRoute('employee', $routeParams);
		}
		return null;
	}
	
	/** funtion to get employee list 
	 * base on authority
	 */
	public function getEmployee($emp_status)
	{		
		//$emp_id = $this->_user->employee;
	        $this->init();	 
		//$locations = explode(',',$this->_user->admin_location);
                $admin_locs = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
                $admin_loc_array = explode(',',$admin_locs);
		//$employeelist = $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee($admin_loc_array ,$emp_status);//$emp_id, 
		$employeelist = $this->getDefinedTable(Hr\EmployeeTable::class)->getAll();//$emp_id, 
		return $employeelist;
	} 
	
	/**
	 *  index action
	 */
		public function indexAction()
	{
		$this->init();
		$isPost = $this->getRequest()->isPost();
		$form = $isPost ? $this->getRequest()->getPost() : array();
		$selected_status = ($isPost && isset($form['emp_status']) && $form['emp_status'] !== '') ? $form['emp_status'] : '1';
		$location = ($isPost && isset($form['location']) && $form['location'] !== '') ? $form['location'] : '-1';

		$locationPermit = isset($this->_permission['location_permit']) ? $this->_permission['location_permit'] : '-1';
		$locationPermitIds = array();
		if(is_array($locationPermit)):
			foreach($locationPermit as $permitLocation):
				$permitLocation = (string)$permitLocation;
				if($permitLocation !== '' && $permitLocation !== '-1'):
					$locationPermitIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(is_string($locationPermit) && $locationPermit !== '' && $locationPermit !== '-1'):
			$rawPermitIds = explode(',', $locationPermit);
			foreach($rawPermitIds as $permitLocation):
				$permitLocation = trim((string)$permitLocation);
				if($permitLocation !== '' && $permitLocation !== '-1'):
					$locationPermitIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(is_numeric($locationPermit) && (string)$locationPermit !== '-1'):
			$locationPermitIds[] = (string)$locationPermit;
			$locationPermitIds = array_values(array_unique($locationPermitIds));
		endif;
		$locationPermitIds = array_values(array_unique($locationPermitIds));

		$employeeWhere = NULL;
		$location = (string)$location;
		if(sizeof($locationPermitIds)>0):
			$locationlist = $this->getDefinedTable(Administration\LocationTable::class)->get(array('id' => $locationPermitIds));

			if($location !== '-1' && !in_array($location, $locationPermitIds, true)):
				$location = '-1';
			endif;

			if($location === '-1'):
				$employeeWhere = new Where();
				$employeeWhere->in('location', $locationPermitIds);
			endif;
		else:
			$locationlist = $this->getDefinedTable(Administration\LocationTable::class)->getAll();
		endif;

		$data = array(
			'status'   => $selected_status,
			'location' => $location,
		);
		//if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		return new ViewModel(array(
			'title' => 'Employee',
			'locationlist'=>$locationlist,
			'employeelist' => $this->getDefinedTable(Hr\EmployeeTable::class)->getData($data, $employeeWhere),
			'data' => $data,	
			'employee_status' => $this->getDefinedTable(Hr\EmployeeStatusTable::class)->getAll(),
			'positionobj' => $this->getDefinedTable(Hr\PositiontitleTable::class),
			'category' => $this->getDefinedTable(Hr\EmployeeTypeTable::class),
			'statusobj'    =>$this->getDefinedTable(Hr\EmployeeStatusTable::class),
			'locationObj'    =>$this->getDefinedTable(Administration\LocationTable::class),
        ));	
	}
	public function addemployeeAction()
{
    $this->init();

		$locationPermit = isset($this->_permission['location_permit']) ? $this->_permission['location_permit'] : '-1';
		$locationPermitIds = array();
		if(is_array($locationPermit)):
			foreach($locationPermit as $permitLocation):
				$permitLocation = trim((string)$permitLocation);
				if($permitLocation !== '' && $permitLocation !== '-1'):
					$locationPermitIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(is_string($locationPermit) && $locationPermit !== '' && $locationPermit !== '-1'):
			$rawPermitIds = explode(',', $locationPermit);
			foreach($rawPermitIds as $permitLocation):
				$permitLocation = trim((string)$permitLocation);
				if($permitLocation !== '' && $permitLocation !== '-1'):
					$locationPermitIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(is_numeric($locationPermit) && (string)$locationPermit !== '-1'):
			$locationPermitIds[] = (string)$locationPermit;
		endif;
		$locationPermitIds = array_values(array_unique($locationPermitIds));
		$permittedLocations = (sizeof($locationPermitIds) > 0)
			? $this->getDefinedTable(Administration\LocationTable::class)->get(array('id' => $locationPermitIds))
			: $this->getDefinedTable(Administration\LocationTable::class)->getAll();
		$selectedLocation = (sizeof($locationPermitIds) > 0) ? (string)$locationPermitIds[0] : '';

		$viewData = array(
			'title' 			=> 'Add Employee',
			'departments' 		=> $this->getDefinedTable(Administration\DepartmentTable::class)->getAll(),
			'gewogs' 			=> $this->getDefinedTable(Administration\BlockTable::class)->getAll(),
			'location' 			=> $permittedLocations,
			'dzongkhags' 		=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'villages'			=> $this->getDefinedTable(Administration\VillageTable::class)->getAll(),
			'appoint' 			=> $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getAll(),
			'employees' 		=> $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'activities' 		=> $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'emptypes' 			=> $this->getDefinedTable(Hr\EmployeeTypeTable::class)->getAll(),
			'increment_types' 	=> $this->getDefinedTable(Hr\IncrementTypeTable::class)->getAll(),
			'postlevels' 		=> $this->getDefinedTable(Hr\PositionlevelTable::class)->getAll(),
			'position' 			=> $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
			'bank' 				=> $this->getDefinedTable(Administration\BankTable::class)->getAll(),
			'nationality' 		=> $this->getDefinedTable(Administration\CountryTable::class)->getAll(),
			'program' 			=> $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			'selected_location'=> $selectedLocation,
			'csrf_token' 		=> $this->getCsrfToken(),
		);

    if ($this->getRequest()->isPost()) {
		$postData = $this->getRequest()->getPost()->toArray();
		$csrfRedirect = $this->validateCsrfOrRedirect($postData, array('action' => 'addemployee'));
		if ($csrfRedirect) {
			return $csrfRedirect;
		}

        // ------------------ POST + FILE DATA ------------------
        $data = array_merge_recursive(
            $postData,
            $this->getRequest()->getFiles()->toArray()
        );
		$selectedLocation = isset($data['location']) ? trim((string)$data['location']) : '';
		if($selectedLocation === '' || $selectedLocation === '-1' || $selectedLocation === '0'):
			$this->flashMessenger()->addMessage('Failed^ Registration Institute is mandatory.');
			return new ViewModel($viewData);
		endif;
		if(sizeof($locationPermitIds) > 0 && !in_array($selectedLocation, $locationPermitIds, true)):
			$this->flashMessenger()->addMessage('Failed^ Selected Registration Institute is not in your permitted location list.');
			return new ViewModel($viewData);
		endif;
		$data['location'] = $selectedLocation;
		$viewData['selected_location'] = $selectedLocation;
		$registration_date = (!empty($data['office_order_date'])) ? $data['office_order_date'] : date('Y-m-d');
		$location_prefix = $this->getDefinedTable(Administration\LocationTable::class)->getcolumn($data['location'],'location_code');
	    $date = date('y',strtotime($registration_date));
		$tmpid = $date.$location_prefix;
			$results = $this->getDefinedTable(Hr\EmployeeTable::class)->getSerial($tmpid);
			$pltp_no_list = array();
			foreach($results as $result):
				array_push($pltp_no_list, substr($result['emp_id'], -5));
			endforeach;
			$next_serial = max($pltp_no_list) + 1; 
				//echo '<pre>';print_r($pltp_no_list);exit;
			switch(strlen($next_serial)){
				case 1: $next_dc_serial = "0000".$next_serial; break;
				case 2: $next_dc_serial = "000".$next_serial;  break;
				case 3: $next_dc_serial = "00".$next_serial;   break;
				case 4: $next_dc_serial = "0".$next_serial;    break;
				default: $next_dc_serial = $next_serial;       break;
			}	
			$emp_id = $tmpid.$next_dc_serial;
			if($data['tsenzin_no']==null):
			$tsenzinno=0;
			else:
			$tsenzinno=$data['tsenzin_no'];
			endif;
			if($data['cid_av']==0){
				$count=$this->getDefinedTable(Hr\EmployeeTable::class)->get(array('cid_av'=>0));	
				if(sizeof($count)<1){
					$cid="10000000001";
				}
				else{
					$maxcid=$this->getDefinedTable(Hr\EmployeeTable::class)->getMaxCid(array('cid_av'=>0));
					$cid=$maxcid+1;
					
				}
			}
			else{
				$cid=$data['cid'];
			}	//print_r($cid);exit;
			$data1=array(
				'emp_id'			=> $emp_id,
				'cid_av' 			=> $data['cid_av'],
				'cid' 				=> $cid,
				'full_name' 		=> strtoupper($data['full_name']),
				'full_name_dzo' 	=> $data['full_name_dzo'],
				'dob' 				=> $data['dob'],
				'gender' 			=> $data['gender'],
				'height' 			=> $data['height'],
				'blood_group' 		=> $data['blood_group'],
				'class' 			=> $data['class'],
				'nationality' 		=> strtoupper($data['nationality']),
				'sen'		        => $data['sen'],
				'location' 			=> $data['location'],
				'tsenzin'			=> $data['tsenzin'],
				'tsenzin_no'		=> $tsenzinno,
				'dharma_name' 		=> $data['dharma_name'],				
				'tsenzin_location'  => isset($data['dratshang']) && !empty($data['dratshang']) ? $data['dratshang'] : null,
				'tsenzin_year'      => $data['tsenzin_year'],
				'email' 			=> $data['email'],
				'mobile' 			=> $data['mobile'],
				'dzongkhag' 		=> $data['dzongkhag'],
				'gewog' 			=> $data['gewog'],
				'village' 			=> $data['village'],
				'house_no' 			=> $data['house_no'],
				'thram_no' 			=> $data['thram_no'],
				'department' 		=> $data['department'],
				'activity' 			=> $data['activity'],
				'position_title' 	=> $data['position_title'],
				'office_order_date' => $registration_date,
				'status' 			=> $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getColumn($data['appointment'],'status'),
				'type' 				=> $data['type'],
				'author' 			=> $this->_author,
				'created' 			=> $this->_created,
				'modified' 			=> $this->_modified,

				);
				//echo'<pre>';print_r($data1);exit;
			// Ensure tsenzin_year is null if empty string
			if (isset($data1['tsenzin_year']) && $data1['tsenzin_year'] === '') {
				$data1['tsenzin_year'] = null;
			}
			$data1 = $this->_safedataObj->rteSafe($data1);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Hr\EmployeeTable::class)->save($data1);
			if($result > 0):
				$data2 = array(
					'employee' 				=> $result,
					'employee_type' 		=> $data['type'],
					'activity' 				=> $data['activity'],
					'department' 			=> $data['department'],
					'location' 				=> $data['location'],
					'position_title' 		=> $data['position_title'],
					'type_of_appointment' 	=> $data['appointment'],				
					'office_order_date' 	=> (!empty($data['office_order_date'])) ? $data['office_order_date'] : $registration_date,
					'office_order_no' 	    => $data['office_order_no'],
					'start_date' 			=> $registration_date,
					'author' 				=> $this->_author,
					'created' 				=> $this->_created,
					'modified' 				=> $this->_modified					
				);
				//echo'<pre>';print_r($data1);exit;
				$data2 = $this->_safedataObj->rteSafe($data2);
				$result2 = $this->getDefinedTable(Hr\EmpHistoryTable::class)->save($data2);
				if($result2 > 0):
					$this->_connection->commit(); // commit transaction on success
					$this->flashMessenger()->addMessage("success^ New employee(EID: ".$emp_id.") successfully Added");
					return $this->redirect()->toRoute('employee', array('action' => 'view', 'id' => $result));
				else:
					$this->_connection->rollback(); // rollback transaction over failure
					//remove uploaded user photo 
					if ( $handle = @opendir($directory) ):
						if( !@is_dir($directory . $fileName) ):
						@unlink($directory . $fileName);
						endif;
					endif;					
					@closedir($handle);
					$this->flashMessenger()->addMessage('Failed^ Failed to add new employee'); 
				endif;
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage('Failed^ Failed to add new employee'); 
			endif; 
		}	
		return new ViewModel($viewData);   	
	
}
	public function getptitlepscaleAction()
	{
		//$this->init();
		$form = $this->getRequest()->getpost();
		$plevelID = $form['payscale_id'];

		$min = $this->getDefinedTable(Hr\PositionlevelTable::class)->getColumn($plevelID, 'min_pay');
		$incre = $this->getDefinedTable(Hr\PositionlevelTable::class)->getColumn($plevelID, 'increment');
		$max = $this->getDefinedTable(Hr\PositionlevelTable::class)->getColumn($plevelID, 'max_pay');
		$pay_scale = $min . "-" . $incre . "-" . $max;

		$position_titles = $this->getDefinedTable(Hr\PositiontitleTable::class)->get(array('position_level' => $plevelID));

		$pos_title = "<option value=''></option>";
		foreach ($position_titles as $position_title):
			$pos_title .= "<option value='" . $position_title['id'] . "'>" . $position_title['position_title'] . "</option>";
		endforeach;

		echo json_encode(array(
			'pay_scale' => $pay_scale,
			'pt' => $pos_title,
		));
		exit;
	}
	/**
	 *View Employee action
	 **/
	public function viewAction()
	{
		$this->init();
		$photo = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($this->_id, 'photo');
		if ($photo != ""):
			$profileDirectory = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR;
			$filename = $profileDirectory . $photo;
			$empimg = null;
			if (file_exists($filename)) {
				$handle = fopen($filename, "rb");
				$empimg = fread($handle, filesize($filename));
				fclose($handle);
			}
		endif;
		$location = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn(array('employee' => $this->_id), 'location');
		$region = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($location, 'region');
		return new ViewModel(array(
			'title' => 'view',
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'category' => $this->getDefinedTable(Hr\EmployeeTypeTable::class),
			'emphistory' => $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('start_date', array('employee' => $this->_id)),
			'qualification' => $this->getDefinedTable(Hr\QualificationTable::class),
			'trainings' => $this->getDefinedTable(Hr\TrainingTable::class)->get($this->_id),
			'family' => $this->getDefinedTable(Hr\FamilyTable::class)->get(array('employee' => $this->_id)),
			'award' => $this->getDefinedTable(Hr\AwardTable::class)->get(array('employee' => $this->_id)),
			//'empimg'  	=> $empimg,
			'emptypes' => $this->getDefinedTable(Hr\EmployeeTypeTable::class)->getAll(),
			'status' => $this->getDefinedTable(Hr\EmployeeStatusTable::class),
			//'basicPAY'	  => $basicPAY,TEMPORARY
			'q_levelsObj' => $this->getDefinedTable(Hr\QualificationLevelTable::class),
			'dzongkhag' => $this->getDefinedTable(Administration\DistrictTable::class),
			'gewog' => $this->getDefinedTable(Administration\BlockTable::class),
			'village' => $this->getDefinedTable(Administration\VillageTable::class),
			'position' => $this->getDefinedTable(Hr\PositiontitleTable::class),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
		));
	}
	/**
	 *edit Employee action
	 **/
	public function editemployeeAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'editemployee', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			/** Bank account and Cash **/
			if ($form['cash'] == 1) {
				$bank_account_no = '0';
				$bank_address = '';
			} else {
				$bank_account_no = $form['bank_account_no'];
				$bank_address = $form['bank_address'];
			}

			if (isset($form['tsenzin_no']) && $form['tsenzin_no'] != null):
				$tsenzinno = $form['tsenzin_no'];
			elseif (isset($form['tsenzin_year']) && $form['tsenzin_year'] != null):
				$tsenzinno = $form['tsenzin_year'];
			else:
				$tsenzinno = 0;
			endif;

			$location = (!empty($form['location'])) ? $form['location'] : (isset($form['r_location']) ? $form['r_location'] : 0);
			$sen = (isset($form['sen']) && ($form['sen'] === 'yes' || $form['sen'] === '1' || $form['sen'] === 1)) ? 1 : 0;
			$his_id = isset($form['his_id']) ? $form['his_id'] : 0;
			$history_start_date = (!empty($form['start_date']))
				? $form['start_date']
				: ($his_id ? $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn($his_id, 'start_date') : date('Y-m-d'));

			// === FIX FOR POSITION 14 ===
			// Check if position_title is 14 (student/student position)
			$position_title = isset($form['position_title']) ? $form['position_title'] : 0;

			// Set appointment value - for position 14, use a default or the submitted value
			$appointment = isset($form['appointment']) && $form['appointment'] != '' ? $form['appointment'] : 0;

			// Get status based on appointment
			if ($position_title == 14 && $appointment == 0) {
				// For student position with no appointment, set a default status
				$status = 1; // Active status or whatever default you need
			} else {
				$status = $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getColumn($appointment, 'status');
			}
			// Set type value
			$type = isset($form['type']) && $form['type'] != '' ? $form['type'] : 0;
			// Set office order date
			$office_order_date = isset($form['office_order_date']) && $form['office_order_date'] != ''
				? $form['office_order_date']
				: date('Y-m-d');
			// Set office order no
			$office_order_no = isset($form['office_order_no']) && $form['office_order_no'] != ''
				? $form['office_order_no']
				: ($position_title == 14 ? 'STUDENT' : '');
			$data = array(
				'id' => $this->_id,
				'cid' => $form['cid'],
				'full_name' => strtoupper($form['full_name']),
				'full_name_dzo' => $form['full_name_dzo'],
				'dob' => $form['dob'],
				'gender' => $form['gender'],
				'cid_av' => $form['cid_av'],
				'height' => $form['height'],
				'blood_group' => $form['blood_group'],
				'class' => $form['class'],
				'nationality' => strtoupper($form['nationality']),
				'sen' => $sen,
				'location' => $location,
				'tsenzin' => $form['tsenzin'],
				'tsenzin_no' => $tsenzinno,
				'dharma_name' => $form['dharma_name'],
				'tsenzin_location'  => isset($data['dratshang']) && !empty($data['dratshang']) ? $data['dratshang'] : null,
				'tsenzin_year' => $form['tsenzin_year'],
				'email' => $form['email'],
				'mobile' => $form['mobile'],
				'dzongkhag' => $form['dzongkhag'],
				'gewog' => $form['gewog'],
				'village' => $form['village'],
				'house_no' => $form['house_no'],
				'thram_no' => $form['thram_no'],
				'department' => $form['department'],
				'activity' => $form['activity'],
				'type' => $type,
				'position_title' => $position_title,
				'office_order_date' => $office_order_date,
				'office_order_no' => $office_order_no,
				'status' => $status,
				'author' => $this->_author,
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			try {
				$result = $this->getDefinedTable(Hr\EmployeeTable::class)->save($data);
				if ($result > 0):
					$data1 = array(
						'id' => $his_id,
						'employee' => $this->_id,
						'employee_type' => $type,
						'activity' => $form['activity'],
						'department' => $form['department'],
						'location' => $location,
						'position_title' => $position_title,
						'type_of_appointment' => $form['appointment'], 
						'start_date' => $history_start_date,
						'office_order_date' => $office_order_date,
						'office_order_no' => $office_order_no,
						//'apt_type_id' => $appointment, // Assuming this is the field name in EmpHistoryTable
						'author' => $this->_author,
						'modified' => $this->_modified,
					);
					$data1 = $this->_safedataObj->rteSafe($data1);
					$result1 = $this->getDefinedTable(Hr\EmpHistoryTable::class)->save($data1);
					if ($result1 > 0):
						$this->_connection->commit(); // commit transaction on success
						$this->flashMessenger()->addMessage("success^ Employee details successfully Updated");
						return $this->redirect()->toRoute('employee', array('action' => 'view', 'id' => $this->_id));
					else:
						$this->_connection->rollback(); // rollback transaction over failure
						$this->flashMessenger()->addMessage("error^ Failed to update employee history");
					endif;
				else:
					$this->_connection->rollback(); // rollback transaction over failure
					$this->flashMessenger()->addMessage("error^ Failed to update employee detail");
				endif;
			} catch (Exception $e) {
				$this->_connection->rollback();
				error_log("Error updating employee: " . $e->getMessage());
				$this->flashMessenger()->addMessage("error^ Database error: " . $e->getMessage());
			}

			return $this->redirect()->toRoute('employee', array('action' => 'view', 'id' => $this->_id));
		}
		
		return new ViewModel(array(
			'title' => 'Edit Employee',
			'departments' => $this->getDefinedTable(Administration\DepartmentTable::class)->getAll(),
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'position_titleObj' => $this->getDefinedTable(Hr\PositiontitleTable::class),
			'regions' => $this->_permissionObj->getregion(),
			'permissionObj' => $this->_permissionObj,
			'latest_info' => $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('start_date', array('eh.employee' => $this->_id)),
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'activities' => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'emptypes' => $this->getDefinedTable(Hr\EmployeeTypeTable::class)->getAll(),
			'appoint' => $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getAll(),
			'increment_types' => $this->getDefinedTable(Hr\IncrementTypeTable::class)->getAll(),
			'bank' => $this->getDefinedTable(Administration\BankTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'region' => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'gewogs' => $this->getDefinedTable(Administration\BlockTable::class)->getAll(),
			'dzongkhags' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'villages' => $this->getDefinedTable(Administration\VillageTable::class)->getAll(),
			'program' => $this->getDefinedTable(Academic\ProgramTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
	}
	/**
	 *  changephoto Action --to Change user photo
	 **/
	public function changephotoAction()
	{
		$this->init();
		if (!isset($this->_id)):
			return $this->redirect()->toRoute('employee');
		else:
			$request = $this->getRequest();
			if ($request->isPost()):
				$csrfRedirect = $this->validateCsrfOrRedirect($request->getPost()->toArray(), array('action' => 'changephoto', 'id' => $this->_id));
				if ($csrfRedirect) {
					return $csrfRedirect;
				}
				$fileName = null;
				$directory = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR;
				if (!is_dir($directory)) {
					@mkdir($directory, 0777, true);
				}
				if (!$this->flashMessenger()->hasCurrentMessages()):
					$file = $request->getFiles('imageupload');
					$allFiles = $request->getFiles()->toArray();
					if ((!is_array($file) || empty($file)) && isset($allFiles['imageupload']) && is_array($allFiles['imageupload'])) {
						$file = $allFiles['imageupload'];
					}
					if ((!is_array($file) || empty($file)) && is_array($allFiles)) {
						foreach ($allFiles as $candidate) {
							if (is_array($candidate) && !empty($candidate['name']) && isset($candidate['tmp_name'])) {
								$file = $candidate;
								break;
							}
						}
					}
					if (!is_array($file) || empty($file['name']) || (isset($file['error']) && (int)$file['error'] === UPLOAD_ERR_NO_FILE)):
						$this->flashMessenger()->addMessage('error^ Please choose an image to upload.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;

					if ((int)$file['error'] !== UPLOAD_ERR_OK):
						$this->flashMessenger()->addMessage('error^ File uploading failed (Error code: ' . (int)$file['error'] . ').');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;

					if (!isset($file['size']) || (int)$file['size'] <= 0):
						$this->flashMessenger()->addMessage('error^ Invalid uploaded file size.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;
					if ((int)$file['size'] > 2097152):
						$this->flashMessenger()->addMessage('error^ File size too large. Maximum allowed is 2MB.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;

					$path = pathinfo($file['name']);
					$extension = isset($path['extension']) ? strtolower($path['extension']) : '';
					if (!in_array($extension, array('jpg', 'jpeg', 'png', 'gif'))):
						$this->flashMessenger()->addMessage('error^ Invalid image file type.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;
					if (!is_dir($directory) || !is_writable($directory)):
						$this->flashMessenger()->addMessage('error^ Upload directory is not writable: ' . $directory);
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;

					$a = rand(0, 10);
					$b = chr(rand(97, 122));
					$c = chr(rand(97, 122));
					$d = rand(0, 11000);
					$fileName = md5($file['name'] . $a . $b . $c . $d) . '.' . $extension;
					$img = $file['tmp_name'];
					$destination = $directory . $fileName;
					if (!is_uploaded_file($img)):
						$this->flashMessenger()->addMessage('error^ Invalid uploaded file.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;
					$imgWidth = 192;
					$imgHeight = 192;
					$im = function_exists('imagecreatetruecolor') ? imagecreatetruecolor($imgWidth, $imgHeight) : false;
					$im_org = null;
					$saved = false;

					if ($im):
						switch ($extension):
							case 'jpg':
							case 'jpeg':
								$im_org = function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($img) : false;
								if ($im_org) {
									imagecopyresampled($im, $im_org, 0, 0, 0, 0, $imgWidth, $imgHeight, imagesx($im_org), imagesy($im_org));
									$saved = imagejpeg($im, $destination, 90);
								}
								break;
							case 'png':
								$im_org = function_exists('imagecreatefrompng') ? @imagecreatefrompng($img) : false;
								if ($im_org) {
									imagecopyresampled($im, $im_org, 0, 0, 0, 0, $imgWidth, $imgHeight, imagesx($im_org), imagesy($im_org));
									$saved = imagepng($im, $destination, 6);
								}
								break;
							case 'gif':
								$im_org = function_exists('imagecreatefromgif') ? @imagecreatefromgif($img) : false;
								if ($im_org) {
									imagecopyresampled($im, $im_org, 0, 0, 0, 0, $imgWidth, $imgHeight, imagesx($im_org), imagesy($im_org));
									$saved = imagegif($im, $destination);
								}
								break;
						endswitch;
					endif;

					if (!$saved):
						$saved = @move_uploaded_file($img, $destination);
					endif;

					if ($im_org) {
						@imagedestroy($im_org);
					}
					if ($im) {
						@imagedestroy($im);
					}

					if (!$saved || !file_exists($destination)):
						$this->flashMessenger()->addMessage('error^ Unable to process uploaded image.');
						return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
					endif;

					@chmod($directory . $fileName, 0777);

					$prev_photo = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($this->_id, $column = "photo");
					$updateData = array(
						'id' => $this->_id,
						'photo' => $fileName,
						'created' => $this->_created,
						'modified' => $this->_modified
					);
					$updateData = $this->_safedataObj->rteSafe($updateData);
					$result = $this->getDefinedTable(Hr\EmployeeTable::class)->save($updateData);

					if ($result > 0):
						$this->flashMessenger()->addMessage("success^ User photo successfully changed");
						if ($prev_photo != 'avatar.jpg' && !empty($prev_photo)) {
							$resolvedBaseDir = realpath($directory);
							$resolvedPrev = realpath($directory . $prev_photo);
							if ($resolvedBaseDir !== false && $resolvedPrev !== false
								&& strpos($resolvedPrev, $resolvedBaseDir . DIRECTORY_SEPARATOR) === 0
							) {
								@unlink($resolvedPrev);
							}
						}
						return $this->redirect()->toRoute('employee', array('action' => 'view', 'id' => $this->_id));
					else:
						$this->flashMessenger()->addMessage("error^ Someting went wrong and photo couldnot be updated");
						if (!empty($fileName)) {
							$resolvedBaseDir = realpath($directory);
							$resolvedNew = realpath($directory . $fileName);
							if ($resolvedBaseDir !== false && $resolvedNew !== false
								&& strpos($resolvedNew, $resolvedBaseDir . DIRECTORY_SEPARATOR) === 0
							) {
								@unlink($resolvedNew);
							}
						}
					endif;
				endif;
				return $this->redirect()->toRoute('employee', array('action' => 'changephoto', 'id' => $this->_id));
			else:
				$empimg = null;
				$employees = $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id);

				if (empty($employees)):
					$this->flashMessenger()->addMessage("error^ Cannot find a employee with Id: " . $this->_id);
					return $this->redirect()->toRoute('employee', array('action' => 'employee'));
				endif;

				$ViewModel = new ViewModel(array(
					'title' => 'Change Photo',
					'rowsets' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
					'empimg' => $empimg,
					'csrf_token' => $this->getCsrfToken(),
				));
				$ViewModel->setTerminal(True);
				return $ViewModel;
			endif;
		endif;
	}


	/**
	 *Add new Employee qualification action
	 **/
	public function addqualificationAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$csrfRedirect = $this->validateCsrfOrRedirect($this->getRequest()->getPost()->toArray(), array('action' => 'addqualification', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$form = $this->getRequest();
			$data = array(
				'monk_id' => $this->_id,
				'qualification' => $form->getPost('qualification'),
				'course' => $form->getPost('course'),
				'organization' => $form->getPost('institute'),
				'location' => $form->getPost('location'),
				'to_date' => $form->getPost('completion_year'),
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\QualificationTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ New qualification successfully Added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new qualification");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewqualification', 'id' => $this->_id));
		}
		$ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'title' => 'Add Employee Qualification',
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'q_levels' => $this->getDefinedTable(Hr\QualificationLevelTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 *View qualification action
	 **/
	public function viewqualificationAction()
	{
		$this->init();
		if ($this->_id <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee details first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;

		return new ViewModel(array(
			'title' => 'view',
			'id' => $this->_id,
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'qualification' => $this->getDefinedTable(Hr\QualificationTable::class)->get(array('monk_id' => $this->_id)),
			'q_levelsObj' => $this->getDefinedTable(Hr\QualificationLevelTable::class),
		));
	}

	/**
	 *Edit Employee qualification action
	 **/
	public function editqualificationAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'editqualification', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $this->_id,
				'employee' => $form['employee'],
				'qualification' => $form['qualification'],
				'course' => $form['course'],
				'institute' => $form['institute'],
				'location' => $form['location'],
				'completion_year' => $form['completion_year'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\QualificationTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Qualification successfully Updated");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to Update qualification");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewqualification', 'id' => $form['employee']));
		}


		$ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'title' => 'Edit Employee Qualification',
			'qualification' => $this->getDefinedTable(Hr\QualificationTable::class)->get($this->_id),
			'q_levels' => $this->getDefinedTable(Hr\QualificationLevelTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}


	/**
	 *Add family action
	 **/
	public function addfamilyAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$csrfRedirect = $this->validateCsrfOrRedirect($this->getRequest()->getPost()->toArray(), array('action' => 'addfamily', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$form = $this->getRequest();
			$data = array(
				'employee' => $this->_id,
				'name' => $form->getPost('name'),
				'name_dzo' => $form->getPost('name_dzo'),
				'contact' => $form->getPost('contact'),
				'relation' => $form->getPost('relation'),
				'nationality' => $form->getPost('nationality'),
				'occupation' => $form->getPost('occupation'),
				'address' => $form->getPost('address'),
				'remarks' => $form->getPost('remarks'),
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\FamilyTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ New family details successfully added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add family details");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewfamily', 'id' => $this->_id));
		}

		$ViewModel = new ViewModel(array(
			'title' => 'Add Employee Family details',
			'id' => $this->_id,
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));

		$ViewModel->setTerminal(True);
		return $ViewModel;
	}


	/**
	 *View family action
	 **/
	public function viewfamilyAction()
	{
		$this->init();

		if ($this->_id <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee details first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;

		return new ViewModel(array(
			'title' => 'view',
			'id' => $this->_id,
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'family' => $this->getDefinedTable(Hr\FamilyTable::class)->get(array('employee' => $this->_id)),
		));
	}

	/**
	 *Edit family action
	 **/
	public function editfamilyAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'editfamily', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $this->_id,
				'employee' => $form['employee'],
				'name' => $form['name'],
				'relation' => $form['relation'],
				'nationality' => $form['nationality'],
				'occupation' => $form['occupation'],
				'address' => $form['address'],
				'remarks' => $form['remarks'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\FamilyTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Family detail successfully Updated");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to Update family details");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewfamily', 'id' => $form['employee']));
		}
		$ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'title' => 'Edit Employee Family',
			'family' => $this->getDefinedTable(Hr\FamilyTable::class)->get($this->_id),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 *Add Award action
	 **/
	public function addawardAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$csrfRedirect = $this->validateCsrfOrRedirect($this->getRequest()->getPost()->toArray(), array('action' => 'addaward', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$form = $this->getRequest();
			$data = array(
				'employee' => $this->_id,
				'particular' => $form->getPost('particular'),
				'award' => $form->getPost('award'),
				'award_date' => $form->getPost('award_date'),
				'authority' => $form->getPost('authority'),
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\AwardTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ New award successfully Added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new award");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewaward', 'id' => $this->_id));
		}

		$ViewModel = new ViewModel(array(
			'title' => 'Add Employee Award details',
			'id' => $this->_id,
			'csrf_token' => $this->getCsrfToken(),
		));

		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
	 *View award action
	 **/
	public function viewawardAction()
	{
		$this->init();
		if ($this->_id <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee detail first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;

		return new ViewModel(array(
			'title' => 'view',
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'award' => $this->getDefinedTable(Hr\AwardTable::class)->get(array('employee' => $this->_id)),
		));
	}


	/**
	 *Edit Award action
	 **/
	public function editawardAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'editaward', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $this->_id,
				'employee' => $form['employee'],
				'particular' => $form['particular'],
				'award' => $form['award'],
				'award_date' => $form['award_date'],
				'authority' => $form['authority'],
				'author' => $this->_author,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\AwardTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Award successfully Updated");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to Update award");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'viewaward', 'id' => $form['employee']));
		}

		$ViewModel = new ViewModel(array(
			'title' => 'Edit Employee Award details',
			'id' => $this->_id,
			'award' => $this->getDefinedTable(Hr\AwardTable::class)->get($this->_id),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(true);
		return $ViewModel;
	}

	/**
	 * add user Action
	 */
	public function createuserAction()
	{
		return $this->adduserAction();
	}

	/**
	 * add user Action
	 */
	public function adduserAction()
	{
		$this->init();

		foreach ($this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id) as $erow);
       // print_r($erow);exit;
		$staticSalt = $this->_config['static_salt'];
		$dynamicSalt = $this->generateDynamicSalt();
		$staticSalt = $this->getStaticSalt();
		$generatedPassword = $this->generatePassword();
		$password = $this->encryptPassword(
			$staticSalt,
			$generatedPassword,
			$dynamicSalt
		);

		foreach ($this->getDefinedTable(Administration\LocationTable::class)->get($erow['location']) as $loc);
		$data1 = array(
			'name' => substr(str_replace(' ', '', strtolower($erow['full_name'])), 0, 3),
			'password' => $password,
			'salt' => $dynamicSalt,
			'name' => $erow['full_name'],
			'dob' => $erow['dob'],
			'cid' => $erow['cid'],
			'monk_id' => $erow['emp_id'],
			'email' => $erow['email'],
			'role' => 2,
			'location' => $erow['location'],
			'region' => $loc['region'],
			'admin_location' => $erow['location'],
			'location_type' => $loc['location_type'],
			'mobile' => $erow['mobile'],
			'admin_org' => $loc['location_dzo'],
			'admin_activity' => 33,
			'status' => 1,
			'photo' => 0,
			'employee' => $erow['id'],
			'author' => $this->_author,
			'created' => $this->_created,
			'modified' => $this->_modified,
		);
		$this->_connection->beginTransaction(); //***Transaction begins here***//
		$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data1);
		if ($result > 0):
			$data2 = array(
				'id' => $this->_id,
				'system_user' => 1,
				'author' => $this->_author,
				'modified' => $this->_modified,
			);
			$result1 = $this->getDefinedTable(Hr\EmployeeTable::class)->save($data2);

			if ($result > 0):
				$notify_msg = "Your user account is created and registered in the system. Please find your sign in credentails below: <br><br>Username: " . $erow['email'] . " or " . $erow['mobile'] . "<br> Password: " . $generatedPassword;
				$mail = array(
					'email' => $erow['email'],
					'name' => $erow['full_name'],
					'subject' => 'DMIS: New User Account Credentails',
					'message' => $notify_msg,
					'cc_array' => [],
				);
				$this->EmailPlugin()->sendmail($mail);
				$this->_connection->commit();
				//$this->flashMessenger()->addMessage("success^ Successfully created new user and user password sent to " . $erow['email']);
				$this->flashMessenger()->addMessage("success^ Successfully created new user");
				return $this->redirect()->toRoute('employee', array('action' => 'view', 'id' => $this->_id));
			else:
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to add  user.");
				return $this->redirect()->toRoute('employee');
			endif;

			if ($result1 > 0):
				$this->_connection->commit(); // commit transaction on success
				$this->flashMessenger()->addMessage("success^ Successfully added for system login");
				$source = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR . $erow['photo'];
				/** Upload Path and Details **/
				$fileManagerDir2 = (isset($this->_config['file_manager']['public_dir'])
					&& is_string($this->_config['file_manager']['public_dir'])
					&& $this->_config['file_manager']['public_dir'] !== '')
					? $this->_config['file_manager']['public_dir']
					: 'public/upload';
				$resolvedDir2 = realpath($fileManagerDir2);
				$this->_dir2 = ($resolvedDir2 !== false) ? $resolvedDir2 : $fileManagerDir2;

				$destination = $this->_dir . "/user/" . $erow['photo'];
				if ($source != "avatar.jpg"):
					if (copy($source, $destination)):
						chmod($destination . $erow['photo'], 0777);
					endif;
				endif;
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessager()->addMessage("error^ Couldn't allow system login");
			endif;
		else:
			$this->_connection->rollback(); // rollback transaction over failure
			$this->flashMessager()->addMessage("error^ Couldn't allow system login");
		endif;

		return $this->redirect()->toRoute('employee');

	}


	private function sendFCBLEmail($name, $mobile, $email, $password)
	{
		$view = new \Laminas\View\Renderer\PhpRenderer();
		$resolver = new \Laminas\View\Resolver\TemplateMapResolver();
		$resolver->setMap(array(
			'mailTemplate' => __DIR__ . '/../../../view/hr/setpassword.phtml'
		));

		$view->setResolver($resolver);
		$viewModel = new ViewModel();
		$viewModel->setTemplate('mailTemplate')->setVariables(array(
			'mobile' => $mobile,
			'email' => $email,
			'password' => $password,
			'name' => $name
		));

		$bodyPart = new \Laminas\Mime\Message();
		$bodyMessage = new \Laminas\Mime\Part($view->render($viewModel));
		$bodyMessage->type = 'text/html';
		$bodyPart->setParts(array($bodyMessage));

		$message = new \Laminas\Mail\Message();
		$message->addFrom('noreply@gmail.com', 'DMIS Team')
			->addTo($email)
			->setSubject('DMIS User Credentails')
			->setBody($bodyPart)
			->setEncoding('UTF-8');
		$transport = new \Laminas\Mail\Transport\Sendmail();
		$transport->send($message);
	}
	########## used for adduser action ################################
	public function generateDynamicSalt()
	{
		$dynamicSalt = '';
		for ($i = 0; $i < 20; $i++) {
			$dynamicSalt .= chr(rand(33, 126));
		}
		return $dynamicSalt;
	}

	public function generatePassword()
	{
		$password = chr(rand(97, 122));
		$password .= chr(rand(64, 90));
		$password .= chr(rand(48, 57));
		$password .= chr(rand(35, 38));
		$password .= chr(rand(97, 122));
		$password .= chr(rand(35, 38));
		$password .= chr(rand(48, 57));
		$password .= chr(rand(64, 90));
		return $password;
	}

	public function getStaticSalt()
	{
		$staticSalt = '';
		$config = $this->_container->get('Config');
		$staticSalt = $config['static_salt'];
		return $staticSalt;
	}

	public function encryptPassword($staticSalt, $password, $dynamicSalt)
	{
		return $password = SHA1($staticSalt . $password . $dynamicSalt);
	}
	########################################################################

	/**
	 *  history action
	 */
	public function historyAction()
	{
		$this->init();
		if ($this->_id <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee detail first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;
		return new ViewModel(array(
			'title' => 'Employee History',
			'emphistory' => $this->getDefinedTable(Hr\EmpHistoryTable::class)->get(array('eh.employee' => $this->_id)),
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
		));
	}
	/**
	 * addemphistory action
	 */
	public function addhistoryAction()
	{
		$this->init();
		if (!isset($this->_id) || $this->_id == 0):
			$this->redirect()->toRoute('employee');
		endif;
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'addhistory', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'employee' => $this->_id,
				'employee_type' => $form['type'],
				'activity' => $form['activity'],
				'department' => $form['department'],
				'location' => $form['location'],
				'position_title' => $form['post_title'],
				'type_of_appointment' => $form['appointment'],
				//'position_level' => $form['post_level'],				
				'start_date' => $form['start_date'],
				//'end_date' => $form['end_date'],
				'office_order_no' => $form['office_order_no'],
				'office_order_date' => $form['office_order_date'],
				'reason' => $form['remark'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Hr\EmpHistoryTable::class)->save($data);
			if ($result > 0):
				$latestHistory = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('start_date', array('eh.employee' => $this->_id));
				$result1 = 1;
				if ($latestHistory[0]['id'] == $result):
					$emp_data = array(
						'id' => $this->_id,
						'activity' => $form['activity'],
						'department' => $form['department'],
						'location' => $form['location'],
						//'supervisor' => $form['supervisor'],
						'position_title' => $form['post_title'],
						//'position_level' => $form['post_level'],
						'type' => $form['type'],
						'status' => $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getColumn($form['appointment'], 'status'),
						'author' => $this->_author,
						'modified' => $this->_modified,
					);
					$emp_data = $this->_safedataObj->rteSafe($emp_data);
					$result1 = $this->getDefinedTable(Hr\EmployeeTable::class)->save($emp_data);
				endif;
				if ($result1 > 0):
					$this->_connection->commit(); // commit transaction on success
					$this->flashMessenger()->addMessage("success^ New Employee History added");
				else:
					$this->_connection->rollback(); // rollback transaction over failure
					$this->flashMessenger()->addMessage("Failed^ Failed to add new Employee History");
				endif;
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("Failed^ Failed to add new Employee History");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'history', 'id' => $this->_id));
		}
		return new ViewModel(array(
			'title' => 'New History',
			'emp_id' => $this->_id,
			'dept' => $this->getDefinedTable(Administration\DepartmentTable::class)->getAll(),
			'appoint' => $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getAll(),
			'regions' => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'positiontitle' => $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee(),
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'activities' => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'emptypes' => $this->getDefinedTable(Hr\EmployeeTypeTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'latest_info' => $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('start_date', array('eh.employee' => $this->_id)),
			'postlevels' => $this->getDefinedTable(Hr\PositionlevelTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
	}

	/**
	 * edit emphistory Action
	 **/
	public function edithistoryAction()
	{
		$this->init();
		$routeId = (string) $this->_id;
		$routeIdParts = explode('_', $routeId);
		$historyId = isset($routeIdParts[0]) ? (int) $routeIdParts[0] : 0;

		if ($historyId <= 0):
			return $this->redirect()->toRoute('employee');
		endif;

		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'edithistory', 'id' => $historyId));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $historyId,
				'employee_type' => $form['type'],
				'activity' => $form['activity'],
				'department' => $form['department'],
				'location' => $form['location'],
				'position_title' => $form['post_title'],
				'type_of_appointment' => $form['appointment'],
				//'position_level' => $form['post_level'],                 
				'start_date' => $form['start_date'],
				//'end_date' => $form['end_date'],
				'office_order_no' => $form['office_order_no'],
				'office_order_date' => $form['office_order_date'],
				'reason' => $form['remark'],
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Hr\EmpHistoryTable::class)->save($data);
			if ($result > 0):
				$result1 = 1;//initial asignment
				$emp_id = (int) $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn($result, 'employee');
				$latestHistory = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('start_date', array('eh.employee' => $emp_id));
				if ($latestHistory[0]['id'] == $result):
					$emp_data = array(
						'id' => $emp_id,
						'activity' => $form['activity'],
						'department' => $form['department'],
						'location' => $form['location'],
						//'supervisor' => $form['supervisor'],
						'position_title' => $form['post_title'],
						//'position_level' => $form['post_level'],
						'type' => $form['type'],
						'status' => $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getColumn($form['appointment'], 'status'),
						'author' => $this->_author,
						'modified' => $this->_modified,
					);
					$emp_data = $this->_safedataObj->rteSafe($emp_data);
					$result1 = $this->getDefinedTable(Hr\EmployeeTable::class)->save($emp_data);
				endif;
				if ($result1 > 0):
					$this->_connection->commit(); // commit transaction on success
					$this->flashMessenger()->addMessage("success^ Employee History successfully updated");
				else:
					$this->_connection->rollback(); // rollback transaction over failure
					$this->flashMessenger()->addMessage("Failed^ Failed to edit Employee History");
				endif;
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("Failed^ Failed to edit Employee History");
			endif;
			$redirectEmployeeId = isset($form['employee']) ? (int) $form['employee'] : 0;
			if ($redirectEmployeeId <= 0) {
				$redirectEmployeeId = $emp_id;
			}
			return $this->redirect()->toRoute('employee', array('action' => 'history', 'id' => $redirectEmployeeId));
		}

		$emphistory = $this->getDefinedTable(Hr\EmpHistoryTable::class)->get($historyId);
		if (empty($emphistory)):
			$this->flashMessenger()->addMessage('error^ Employee History record not found.');
			return $this->redirect()->toRoute('employee', array('action' => 'history', 'id' => $historyId));
		endif;

		return new ViewModel(array(
			'emphistory' => $emphistory,
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'activities' => $this->getDefinedTable(Administration\ActivityTable::class)->getAll(),
			'dept' => $this->getDefinedTable(Administration\DepartmentTable::class)->getAll(),
			'position_titleObj' => $this->getDefinedTable(Hr\PositiontitleTable::class),
			'appoint' => $this->getDefinedTable(Hr\AppointmentTypeTable::class)->getAll(),
			'regions' => $this->getDefinedTable(Administration\RegionTable::class)->getAll(),
			'emptypes' => $this->getDefinedTable(Hr\EmployeeTypeTable::class)->getAll(),
			'locationObj' => $this->getDefinedTable(Administration\LocationTable::class),
			'postlevels' => $this->getDefinedTable(Hr\PositionlevelTable::class)->getAll(),
			'positiontitle' => $this->getDefinedTable(Hr\PositiontitleTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
	}
	/**
	 *  leave action
	 */
	public function leaveAction()
	{
		$this->init();

		$emp_initial_app_his = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn(array('employee' => $this->_id, 'type_of_appointment' => '1'), 'id');

		if ($emp_initial_app_his <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee detail first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;

		$leaveDate = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($this->_id, 'leave_balance_date');
		$leaveBal = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($this->_id, 'leave_balance');

		if ($leaveDate > 0 || $leaveBal > 0):
			$startDate = $leaveDate;
			$Balance = $leaveBal;
		else:
			$startDate = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn($emp_initial_app_his, 'start_date');
			$Balance = 0;
		endif;
		// start date for view purpose only
		$minViewDate = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getColumn($emp_initial_app_his, 'start_date');

		return new ViewModel(array(
			'title' => 'Leave',
			'startDate' => $startDate,
			'Balance' => $Balance,
			'minViewDate' => $minViewDate,
			'leaveObj' => $this->getDefinedTable(Hr\LeaveTable::class),
			'ltypeObj' => $this->getDefinedTable(Hr\LeaveTypeTable::class),
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'leaveactionObj' => $this->getDefinedTable(Hr\LeaveActionTable::class),
			'userRoleObj' => $this->getDefinedTable(Acl\UserroleTable::class),
			'userID' => $this->_login_id,
		));
	}


	/**
	 * addleave action
	 */
	public function addleaveAction()
	{
		$this->init();
		if (!isset($this->_id) || $this->_id == 0):
			$this->redirect()->toRoute('employee');
		endif;
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'addleave', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'employee' => $this->_id,
				'leave_type' => $form['leave_type'],
				'no_of_days' => $form['no_of_days'],
				'start_date' => $form['start_date'],
				'end_date' => $form['end_date'],
				'sanction_order_no' => $form['sanction_order_no'],
				'remarks' => $form['remarks'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\LeaveDetailTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ New Leave Record successfully added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new Leave Record");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'leave', 'id' => $this->_id));
		}
		$ViewModel = new ViewModel(array(
			'title' => 'Leave Details',
			'leavetype' => $this->getDefinedTable(Hr\LeaveTypeTable::class)->getAll(),
			'emp' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'leavedetail' => $this->getDefinedTable(Hr\LeaveDetailTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(true);
		return $ViewModel;
	}

	/**
	 * edit leave detail Action
	 **/
	public function editleaveAction()
	{
		$this->init();

		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'editleave', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $this->_id,
				'leave_type' => $form['leave_type'],
				'no_of_days' => $form['no_of_days'],
				'start_date' => $form['start_date'],
				'end_date' => $form['end_date'],
				'sanction_order_no' => $form['sanction_order_no'],
				'remarks' => $form['remarks'],
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\LeaveDetailTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Leave Record successfully updated");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to edit Leave Record");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'leave', 'id' => $form['employee']));
		}
		if (!isset($this->_id) || $this->_id == 0):
			$this->redirect()->toRoute('employee');
		endif;
		$ViewModel = new ViewModel(array(
			'leavedetail' => $this->getDefinedTable(Hr\LeaveDetailTable::class)->get($this->_id),
			'leavetype' => $this->getDefinedTable(Hr\LeaveTypeTable::class)->getAll(),
			'emp' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'csrf_token' => $this->getCsrfToken(),
		));
		$ViewModel->setTerminal(true);
		return $ViewModel;
	}

	/**
	 *  training action
	 */
	public function trainingAction()
	{
		$this->init();
		//echo '<pre>';print_r($this->_id );exit;
		if (!isset($this->_id) || $this->_id == 0):
			$this->redirect()->toRoute('employee');
		endif;
		return new ViewModel(array(
			'title' => 'Training',
			'training' => $this->getDefinedTable(Hr\TrainingTable::class)->get(array('employee' => $this->_id)),
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'id' => $this->_id,

		));


	}

	/**
	 *Add new Training action
	 **/
	public function addtrainingAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'addtraining', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'employee' => $this->_id,
				'training_name' => $form['training_name'],
				'start_date' => $form['start_date'],
				'end_date' => $form['end_date'],
				'level' => $form['level'],
				'country' => $form['country'],
				'location' => $form['location'],
				'funding' => $form['funding'],
				'govt_approval_no' => $form['govt_approval_no'],
				'result' => $form['result'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\TrainingTable::class)->save($data);

			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ New Training successfully added");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to add new Training");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'training', 'id' => $this->_id));
		}

		return new ViewModel(array(
			'title' => 'Add Training',
			'employees' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'csrf_token' => $this->getCsrfToken(),
		));
	}

	/**
	 *Edit Training action
	 **/
	public function edittrainingAction()
	{
		$this->init();
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'edittraining', 'id' => $this->_id));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$data = array(
				'id' => $this->_id,
				'training_name' => $form['training_name'],
				'start_date' => $form['start_date'],
				'end_date' => $form['end_date'],
				'level' => $form['level'],
				'country' => $form['country'],
				'location' => $form['location'],
				'funding' => $form['funding'],
				'govt_approval_no' => $form['govt_approval_no'],
				'result' => $form['result'],
				'author' => $this->_author,
				'modified' => $this->_modified,
			);
			$data = $this->_safedataObj->rteSafe($data);
			$result = $this->getDefinedTable(Hr\TrainingTable::class)->save($data);
			if ($result > 0):
				$this->flashMessenger()->addMessage("success^ Training successfully Updated");
			else:
				$this->flashMessenger()->addMessage("Failed^ Failed to Update Training");
			endif;
			$employee_id = $this->getDefinedTable(Hr\TrainingTable::class)->getColumn($this->_id, 'employee');
			return $this->redirect()->toRoute('employee', array('action' => 'training', 'id' => $employee_id));
		}
		if (!isset($this->_id) || $this->_id == 0):
			$this->redirect()->toRoute('employee');
		endif;
		$employee_id = $this->getDefinedTable(Hr\TrainingTable::class)->getColumn($this->_id, 'employee');
		$employee_name = ($employee_id > 0)
			? $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($employee_id, 'full_name')
			: '';
		return new ViewModel(array(
			'training' => $this->getDefinedTable(Hr\TrainingTable::class)->get($this->_id),
			'employee_name' => $employee_name,
			'csrf_token' => $this->getCsrfToken(),
		));
	}
	/**
	 *
	 * Update leave balance after encashment
	 * 
	 */
	public function updateleavebalanceAction()
	{
		$this->init();
		//echo "This is my testing"; exit;	
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$csrfRedirect = $this->validateCsrfOrRedirect($form->toArray(), array('action' => 'updateleavebalance'));
			if ($csrfRedirect) {
				return $csrfRedirect;
			}
			$empID = $form['empID'];
			$leave_balance_date = "2018-10-31";
			$leave_balance = $form['leave_balance'];
			$emplID = $form['emplID'];
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			for ($i = 0; $i < sizeof($leave_balance); $i++):
				$data = array(
					'id' => $empID[$i],
					'leave_balance' => $leave_balance[$i],
					'emp_id' => $emplID[$i],
					'leave_balance_date' => $leave_balance_date[$i],
					'modified' => $this->_modified,
				);
				$data = $this->_safedataObj->rteSafe($data);
				$result = $this->getDefinedTable(Hr\EmployeeTable::class)->save($data);
			endfor;
			if ($result > 0):
				$this->_connection->commit(); // commit transaction on success
				$this->flashMessenger()->addMessage("success^ Leave Balance successfully updated");
			else:
				$this->_connection->rollback(); // rollback transaction over failure
				$this->flashMessenger()->addMessage("Failed^ Failed to edit Leave Balance");
			endif;
			return $this->redirect()->toRoute('employee', array('action' => 'index'));
		}
		return new ViewModel(array(
			'title' => 'Update Leave Balance',
			'employee' => $this->getDefinedTable(Hr\EmployeeTable::class)->getEmployee(array('e.status' => '1')),
			'csrf_token' => $this->getCsrfToken(),
		));
	}
	/**
	 *View paydetail action
	 **/
	public function viewpaydetailAction()
	{
		$this->init();
		//echo $this->_id; exit;
		$empID = $this->_id;
		if ($this->_id <= 0):
			$this->flashmessenger()->addMessage('notice^ Add employee details first');
			return $this->redirect()->toRoute('employee', array('action' => 'addemployee'));
		endif;
		if ($this->getRequest()->isPost()):
			$request = $this->getRequest()->getPost();
			$year = $request['year'];
			$month = $request['month'];
		else:
			$month = date('m');
			$year = date('Y');
		endif;
		return new ViewModel(array(
			'title' => 'view paydetail',
			'employeeObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
			'year' => $year,
			'month' => $month,
			'empID' => $empID,
			'payrollObj' => $this->getDefinedTable(Hr\PayrollTable::class),
			'paydetailObj' => $this->getDefinedTable(Hr\PaydetailTable::class),
		));
	}

public function deregisterAction()
{
    $this->init();
    $id = $this->_id; // employee ID from route
 	$emphistory = $this->getDefinedTable(Hr\EmpHistoryTable::class)->getMaxRow('id', ['employee' => $id]);

	 $request = $this->getRequest();
	 if ($request->isPost()) {
		 $form = array_merge_recursive(
			 $request->getPost()->toArray(),
			 $request->getFiles()->toArray()
		 );
   

   		foreach($emphistory as $emphistorys);
        // ---------- UPDATE EMP HISTORY ----------

		$data = array(
				'employee' => $id,
				'employee_type' => $emphistorys['employee_type'],
				'department' => $emphistorys['department_id'],
				'location' => $emphistorys['location_id'],
				'activity' => $emphistorys['activity_id'],
				'position_title' => $emphistorys['position_title_id'],
				'type_of_appointment' =>5,
				'start_date' => date('Y-m-d'),
				'office_order_date' =>date('Y-m-d'),
				'reason' => $form['leave_reason_id'],
				'author' => $this->_author,
				'created' => $this->_created,
				'modified' => $this->_modified,

			);
			$data = $this->_safedataObj->rteSafe($data);
			$results = $this->getDefinedTable(Hr\EmpHistoryTable::class)->save($data);
			   // ---------- UPDATE EMPPLOYEE TABLE ----------
		$empdata = array(
				'id' => $id,
				'status' => 2,
				'modified' => $this->_modified,

			);
		$empdata = $this->_safedataObj->rteSafe($empdata);
		$resultemp = $this->getDefinedTable(Hr\EmployeeTable::class)->save($empdata);
		if ($resultemp > 0){
			if($form['attachment']){
				$process = 412;
			$process_id = $results;
			$applicationNO = $id;
			$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
            $file = $form['attachment'];
			$name=explode('.',$file['name']);
			//print_r($form['document']);exit;
			$ext = substr(strrchr($file['name'], "."), 1);
			//print_r($ext);exit;
			$ext = strtolower($ext);
			
			if(in_array($ext, $this->_fileExts)){
				if($file['size'] > $this->_maxSize ){
					$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts ".$this->_maxSize."KB.");
				}
				else{
					$a= rand(0,10);
					$b=chr(rand(97,122));
					$c=chr(rand(97,122));
					$d= rand(0,11000);
					$e=chr(rand(97,122));
					$f= rand(0,10);
					$date = date('ym',strtotime(date('Y-m-d')));
					$file_name =  $date.$a.$b.$c.$d.$e.$f.'.' . $ext; //file path
					$path = $this->_dir
					. DIRECTORY_SEPARATOR . $folder_name
					. DIRECTORY_SEPARATOR . $applicationNO;
					if (!is_dir($path)) {
						mkdir($path, 0755, true);
						chmod($path, 0755);
					}
					
				    $upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name .DIRECTORY_SEPARATOR. $applicationNO .DIRECTORY_SEPARATOR. $file_name;
					$result = rename($file['tmp_name'],  $upload_path);
					chmod($upload_path, 0755);
					
					if($result){						
						$attachments = array(
							'process'          => $process,
							'process_id'       => $process_id,
							'original_filename'=> $applicationNO,
							'attachment'       => $file_name,
							'description'      => $name[0],
							'status'           => '1',
							'author'           => $this->_author,
							'created'          => $this->_created,
							'modified'         => $this->_modified,
						);
						$this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
						$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
					}else{
						$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
					}
				}
			}
			else{
				$this->flashMessenger()->addMessage("error^ File extension with ".$ext." not supported. Please upload the allowed file type.");
			}	
			}
				
				$this->flashMessenger()->addMessage("success^ Registered successfully");
			} 
			else {
				$this->flashMessenger()->addMessage("error^ Failed to Register");
			}  
        return $this->redirect()->toRoute('employee', ['action' => 'view', 'id' => $id]);
    }

    // ---------- LOAD MODAL VIEW ----------
    $view = new ViewModel([
        'id'           => $id,
        'emphistory'   => $emphistory,
        'leaveReasons' =>  $this->getDefinedTable(Hr\LeaveReasonTable::class)->getAll(),
        'title'        => 'Deregister Employee',
    ]);

    // Disable layout for modal
    $view->setTerminal(true);
    return $view;
}
	/**
	 * checkavailability Action
	 * check if the cid no is already used
	 **/
	public function getcheckavailabilityAction()
	{
		//$this->init(); //including $this->init() will check the PermissionPlugin
		$form = $this->getRequest()->getPost();

		if ($form['employee_id']):
			$emp_old_cid = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($form['employee_id'], 'cid');
			if ($form['cid'] == $emp_old_cid):
				$result = TRUE;
			else:
				$cid_no = $form['cid'];
				$result = $this->getDefinedTable(Hr\EmployeeTable::class)->checkAvailability('cid', $cid_no);
			endif;
		else:
			$cid_no = $form['cid'];
			$result = $this->getDefinedTable(Hr\EmployeeTable::class)->checkAvailability('cid', $cid_no);
		endif;
		echo json_encode(array(
			'valid' => $result,
		));
		exit;
	}
	/**
	 * Get Gewog via dzo type
	 */
	public function getgewogAction()
	{
		$form = $this->getRequest()->getPost();
		$dzoId = $form['dzoId'];
		$block = $this->getDefinedTable(Administration\BlockTable::class)->get(array('district' => $dzoId));

		$gewog = "<option value=''></option>";
		foreach ($block as $blocks):
			$gewog .= "<option value='" . $blocks['id'] . "'>" . $blocks['block'] . "</option>";
		endforeach;

		echo json_encode(array(
			'gewog' => $gewog,
		));
		exit;
	}
	/**
	 * Get Village via Gewog type
	 */
	public function getvillageAction()
	{
		$form = $this->getRequest()->getPost();
		$gewogId = $form['gewogId'];
		$village_list = $this->getDefinedTable(Administration\VillageTable::class)->get(array('block' => $gewogId));

		$village = "<option value=''></option>";
		foreach ($village_list as $village_lists):
			$village .= "<option value='" . $village_lists['id'] . "'>" . $village_lists['village'] . "</option>";
		endforeach;
		echo json_encode(array(
			'village' => $village,
		));
		exit;
	}
	/**
	 * Get Location via Region type
	 */
	public function getlocationAction()
	{
		$form = $this->getRequest()->getPost();
		$regionId = $form['regionId'];
		$location_list = $this->getDefinedTable(Administration\LocationTable::class)->get(array('district' => $regionId));

		$location = "<option value='-1'>All</option>";
		foreach ($location_list as $location_lists):
			$location .= "<option value='" . $location_lists['id'] . "'>" . $location_lists['location'] . "</option>";
		endforeach;

		echo json_encode(array(
			'location' => $location,
		));
		exit;
	}
	/**
	 * Get activity via Region type
	 */
	public function getactivityAction()
	{
		$form = $this->getRequest()->getPost();
		$deptId = $form['deptId'];
		$dept_list = $this->getDefinedTable(Administration\ActivityTable::class)->get(array('department' => $deptId));

		$activity = "<option value=''></option>";
		foreach ($dept_list as $dept_lists):
			$activity .= "<option value='" . $dept_lists['id'] . "'>" . $dept_lists['activity'] . "</option>";
		endforeach;
		echo json_encode(array(
			'activity' => $activity,
		));
		exit;
	}
	public function getvalidfieldAction()
	{
		$form = $this->getRequest()->getPost();
		switch ($form['type']):
			case 'cid':
				if ($form['emp_id']):
					$old_value = $this->getDefinedTable(Hr\EmployeeTable::class)->getColumn($form['emp_id'], 'cid');
					if ($form['cid'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Hr\EmployeeTable::class)->checkAvailability('cid', $form['cid']);
					endif;
				else:
					$check = $this->getDefinedTable(Hr\EmployeeTable::class)->checkAvailability('cid', $form['cid']);
				endif;
				break;
			case 'email':
				if ($form['user_id']):
					$old_value = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'], 'email');
					if ($form['email'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('email', $form['email']);
					endif;
				else:
					$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('email', $form['email']);
				endif;
				break;
			case 'mobile':
				if ($form['user_id']):
					$old_value = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'], 'mobile');
					if ($form['mobile'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('mobile', $form['mobile']);
					endif;
				else:
					$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('mobile', $form['mobile']);
				endif;
				break;
			default:
				$check = false;
				break;
		endswitch;

		echo json_encode(array(
			'valid' => $check,
		));
		exit;

	}
	/*Get details using cid for api*/
	public function getciddtlAction()
	{
		$this->init();
		$form = $this->getRequest()->getPost();
		$cid_no = $form['cid'];
		//print_r($cid_no);
		$baseUrl = isset($this->_config['ditt_api_census']) ? trim((string)$this->_config['ditt_api_census']) : '';
		if ($baseUrl === '') {
			echo json_encode(array(
				'message' => "<span style='color:red;font-size:12px;'>Census API is not configured.</span>",
			));
			exit;
		}
		$censusPath = '/census-api/final_DCRC_API/citizenAPI/index.php';
		$censusUrlCandidates = array();
		$censusUrlCandidates[] = rtrim($baseUrl, '/') . $censusPath;
		$censusUrlCandidates[] = 'http://127.0.0.1' . $censusPath;
		$requestUri = $this->getRequest()->getUri();
		if ($requestUri) {
			$host = $requestUri->getHost();
			$scheme = $requestUri->getScheme() ?: 'http';
			$port = $requestUri->getPort();
			if (!empty($host)) {
				$hostBase = $scheme . '://' . $host;
				if (!empty($port) && !in_array((int) $port, array(80, 443), true)) {
					$hostBase .= ':' . $port;
				}
				$censusUrlCandidates[] = $hostBase . $censusPath;
			}
		}
		$censusUrlCandidates = array_values(array_unique($censusUrlCandidates));
		$data = array(
			'cid' => $cid_no,
		);
		$records = null;
		$lastException = null;
		foreach ($censusUrlCandidates as $census_url) {
			try {
				$records = $this->ApiPlugin()->sendApiData($census_url, $data);
				if (is_array($records)) {
					break;
				}
			} catch (\Exception $e) {
				$lastException = $e;
				$records = null;
			}
		}

		if ($records === null) {
			echo json_encode(array(
				'message' => "<span style='color:red;font-size:12px;'>Census API connection failed. Please try again.</span>",
				'debug' => ($lastException) ? $lastException->getMessage() : 'No response from census endpoint',
			));
			exit;
		}
		if (!is_array($records) || empty($records)) {
			echo json_encode(array(
				'message' => "<span style='color:red;font-size:12px;'>" . $cid_no . " does not exist in Census Database.</span>",
			));
			exit;
		}

		// Support both response shapes:
		// 1) single object: { cid: ..., firstName: ... }
		// 2) array of objects: [ { cid: ..., firstName: ... } ]
		$row = (isset($records[0]) && is_array($records[0])) ? $records[0] : $records;

		if (is_array($row) && !empty($row['cid'])) {
			if (!empty($row['lastName'])) {
				$full_name = (isset($row['middleName'])) ? $row['firstName'] . " " . $row['middleName'] . " " . $row['lastName'] : $row['firstName'] . " " . $row['lastName'];
			} else {
				$full_name = isset($row['middleName']) ? $row['firstName'] . " " . $row['middleName'] : $row['firstName'];
			}
			$full_name_dzo = isset($row['firstDzoName']) ? $row['firstDzoName'] : '';
			$gender = (isset($row['gender']) && $row['gender'] == 'M') ? 'male' : 'female';
			$dob = strtr($row['dob'], '/', '-');
			$dob = date('Y-m-d', strtotime($dob));
			echo json_encode(array(
				'cid' => $row['cid'],
				'name' => $full_name,
				'name_dzo' => $full_name_dzo,
				'occupation' => isset($row['occupation']) ? $row['occupation'] : '',
				'dob' => $dob,
				'gender' => $gender,
				'fatherName' => isset($row['fatherName']) ? $row['fatherName'] : '',
				'motherName' => isset($row['motherName']) ? $row['motherName'] : '',
				'thram_no' => isset($row['thramNo']) ? $row['thramNo'] : '',
				'house_no' => isset($row['houseNo']) ? $row['houseNo'] : '',
				'dzongkhag' => isset($row['dzongkhagId']) ? $row['dzongkhagId'] : '',
				'gewog' => isset($row['gewogId']) ? $row['gewogId'] : '',
				'villagename' => isset($row['villageName']) ? $row['villageName'] : '',
				'dzongkhagname' => isset($row['dzongkhagName']) ? $row['dzongkhagName'] : '',
				'gewogname' => isset($row['gewogName']) ? $row['gewogName'] : '',
				'village' => isset($row['villageSerialNo']) ? $row['villageSerialNo'] : '',
			));
		} else {
			echo json_encode(array(
				'message' => "<span style='color:red;font-size:12px;'>" . $cid_no . " does not exist in Census Database.</span>",
			));
		}
		exit;
	}
}
?>