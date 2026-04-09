<?php
/**
 * yaezer
 */
namespace Hr\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model As Acl;
use Hr\Model As Hr;
use Administration\Model As Administration;
class WaitinglistController extends AbstractActionController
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
     
	public function indexAction()
	{
		$this->init();

		$location_from_user = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_login_id, 'location');
		$adminLocationRaw = (string)$this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_login_id, 'admin_location');
		$locationPermit = isset($this->_permission['location_permit']) ? $this->_permission['location_permit'] : '-1';
		$permittedLocationIds = array();

		if($adminLocationRaw !== ''):
			foreach(explode(',', $adminLocationRaw) as $adminLocation):
				$adminLocation = trim((string)$adminLocation);
				if($adminLocation !== '' && $adminLocation !== '-1' && $adminLocation !== '0'):
					$permittedLocationIds[] = $adminLocation;
				endif;
			endforeach;
		endif;

		if(sizeof($permittedLocationIds) < 1 && is_array($locationPermit)):
			foreach($locationPermit as $permitLocation):
				$permitLocation = trim((string)$permitLocation);
				if($permitLocation !== '' && $permitLocation !== '-1' && $permitLocation !== '0'):
					$permittedLocationIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(sizeof($permittedLocationIds) < 1 && is_string($locationPermit) && $locationPermit !== ''):
			// If locationPermit is -1, allow all locations
			if(trim($locationPermit) === '-1') {
				$permittedLocationIds = ['-1'];
			} else {
				foreach(explode(',', $locationPermit) as $permitLocation):
					$permitLocation = trim((string)$permitLocation);
					if($permitLocation !== '' && $permitLocation !== '-1' && $permitLocation !== '0'):
						$permittedLocationIds[] = $permitLocation;
					endif;
				endforeach;
			}
		elseif(sizeof($permittedLocationIds) < 1 && is_numeric($locationPermit) && (string)$locationPermit !== '0'):
			if((string)$locationPermit === '-1') {
				$permittedLocationIds = ['-1'];
			} else {
				$permittedLocationIds[] = (string)$locationPermit;
			}
		endif;

		$permittedLocationIds = array_values(array_unique($permittedLocationIds));
		if(sizeof($permittedLocationIds) < 1 && !empty($location_from_user)):
			$permittedLocationIds[] = (string)$location_from_user;
		endif;

		$waitingWhere = array('tsenzin' => 'no');
		$tsenzinYesWhere = array('tsenzin' => 'yes');

		// If permittedLocationIds is only -1, do not filter by location (access all)
		if(!(count($permittedLocationIds) === 1 && $permittedLocationIds[0] === '-1')) {
			if(sizeof($permittedLocationIds) > 0) {
				$waitingWhere['location'] = $permittedLocationIds;
				$tsenzinYesWhere['location'] = $permittedLocationIds;
			}
		}
	
		
		$registration = $this->getDefinedTable(Hr\RegistrationTable::class)->get(['id']);
		
		$total_registered_tsenzin = 0;
		if ($registration && isset($registration[0]['total_registered_tsenzin'])) {
			$total_registered_tsenzin = (int) $registration[0]['total_registered_tsenzin'];
		}
	
		
		$tsenzinYes = $this->getDefinedTable(Hr\EmployeeTable::class)->get($tsenzinYesWhere);
	
		$tsenzin_yes_count = count($tsenzinYes);
	
		
		$hide = false;
		if ($total_registered_tsenzin > 0 && $tsenzin_yes_count >= $total_registered_tsenzin)
		{
			$hide = true;
		}
	
		return new ViewModel([
			'title'       => 'Master',
			'waitinglist' => $this->getDefinedTable(Hr\EmployeeTable::class)->get($waitingWhere),
			//'hide'  => $hide,
		]);
	}
	public function viewwaitinglistAction()
	{
		$this->init();	
	
		$emp_id = $this->_id;
		$request = $this->getRequest();
		if ($request->isPost()) {
			$form = array_merge_recursive(
				$request->getPost()->toArray(),
				$request->getFiles()->toArray()
			);
			$emp_id = $form['emp_id'];
	
			// fetch employee (keeping your logic)
			$employee = $this->getDefinedTable(Hr\EmployeeTable::class)->get($emp_id);
			foreach ($employee as $emp);
			$data = array(
				'id'        => $emp_id,
				'tsenzin'   => 'yes',
				'tsenzin_location' => (isset($emp['location']) && $emp['location'] !== '' ? $emp['location'] : null),
				'tsenzin_year' => !empty($form['tsenzin_year']) ? $form['tsenzin_year'] : date('Y'),
				'tsenzin_no' => isset($form['tsenzin_no']) ? $form['tsenzin_no'] : '',
				'dharma_name' => isset($form['dharma_name']) ? $form['dharma_name'] : '',
			);
			$results = $this->getDefinedTable(Hr\EmployeeTable::class)->save($data);
			if ($results > 0) {
			$process = 413;
			$process_id = $results;
			$applicationNO = $emp_id;
			$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
            $file = $form['uploadfile'];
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
				$this->flashMessenger()->addMessage("success^ Registered successfully");
			} else {
				$this->flashMessenger()->addMessage("error^ Failed to Register");
			}   
	
			return $this->redirect()->toRoute('employee', ['action' => 'view', 'id' => $emp_id]);
		}
	
		return new ViewModel( array(
			'id' => $this->_id,
			'title' => 'Add Monk to List',
			'id'    => $emp_id,
			'detail'=>$this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'waitings' => $this->getDefinedTable(Hr\EmployeeTable::class)->getAll(),
			'student'=>$this->getDefinedTable(Hr\EmployeeTable::class),
			'employee'=>$this->getDefinedTable(Hr\EmployeeTable::class)->get($this->_id),
			'locObj' =>$this->getDefinedTable(Administration\LocationTable::class),
		) );
		
		$ViewModel->setTerminal(false);
		return $ViewModel;
	}

    }
