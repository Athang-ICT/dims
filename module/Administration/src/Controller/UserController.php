<?php
namespace Administration\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Mail;
use Administration\Model as Administration;
use Acl\Model as Acl;
use Hr\Model as Hr;
use Laminas\Http\Client as HttpClient;
use Laminas\Http\Request as HttpRequest;

class UserController extends AbstractActionController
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
	 * index Action of User Controller
	 */
    public function indexAction()
    {  
    	$this->init(); 
		
        return new ViewModel(array(
            'title' => 'User Management',
		)); 
	}
	/**
	 * user Action -- view and manage all the users
	 */
    public function usersAction()
    {  
        $this->init();  
		//echo "<pre>"; print_r($this->_permission);exit;
		$userlists = $this->getDefinedTable(Administration\UsersTable::class)->getAll($this->_permission);
		
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($userlists));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(25);
		$paginator->setPageRange(8);
		return new ViewModel(array(
				'title'        => 'Users Management',
				'paginator'    => $paginator,
				'page'         => $page,
				'locationObj'  => $this->getDefinedTable(Administration\LocationTable::class),
		)); 
	}
	/**
	 * create new user Action
	 */
	public function createAction()
    {
    	$this->init();
		
		if($this->getRequest()->isPost()):
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$selectedActivities = isset($form['admin_activity']) && is_array($form['admin_activity'])
				? array_filter($form['admin_activity'], function($value){ return (string)$value !== '' && (string)$value !== '0'; })
				: array();
			$selectedLocations = isset($form['admin_location']) && is_array($form['admin_location'])
				? array_filter($form['admin_location'], function($value){ return (string)$value !== '' && (string)$value !== '0'; })
				: array();

			if (count($selectedActivities) < 1 || count($selectedLocations) < 1):
				return new ViewModel(array(
					'title'		         => 'Create New User',
					'permissionObj'      => $this->_permissionObj,
					'formData'           => $form,
					'formError'          => 'Please select at least one Assign Activity and one Assign Administrative Location.',
				));
			endif;

			/** Generate Password **/
			$dynamicSalt = $this->_password->generateDynamicSalt();
			$staticSalt = $this->_password->getStaticSalt();
			$generatedPassword =  $this->_password->generatePassword();
			$password = $this->_password->encryptPassword($staticSalt, $generatedPassword, $dynamicSalt);

			$role = (sizeof($form['role'])<1)?array('0'):$form['role'];
			$role = implode(',',$role);
			$admin_location = (sizeof($form['admin_location'])<1)?array('0'):$form['admin_location'];
			$admin_location = implode(',',$admin_location);
			$admin_activity = (sizeof($form['admin_activity'])<1)?array('0'):$form['admin_activity'];
			$admin_activity = implode(',',$admin_activity);

			$location_type_id = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($form['location'],'location_type');

			$employee_dtls = $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('cid'=>$form['cid']));
			$employee_id = (sizeof($employee_dtls)==1)?$employee_dtls[0]['id']:0;
			$fullName = isset($form['full_name']) ? trim($form['full_name']) : ((isset($form['name'])) ? trim($form['name']) : '');

			$data = array(
				'cid'             => $form['cid'],
				'dob'             => $form['dob'],
				'name'            => $fullName,
				'email'           => $form['email'],
				'mobile'          => $form['mobile'],
				'role'            => $role,
				'password'        => $password,
				'salt'	          => $dynamicSalt,
				'location_type'   => $location_type_id,
				'region'          => $form['region'],
				'location'        => $form['location'],
				'admin_location'  => $admin_location,
				'admin_activity'  => $admin_activity,
				'employee'        => $employee_id,
				'status'          => '1',
				'author'          => $this->_author,
				'created'         => $this->_created,
				'modified'        => $this->_modified
			);
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data);
			if($result > 0):
				$notify_msg = "Your user account is created and registered in the system. Please find your sign in credentails below: <br><br>Username: ".$form['email']." or ".$form['mobile']."<br> Password: ".$generatedPassword;
				/*$mail = array(
					'email'    => $form['email'],
					'name'     => $fullName,
					'subject'  => 'BhutanPost-ERP: New User Account Credentails', 
					'message'  => $notify_msg,
					'cc_array' => [],
				);
				$this->EmailPlugin()->sendmail($mail);*/
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully created new user and user password sent to ".$form['email']);	 	             
				return $this->redirect()->toRoute('user', array('action' => 'view', 'id'=>$result));
			else:
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to create new user."); 
				return $this->redirect()->toRoute('user');
			endif;
		endif;

		return new ViewModel(array(
			'title'		         => 'Create New User',
			'permissionObj'      => $this->_permissionObj,
			'formData'           => array(),
			'formError'          => '',
			
		));  		
	}
	/**
	 * Get User CID Details Action
	 */
	public function getuserciddtlAction()
	{   
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		$form = $this->getRequest()->getPost();
		$cid_no = $form['cid'];
		
		$url = rtrim($this->_config['ditt_api_census'], '/');
		$census_url = $url . "/census-api/final_DCRC_API/citizenAPI/index.php";
		$data = array(
			'cid' => $cid_no,
		);
		$records = $this->ApiPlugin()->sendApiData($census_url,$data);
		if(isset($records)){
			foreach($records as $row);
			if(!empty ( $row['lastName'] )){
				$full_name = (isset($row['middleName']))?$row['firstName']." ".$row['middleName']." ".$row['lastName']:$row['firstName']." ".$row['lastName'];
			}else{
				$full_name = (isset($row['middleName']))?$row['firstName']." ".$row['middleName']:$row['firstName'];
			}
			$dob = strtr($row['dob'], '/', '-');
			$dob = date('Y-m-d', strtotime($dob));
			echo json_encode(array(
				'cid'     => $row['cid'],
				'name'    => $full_name,
				'dob'     => $dob,
			));
		}else{
			echo json_encode(array(
				'message' => "<span style='color:red;font-size:12px;'>". $cid_no. " does not exist in Census Database.</span>",
			));
		}
		exit;
	}
	/**
	 * Get locations via region
	 */
	public function getlocationviaregionAction()
	{		
		$this->_permissionObj =  $this->PermissionPlugin();
		$form = $this->getRequest()->getPost();
		$region = $form['region'];
		
		$locations = $this->_permissionObj->getlocation($region);
		
		$location = "<option value=''></option>";
		foreach($locations as $row1):
			$location.="<option value='".$row1['id']."'>".$row1['location']."</option>";
		endforeach;
		
		echo json_encode(array(
				'location' => $location,
		));
		exit;
	}
	/**
	 * check validity of a field action 
	 */
	public function getvalidfieldAction(){
		$form = $this->getRequest()->getPost();
		switch($form['type']):
			case 'cid':
				if($form['user_id']):
					$old_value = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'],'cid');
					if($form['cid'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('cid',$form['cid']);
					endif;
				else:
					$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('cid',$form['cid']);
				endif;
			break;
			case 'email':
				if($form['user_id']):
					$old_value = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'],'email');
					if($form['email'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('email',$form['email']);
					endif;
				else:
					$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('email',$form['email']);
				endif;
			break;
			case 'mobile':
				if($form['user_id']):
					$old_value = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'],'mobile');
					if($form['mobile'] == $old_value):
						$check = true;
					else:
						$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('mobile',$form['mobile']);
					endif;
				else:
					$check = $this->getDefinedTable(Administration\UsersTable::class)->checkAvailability('mobile',$form['mobile']);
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
	/**
	 * view Action-- to view detail of particular user
	 */
	public function viewAction()
	{  
	 	$this->init();
		
		return new ViewModel(array(
				'title'	            => 'View User Details',
				'users'             => $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id),
				'rolesObj'          => $this->getDefinedTable(Acl\RolesTable::class),
				'regionObj'         => $this->getDefinedTable(Administration\RegionTable::class),
				'locationObj'       => $this->getDefinedTable(Administration\LocationTable::class),
				'activityObj'       => $this->getDefinedTable(Administration\ActivityTable::class),
				
		));
	}
	/**
	 * update user Action
	 */
	public function updateAction()
    {
    	$this->init();

		$login_role_array = explode(',',$this->_user->role);
		$disabled = (sizeof(array_intersect($login_role_array,array(100,99)))>0)?'':'disabled';
		
		if($this->getRequest()->isPost()):
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			if($disabled=='disabled'):
				$data = array(
					'id'              => $form['user_id'],
					'email'           => $form['email'],
					'mobile'          => $form['mobile'],
					'author'          => $this->_author,
					'modified'        => $this->_modified
				);
			else:
				$role = (sizeof($form['role'])<1)?array('0'):$form['role'];
				$role = implode(',',$role);
				$admin_location = (sizeof($form['admin_location'])<1)?array('0'):$form['admin_location'];
				$admin_location = implode(',',$admin_location);
				$admin_activity = (sizeof($form['admin_activity'])<1)?array('0'):$form['admin_activity'];
				$admin_activity = implode(',',$admin_activity);

				$location_type_id = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($form['location'],'location_type');

				$employee_dtls = $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('cid'=>$form['cid']));
				$employee_id = (sizeof($employee_dtls)==1)?$employee_dtls[0]['id']:0;

				$data = array(
					'id'              => $form['user_id'],
					'cid'             => $form['cid'],
					'dob'             => $form['dob'],
					'name'            => $form['name'],
					'email'           => $form['email'],
					'mobile'          => $form['mobile'],
					'role'            => $role,
					'location_type'   => $location_type_id,
					'region'          => $form['region'],
					'location'        => $form['location'],
					'admin_location'  => $admin_location,
					'admin_activity'  => $admin_activity,
					'employee'        => $employee_id,
					'author'          => $this->_author,
					'modified'        => $this->_modified
				);
			endif;
			$this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data);
			if($result > 0):	
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully updated user details.");
			else:
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("error^ Failed to update user details.");
			endif;
			return $this->redirect()->toRoute('user', array('action' => 'view', 'id'=>$form['user_id']));
		endif;
		return new ViewModel(array(
			'title'		         => 'Update User Details',
			'permissionObj'      => $this->_permissionObj,
			
			'users'              => $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id),
			'disabled'           => $disabled,
		));  		
	}
	/**
	 * changestatus Action -- activate or block the user
	 * has no view
	 **/
	public function changestatusAction()
	{
	    $this->init();
	    
		$pre_status = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_id, $column='status'); 
		$status = ($pre_status == '1')?'0':'1';
		$data = array( 
			'id'		=> $this->_id,
			'status' 	=> $status,
		);
		$this->_connection->beginTransaction();
		$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data);
		$status_msg = ($status == '1')?'Active':'Blocked';
		if($result > 0):	
			$this->_connection->commit();
			$this->flashMessenger()->addMessage("success^ Successfully changed status to ".$status_msg.".");
		else:
			$this->_connection->rollback();
			$this->flashMessenger()->addMessage("error^ Failed to change user status.");
		endif;
		return $this->redirect()->toRoute('user',array('action'=>'users'));
	}
	
	/**
	 * changepwd Action -- to change user password
	 */
	public function changepwdAction()
	{
	    $this->init();
		if ($this->getRequest()->isPost()):
			$form = $this->getRequest()->getPost();
			$staticSalt = $this->_password->getStaticSalt();
			$old_password_db = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'], $column='password');
			$old_salt = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($form['user_id'], $column='salt');
			$old_password_form = $this->_password->encryptPassword(
					$staticSalt,
					$form['current_password'],
					$old_salt
			);
				
			if($old_password_db == $old_password_form):
				if($form['new_password'] == $form['confirm_password']):
					$dynamicSalt = $this->_password->generateDynamicSalt();
					$password = $this->_password->encryptPassword(
							$staticSalt,
							$form['new_password'],
							$dynamicSalt
					);
					$data = array(
							'id'		=> $form['user_id'],
							'password'	=> $password,
							'salt'		=> $dynamicSalt,
					);
					$this->_connection->beginTransaction();
					$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data);
					if($result > 0):	
						$this->_connection->commit();
						$this->flashMessenger()->addMessage("success^ Successfully changed user password");
					else:
						$this->_connection->rollback();
						$this->flashMessenger()->addMessage("error^ Failed to change user password.");
					endif;
				else:
					$this->flashMessenger()->addMessage("error^ New Password and Confirmed Password doesn't match.");
				endif;
			else:
				$this->flashMessenger()->addMessage("error^ The current password you have entered is incorrect.");
			endif;
			return $this->redirect()->toRoute('user', array('action' => 'view', 'id'=>$form['user_id']));
		endif; 
		$ViewModel = new ViewModel(array(
				'title' => 'Change Password',
				'users' => $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id),
		));
		$ViewModel->setTerminal(true);
		return $ViewModel;
	}
	/**START NDI INTEGRATION - V1.2 */
	/**
	 * Revoke or suspend an NDI user
	 * Supports both old (legacy) and new (V1.2 service-based) approaches
	 * Configure which method to use in config/ndi.config.php -> 'revoke_method'
	 */
	public function revokeAction()
	{
		$this->init();
		
		$config = $this->getServiceLocator()->get('config');
		$ndiConfig = $config['ndi'] ?? [];
		$revokeMethod = $ndiConfig['revoke_method'] ?? 'service'; // 'service' or 'legacy'

		// Use new service-based approach (V1.2)
		if ($revokeMethod === 'service') {
			return $this->revokeActionService();
		}

		// Use legacy approach (old hardcoded credentials)
		return $this->revokeActionLegacy();
	}

	/**
	 * New V1.2 service-based revocation
	 * Recommended for production
	 */
	private function revokeActionService()
	{
		// Get NDI User Service
		$ndiUserService = $this->getServiceLocator()->get('Auth\\Service\\NdiUserService');
		$ndiUserTable = $this->getDefinedTable(Administration\NdiuserTable::class);
		$usersTable = $this->getDefinedTable(Administration\UsersTable::class);
		$logger = $this->getServiceLocator()->get('Laminas\Log');

		if ($this->getRequest()->isPost()) {
			try {
				$form = $this->getRequest()->getPost();

				// Validate required fields
				$requiredFields = ['revocation_id', 'user_id', 'revoke_id', 'revocation_status'];
				foreach ($requiredFields as $field) {
					if (!isset($form[$field]) || empty($form[$field])) {
						throw new \Exception('Missing required field: ' . $field);
					}
				}

				$revocationId = $form['revocation_id'];
				$userId = $form['user_id'];
				$revokeId = $form['revoke_id'];
				$revocationStatus = strtoupper($form['revocation_status']); // Convert to UPPERCASE (V1.2)

				// Validate status per V1.2 spec
				$allowedStatuses = ['ACTIVE', 'SUSPENDED', 'REVOKED'];
				if (!in_array($revocationStatus, $allowedStatuses)) {
					throw new \Exception('Invalid revocation status: ' . $revocationStatus);
				}

				// Call NDI API via service
				$ndiResponse = $ndiUserService->revokeUser(
					$revocationId,
					$userId,
					$revocationStatus,
					[
						'system_user_id' => $userId,
						'initiated_by' => $this->getServiceLocator()->get('AuthService')->getIdentity()->id ?? 'system',
						'timestamp' => date('Y-m-d H:i:s')
					]
				);

				// Update local database if NDI operation succeeded
				if ($ndiResponse['success']) {
					$updateData = [
						'id' => $revokeId,
						'status' => $revocationStatus,
						'ndi_response' => json_encode($ndiResponse['ndi_response']),
						'updated_at' => date('Y-m-d H:i:s')
					];

					$ndiUserTable->save($updateData);

					// Audit log
					try {
						$auditTable = $this->getDefinedTable('Administration\AuditLogTable');
						$auditTable->save([
							'event_type' => 'ndi_user_revoked',
							'user_id' => $userId,
							'event_data' => json_encode([
								'revocation_id' => $revocationId,
								'status' => $revocationStatus,
								'method' => 'service',
								'ndi_response' => $ndiResponse['ndi_response']
							]),
							'timestamp' => date('Y-m-d H:i:s'),
							'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
						]);
					} catch (\Exception $e) {
						$logger->warn('Failed to log audit event: ' . $e->getMessage());
					}

					$this->flashMessenger()->addMessage(
						'success^ User credential status changed to ' . ucfirst(strtolower($revocationStatus))
					);
				}

				return $this->redirect()->toRoute('user', [
					'action' => 'view',
					'id' => $userId
				]);

			} catch (\Exception $e) {
				$logger->err('NDI revocation error: ' . $e->getMessage());
				$this->flashMessenger()->addMessage(
					'error^ Revocation failed: ' . $e->getMessage()
				);

				return $this->redirect()->toRoute('user', [
					'action' => 'view',
					'id' => isset($form['user_id']) ? $form['user_id'] : 0
				]);
			}
		}

		// GET request - show revocation form
		$userId = $this->params()->fromRoute('id');
		try {
			$user = $usersTable->get($userId);
			$ndiUser = $ndiUserTable->selectByUserId($userId);

			return new ViewModel([
				'title' => 'Revoke/Suspend NDI User (Service Method)',
				'user' => $user,
				'ndiUser' => $ndiUser,
				'method' => 'service',
				'statusOptions' => [
					'REVOKED' => 'Revoke (Permanent)',
					'SUSPENDED' => 'Suspend (Temporary)',
					'ACTIVE' => 'Resume (Reactivate)'
				]
			]);

		} catch (\Exception $e) {
			$this->flashMessenger()->addMessage('error^ User not found');
			return $this->redirect()->toRoute('user', ['action' => 'index']);
		}
	}

	/**
	 * Legacy revocation method (old approach with hardcoded credentials)
	 * Kept for backward compatibility
	 * 
	 * @deprecated Use revokeActionService() instead
	 */
	private function revokeActionLegacy()
	{
		$ndiUserTable = $this->getDefinedTable(Administration\NdiuserTable::class);
		$usersTable = $this->getDefinedTable(Administration\UsersTable::class);
		$logger = $this->getServiceLocator()->get('Laminas\Log');

		$webhookPayload = [
			'authentication' => [
				'type' => 'OAuth2',
				'version' => 'v1',
				'data' => [
					'url' => 'https://staging.bhutanndi.com/authentication/v1/authenticate',
					'grant_type' => 'client_credentials',
					'client_id' => getenv('NDI_CLIENT_ID'),
					'client_secret' => getenv('NDI_CLIENT_SECRET'),
				]
			]
		];

		$accessToken = $this->authenticateLegacy($webhookPayload['authentication']['data']);

		if ($this->getRequest()->isPost()) {
			try {
				$form = $this->getRequest()->getPost();

				$revocation_id = $form['revocation_id'] ?? null;
				$userID = $form['user_id'] ?? null;
				$revoketo = strtoupper($form['revocation_status'] ?? '');
				$revoke_id = $form['revoke_id'] ?? null;

				if (!$revocation_id || !$userID || !$revoketo) {
					throw new \Exception('Missing required form fields');
				}

				$webhookClient = new HttpClient();
				$webhookClient->setHeaders([
					'Content-Type' => 'application/json',
					'Authorization' => 'Bearer ' . $accessToken
				]);
				$webhookClient->setMethod(HttpRequest::METHOD_POST);
				$webhookClient->setUri('https://demo-client.bhutanndi.com/issuer/v1/revoke_suspend?status=' . urlencode($revoketo) . '&revocationId=' . urlencode($revocation_id));
				$webhookClient->setRawBody(json_encode($webhookPayload));

				$webhookResponse = $webhookClient->send();
				
				if ($webhookResponse->isSuccess()) {
					$result = json_decode($webhookResponse->getBody(), true);
					if ($result) {
						$data = [
							'id' => $revoke_id,
							'status' => $revoketo,
							'updated_at' => date('Y-m-d H:i:s')
						];
						$ndiUserTable->save($data);

						// Audit log
						try {
							$auditTable = $this->getDefinedTable('Administration\AuditLogTable');
							$auditTable->save([
								'event_type' => 'ndi_user_revoked',
								'user_id' => $userID,
								'event_data' => json_encode([
									'revocation_id' => $revocation_id,
									'status' => $revoketo,
									'method' => 'legacy',
									'ndi_response' => $result
								]),
								'timestamp' => date('Y-m-d H:i:s'),
								'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
							]);
						} catch (\Exception $e) {
							$logger->warn('Failed to log audit event: ' . $e->getMessage());
						}

						$this->flashMessenger()->addMessage(
							'success^ User credential status changed to ' . ucfirst(strtolower($revoketo))
						);
					}
				} else {
					throw new \Exception('NDI API returned status: ' . $webhookResponse->getStatusCode());
				}

				return $this->redirect()->toRoute('user', [
					'action' => 'view',
					'id' => $userID
				]);

			} catch (\Exception $e) {
				$logger->err('NDI revocation error (legacy): ' . $e->getMessage());
				$this->flashMessenger()->addMessage(
					'error^ Revocation failed: ' . $e->getMessage()
				);

				return $this->redirect()->toRoute('user', [
					'action' => 'view',
					'id' => isset($form['user_id']) ? $form['user_id'] : 0
				]);
			}
		}

		// GET request - show revocation form
		$userId = $this->params()->fromRoute('id');
		try {
			$user = $usersTable->get($userId);
			$ndiUser = $ndiUserTable->selectByUserId($userId);

			return new ViewModel([
				'title' => 'Revoke/Suspend NDI User (Legacy Method)',
				'user' => $user,
				'ndiUser' => $ndiUser,
				'method' => 'legacy',
				'statusOptions' => [
					'REVOKED' => 'Revoke (Permanent)',
					'SUSPENDED' => 'Suspend (Temporary)',
					'ACTIVE' => 'Resume (Reactivate)'
				]
			]);

		} catch (\Exception $e) {
			$this->flashMessenger()->addMessage('error^ User not found');
			return $this->redirect()->toRoute('user', ['action' => 'index']);
		}
	}
      /**
       * New authentication via NdiAuthService (V1.2)
       * Recommended approach
       */
      private function authenticate($authData)
      {
          $ndiAuthService = $this->getServiceLocator()->get('Auth\\Service\\NdiAuthService');
          return $ndiAuthService->authenticate();
      }

      /**
       * Legacy authentication method (old direct API call)
       * Kept for backward compatibility
       * 
       * @deprecated Use NdiAuthService instead
       */
      private function authenticateLegacy($authData)
      {
          $authClient = new HttpClient();
          $authClient->setHeaders(['Content-Type' => 'application/json']);
          $authClient->setMethod(HttpRequest::METHOD_POST);
          $authClient->setUri($authData['url']);
          $authClient->setRawBody(json_encode($authData));
          $authResponse = $authClient->send();
          if ($authResponse->isSuccess()) {
              $authResult = json_decode($authResponse->getBody(), true);
              return $authResult['access_token'];
          } else {
              $error = $authResponse->getBody();
              return null;
          }
      }
	/**END NDI INTEGRATION - V1.2 */

	/**
     * Confirm current password
     */
	public function checkpwdAction()
	{
		$this->init();
		$form = $this->getRequest()->getPost();
		$user_id = $form['user_id'];
		$password = $form['current_password'];
		$salt = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($user_id,'salt');
		$staticSalt = $this->_password->getStaticSalt();
		$encryptedPassword = $this->_password->encryptPassword($staticSalt, $password, $salt);

		$current_pwd = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($user_id, $column ="password");
		
		if($current_pwd==$encryptedPassword):
			$check = TRUE;
		else:
			$check = FALSE;
		endif;
		echo json_encode(array(
			'valid' => $check,
		));
		exit;
	}
	 	public function resetpwdAction()
	{
		$this->init();
		
		$users = $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id);
		foreach($users as $row);
		$dynamicSalt = $this->_password->generateDynamicSalt();
		$staticSalt = $this->_password->getStaticSalt();
		$generatedPassword = $this->_password->generatePassword();
		$password = $this->_password->encryptPassword($staticSalt, $generatedPassword, $dynamicSalt); 
			
		$data = array(
			'id'		=> $this->_id,
			'password' 	=> $password,
			'salt'	    => $dynamicSalt,
		);
		$this->_connection->beginTransaction();
		$result = $this->getDefinedTable(Administration\UsersTable::class)->save($data);
		if($result > 0):
			$notify_msg = "You have requested for password reset. Please find your new password below: <br><br> New Password: ".$generatedPassword;
			$mail = array(
				'email'    => $row['email'],
				'name'     => $row['name'],
				'subject'  => 'DIMS-System: Password Reset', 
				'message'  => $notify_msg,
				'cc_array' => [],
			);
			$this->EmailPlugin()->sendmail($mail);
			$this->_connection->commit();
			$this->flashMessenger()->addMessage("success^ Successfully reset the user password and new password sent to ".$row['email']);
		else:
			$this->_connection->rollback();
			$this->flashMessenger()->addMessage("error^ Failed to reset user password.");
		endif;
		return $this->redirect()->toRoute('user', array('action' => 'view', 'id'=>$this->_id));
	}
	/**
	 * user activity of the user
	 */
	public function useractivityAction()
	{
		$this->init();
		$activitylogs = $this->getDefinedTable(Acl\ActivityLogTable::class)->get(array('author' => $this->_id));
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($activitylogs));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(25);
		$paginator->setPageRange(8);
		return new ViewModel(array(
				'title'          => 'Recent Activity',
				'paginator'      => $paginator,
				'page'           => $page,
				'processObj'     => $this->getDefinedTable(Acl\ProcessTable::class),
				'users'          => $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id),
		));
	}
	/**
	 * notifications of the user
	 */
	public function notificationAction()
	{
		$this->init();
		$notifications = $this->getDefinedTable(Acl\NotifyTable::class)->get(array('n.user' => $this->_id));
		$paginator = new \Laminas\Paginator\Paginator(new \Laminas\Paginator\Adapter\ArrayAdapter($notifications));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(25);
		$paginator->setPageRange(8);
		return new ViewModel(array(
				'title'          => 'Notifications',
				'paginator'      => $paginator,
				'page'           => $page,
				'processObj'     => $this->getDefinedTable(Acl\ProcessTable::class),
				'users'          => $this->getDefinedTable(Administration\UsersTable::class)->get($this->_id),
		));
	}
}