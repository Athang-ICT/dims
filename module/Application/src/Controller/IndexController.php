<?php
/**
 * chophel@athang.com
 * @see       https://github.com/laminas/laminas-mvc-skeleton for the canonical source repository
 * @copyright https://github.com/laminas/laminas-mvc-skeleton/blob/master/COPYRIGHT.md
 * @license   https://github.com/laminas/laminas-mvc-skeleton/blob/master/LICENSE.md New BSD License
 */

declare(strict_types=1);

namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Interop\Container\ContainerInterface;
use Laminas\Authentication\AuthenticationService;
use Acl\Model as Acl;
use Academic\Model As Academic;
use Hr\Model As Hr;
use Administration\Model as Administration;

class IndexController extends AbstractActionController
{
    private   $_container;
	protected $_table; 		// database table 
    protected $_user; 		// user detail
    protected $_login_id; 	// logined user id
    protected $_login_role; // logined user role
	protected $_login_location; // logined user location
    protected $_author; 	// logined user id
    protected $_created; 	// current date to be used as created dated
    protected $_modified; 	// current date to be used as modified date
    protected $_config; 	// configuration details
    protected $_dir; 		// default file directory
    protected $_id; 		// route parameter id, usally used by crude
    protected $_auth; 		// checking authentication
    protected $_highest_role;// highest user role
    protected $_lowest_role;// loweset user role
	protected $_permissionObj; // permission plugin instance
	protected $_permission;   // computed permission details

    public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
	/**
	 * Zend Default TableGateway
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
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
	         	return $this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		if(!isset($this->_user)) {
		    $this->_user = $identity ?: $this->_auth->getIdentity();
			if (is_array($this->_user)) {
				$this->_user = (object) $this->_user;
			}
		}
		if(!is_object($this->_user)) {
			return $this->redirect()->toRoute('auth', array('action' => 'login'));
		}
		if(!isset($this->_login_id)){
			$this->_login_id = $this->_user->id ?? null;
		}
		if(!isset($this->_login_role)){
			$this->_login_role = $this->_user->role ?? null;
		}
		if(!isset($this->_login_location)){
			$this->_login_location = $this->_user->location ?? null;
		}
		if(!isset($this->_highest_role)){
			$this->_highest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMax($column='id');  
		}
		if(!isset($this->_lowest_role)){
			$this->_lowest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMin($column='id'); 
		}
		if(!isset($this->_author)){
			$this->_author = $this->_user?->id;  
		}
		$this->_id = $this->params()->fromRoute('id');
		$this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');

		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
		return null;
	}

    public function indexAction()
    {
		$this->init();
		switch($this->_login_role){
			case 2:
				case 3: return $this->redirect()->toRoute('application', array('action'=>'panel3'));
				break;
					case 4: 
					
			case 5: return $this->redirect()->toRoute('application', array('action'=>'panel2'));
			        break;
				case 6:
					case 7:
						case 8: return $this->redirect()->toRoute('application', array('action'=>'panel1'));
						break;
			case 99:
				case 100: return $this->redirect()->toRoute('application', array('action'=>'panel1'));
						break;
			default: return $this->redirect()->toRoute('application', array('action'=>'panel1'));
					break;
		}
    }
	/**
	 * Admin Panel -- Administrator & System Manager
	 */
	public function panel1Action()
	{
		try {
			$redirect = $this->init();
			if ($redirect) return $redirect;

			$userid = $this->_user?->id ?? null;
			if (!$userid) {
				return $this->redirect()->toRoute('auth', array('action' => 'login'));
			}

			$location_from_user = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($userid,'location');
			$org_level = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($location_from_user,'organization_level');
			$date = date('Y-m-d');
			$date_object = strtotime($date);
			$year = date("Y", $date_object);

			return new ViewModel(array(
				'title'              => 'Admin-Dashboard-Panel',
				'user_location'      => $location_from_user,
				'distinctyear'       => $year,
				'org_level'          => $org_level,
				'studentObj'         => $this->getDefinedTable(Academic\StudentTable::class),
				'resultObj'          => $this->getDefinedTable(Academic\ResultTable::class),
				'locationObj'        => $this->getDefinedTable(Administration\LocationTable::class),
				'employeeObj'        => $this->getDefinedTable(Hr\EmployeeTable::class),
				'dzongkhagObj'       => $this->getDefinedTable(Administration\DistrictTable::class),
				'standardObj'        => $this->getDefinedTable(Academic\ProgramTable::class),
				'organizationObj'    => $this->getDefinedTable(Administration\LocationTable::class),
				'positiontitleObj'   => $this->getDefinedTable(Hr\PositiontitleTable::class),
			));
		} catch (\Throwable $e) {
			error_log('[panel1Action] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
			error_log($e->getTraceAsString());
			$this->flashMessenger()->addMessage('error^ Dashboard is temporarily unavailable.');
			return $this->redirect()->toRoute('application', array('action' => 'panel3'));
		}
	}
	/**
	 * Admin Panel -- Administrator & System Manager
	 */
	public function panel2Action()
	{
		$redirect = $this->init();
		if ($redirect) return $redirect;
		$userid= $this->_user?->id;  
		$location_from_user =$this->getDefinedTable(Administration\UsersTable::class)->getColumn($userid,'location');
		$org_level =$this->getDefinedTable(Administration\LocationTable::class)->getColumn($location_from_user,'organization_level');
		$standard= $this->getDefinedTable(Academic\ProgramTable::class)->get(array('level' =>$org_level));
	    $date= date('Y-m-d');
		$date_object= strtotime($date);
		$year = date("Y", $date_object);
		return new ViewModel(array(
			'title'              => 'Dashboard-Panel-2',
			'user_location'      =>$location_from_user,
			'distinctyear'      =>$year,
            'org_level'         => $org_level,
			'studentObj'         =>$this->getDefinedTable(Academic\StudentTable::class), 
			'resultObj'          =>$this->getDefinedTable(Academic\ResultTable::class),
			'locationObj'        =>$this->getDefinedTable(Administration\LocationTable::class),
			//'employeeObj'      =>$this->getDefinedTable(Hr\EmployeeTable::class),
			'standardObj'        =>$this->getDefinedTable(Academic\ProgramTable::class), 
			'organizationObj'    =>$this->getDefinedTable(Administration\LocationTable::class),
		));
	}
	/**
	 * M&E Panel 
	 */
	public function panel3Action()
	{
		$redirect = $this->init();
		if ($redirect) return $redirect;
		$userid= $this->_user?->id;  
		$location_from_user =$this->getDefinedTable(Administration\UsersTable::class)->getColumn($userid,'location');
		$adminLocationRaw = (string)$this->getDefinedTable(Administration\UsersTable::class)->getColumn($userid,'admin_location');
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
		elseif(sizeof($permittedLocationIds) < 1 && is_string($locationPermit) && $locationPermit !== '' && $locationPermit !== '-1'):
			foreach(explode(',', $locationPermit) as $permitLocation):
				$permitLocation = trim((string)$permitLocation);
				if($permitLocation !== '' && $permitLocation !== '-1' && $permitLocation !== '0'):
					$permittedLocationIds[] = $permitLocation;
				endif;
			endforeach;
		elseif(sizeof($permittedLocationIds) < 1 && is_numeric($locationPermit) && (string)$locationPermit !== '-1' && (string)$locationPermit !== '0'):
			$permittedLocationIds[] = (string)$locationPermit;
		endif;
		$permittedLocationIds = array_values(array_unique($permittedLocationIds));
		if(sizeof($permittedLocationIds) < 1 && !empty($location_from_user)):
			$permittedLocationIds[] = (string)$location_from_user;
		endif;
		$permittedLocations = (sizeof($permittedLocationIds) > 0)
			? $this->getDefinedTable(Administration\LocationTable::class)->get(array('id' => $permittedLocationIds))
			: array();
		$hrWhere = (sizeof($permittedLocationIds) > 0) ? array('location' => $permittedLocationIds) : array('location' => 0);
		$totalPeoplePermitted = $this->getDefinedTable(Hr\EmployeeTable::class)->getCount($hrWhere);
		$studentRows = (sizeof($permittedLocationIds) > 0)
			? $this->getDefinedTable(Hr\EmployeeTable::class)->getAllEmployee($permittedLocationIds, '-1')
			: array();
		$totalHrPermitted = 0;
		$maleHrPermitted = 0;
		$femaleHrPermitted = 0;
		$senHrPermitted = 0;
		$tsenzinHrPermitted = 0;
		$positionTitleWise = array();
		foreach($studentRows as $row):
			// Student count
			$positionTitle = isset($row['position_title']) ? strtolower(trim((string)$row['position_title'])) : '';
			$positionTitleId = isset($row['position_title_id']) ? (string)$row['position_title_id'] : '';
			$isStudent = (strpos($positionTitle, 'student') !== false) || ($positionTitleId === '14');
			if($isStudent):
				$totalHrPermitted++;
			endif;

			// Gender count
			$gender = isset($row['gender']) ? strtolower(trim((string)$row['gender'])) : '';
			if($gender === 'male' || $gender === '1'):
				$maleHrPermitted++;
			elseif($gender === 'female' || $gender === '0'):
				$femaleHrPermitted++;
			endif;

			// SEN count
			$sen = isset($row['sen']) ? strtolower(trim((string)$row['sen'])) : '';
			if($sen === '1' || $sen === 'yes'):
				$senHrPermitted++;
			endif;

			// Tsenzin count (no student check)
			$tsenzin = isset($row['tsenzin']) ? strtolower(trim((string)$row['tsenzin'])) : '';
			if($tsenzin === 'yes' || $tsenzin === '1'):
				$tsenzinHrPermitted++;
			endif;
		endforeach;
		arsort($positionTitleWise);
		$totalNonStudentsPermitted = max(0, (int)$totalPeoplePermitted - (int)$totalHrPermitted);
		$org_level =$this->getDefinedTable(Administration\LocationTable::class)->getColumn($location_from_user,'organization_level');
		$standard= $this->getDefinedTable(Academic\ProgramTable::class)->get(array('level' =>$org_level));
	    $date= date('Y-m-d');
		$date_object= strtotime($date);
		$year = date("Y", $date_object);
		return new ViewModel(array(
			'title'              => 'Dashboard-Panel-3',
			'user_location'      =>$location_from_user,
			'permitted_locations'=> $permittedLocations,
			'permitted_location_ids' => $permittedLocationIds,
			'total_people_permitted' => $totalPeoplePermitted,
			'total_hr_permitted' => $totalHrPermitted,
			'total_non_students_permitted' => $totalNonStudentsPermitted,
			'male_hr_permitted' => $maleHrPermitted,
			'female_hr_permitted' => $femaleHrPermitted,
			'sen_hr_permitted' => $senHrPermitted,
			'tsenzin_hr_permitted' => $tsenzinHrPermitted,
			'position_title_wise' => $positionTitleWise,
			'distinctyear'       =>$year,
            'org_level'          => $org_level,
			'studentObj'         =>$this->getDefinedTable(Academic\StudentTable::class), 
			'employeeObj'        =>$this->getDefinedTable(Hr\EmployeeTable::class),
			'resultObj'          =>$this->getDefinedTable(Academic\ResultTable::class),
			'locationObj'        =>$this->getDefinedTable(Administration\LocationTable::class),
			'districtObj'        =>$this->getDefinedTable(Administration\DistrictTable::class),
			'classstdObj'        =>$this->getDefinedTable(Academic\ClassStudentTable::class),
			'standardObj'        =>$this->getDefinedTable(Academic\ProgramTable::class), 
			'organizationObj'    =>$this->getDefinedTable(Administration\LocationTable::class),
		));
	}
	/**
	 * User Panel
	 */
	public function panel4Action()
	{
		$this->init();
		return new ViewModel(array(
			'title'             => 'Dashboard-Panel-4',
		));
	}
	/**
	 * Activity Log
	 */
	public function activitylogAction()
	{
		$this->init();
		
		$id = $this->params()->fromRoute('id');	
		$params = explode("-", (string) $id);
		$process = $params['0'];
		$process_id = $params['1'];		
		$activitylogs = $this->getDefinedTable(Acl\ActivityLogTable::class)->get(array('process'=>$process, 'process_id'=>$process_id));		
		
		$viewModel =  new ViewModel(array(
				'title'        => 'Activity Logs',
				'activitylogs' => $activitylogs,
				'usersObj'     => $this->getDefinedTable(Administration\UsersTable::class),
				'roleObj'      => $this->getDefinedTable(Acl\RolesTable::class),
		));
		$viewModel->setTerminal('false');
		return $viewModel;
	}
	/**
	 * Documentation
	 * User Manual
	 */
	public function documentationAction()
	{
		$this->init();
		return new ViewModel(array(
			'title' => 'Documentation',
		));
	}
	/**
	 *  DITT API
	 */
	public function censusAction()
	{
		$this->init();
		
		if(!$this->_auth->hasIdentity()):
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
         	$this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		$census_records = array();
		$family_records = array();
		if($this->getRequest()->isPost()){	
			$form = $this->getRequest()->getPost();
			
			$cid_no = $form['cidnumber'];
		    $url = rtrim($this->_config['ditt_api_census'], '/');
			$census_url = $url . "/census-api/final_DCRC_API/citizenAPI/index.php";
			
			$data = array(
				'cid' => $cid_no,
			);
			
			$census_records = $this->ApiPlugin()->sendApiData($census_url,$data);
			
			foreach($census_records as $census_record);
			//echo "<pre>";print_r($census_record);
			
			$url = rtrim($this->_config['ditt_api_census'], '/');
			$houseHoldNum = $census_record['householdNo'];
		    $family_url = $url . "/census-api/final_DCRC_API/familyAPI/index.php";
			$family_data = array(
				'house_hold_no' => $houseHoldNum,
			);
			
			$family_records = $this->ApiPlugin()->sendApiData($family_url,$family_data);
			//echo "<pre>";print_r($family_records);exit;
		}
		return new ViewModel(array(
			'title'	=> 'Check Census',
			'censusDetails' => $census_records,
			'familyDetails' => $family_records,
		));
	}
}