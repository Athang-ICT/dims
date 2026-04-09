<?php
/**
 * Plugin -- Permission Plugin
 * APL-DIMS(enhancement)-2025
 */
namespace Acl\Controller\Plugin;
 
use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
use Laminas\Db\Adapter\Adapter;    
use Laminas\Authentication\AuthenticationService;
use Laminas\Mvc\MvcEvent;
use Laminas\Http\Response;
use Interop\Container\ContainerInterface;

class PermissionPlugin extends AbstractPlugin{
	protected $_container;
	protected $dbAdapter;
	
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
	/**
	 * Permission Access
	 */
	public function permission(MvcEvent $e, $permission=NULL){
		$auth = new AuthenticationService();
		/** Get Database Adapter **/
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		if ($auth->hasIdentity()) {
			$identity = $auth->getIdentity();
			$login_id = $identity->id;

			$roleString = (string) $identity->role;
			$login_role_array = ($roleString === '') ? [] : explode(',', (string)$roleString);
			$login_role = (sizeof($login_role_array)>0)?$roleString:'0';

			$admin_location_string = (string) $identity->admin_location;
			$admin_location = ($admin_location_string === '') ? array(0) : explode(',', (string)$admin_location_string);

			$admin_activity_string = (string) $identity->admin_activity;
			$admin_activity = ($admin_activity_string === '') ? array(0) : explode(',', (string)$admin_activity_string);
		}else{
			$login_id = 0;
			$login_role = 1;
			$login_role_array = array();
			$admin_location = array(0);	
			$admin_activity = array(0);	
		}
		
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];
		
		/** Get Currently Accessed Resources **/
		$controller = $e->getTarget();
		$controllerClass = get_class($controller);
		$moduleName = strtolower(substr($controllerClass, 0, strpos($controllerClass, '\\')));
		
		$routeMatch = $e->getRouteMatch();
		$actionName = strtolower($routeMatch->getParam('action', 'not-found'));	/** get the action name **/
		
		$controllerName = $routeMatch->getParam('controller', 'not-found');	/** get the controller name **/
		$controllerName = explode("\\", (string)$controllerName);
		$controllerName = strtolower(array_pop($controllerName));
		$controllerName = substr($controllerName, 0, -10);
		
		$routeName = $routeMatch->getMatchedRouteName();
		$routeName = (strpos($routeName, '/') !== false)?substr($routeName, 0, strpos($routeName, "/")):$routeName;

		$routeParamID = $routeMatch->getParam('id');
		$routeParamID = ($routeParamID === null) ? array(0) : explode('_', (string)$routeParamID);
		$id = (int)$routeParamID[0];
		
		$aclQuery = "SELECT * FROM `sys_acl` WHERE `route`='".$routeName."' AND `controller`='".$controllerName."' AND `action`='".$actionName."' AND `resource` IN (SELECT `id` FROM `sys_modules` WHERE `module`='".$moduleName."')";
		//echo $aclQuery; exit;
		$acl_stmt = $this->dbAdapter->query($aclQuery);
		$acldetails = $acl_stmt->execute();
		foreach($acldetails as $arow);
		$acl_id = $arow['id'];
		if($arow['system']==0):
		$process_id = $arow['process'];
		$location_permit = '-1';
		$activity_permit = '-1';
		$onlyifcreator_permit = '-1';
		$status_permit = '-1';
		if(!in_array($highest_role,$login_role_array)){
			if($process_id>0):
				$processQuery = "SELECT * FROM `sys_process` WHERE `id`='".$process_id."'";
				$process_stmt = $this->dbAdapter->query($processQuery);
				$processdetails = $process_stmt->execute();
				$prow = null;
				foreach($processdetails as $row) {
				    $prow = $row;
				    break;
				}
				$table_name = $prow && isset($prow['table_name']) ? $prow['table_name'] : null;
				$roleScope = trim((string)$login_role);
				$roleScope = ($roleScope === '') ? '0' : $roleScope.",0";
				$roleprocessQuery = "SELECT * FROM `sys_role_process` WHERE `process`='".$process_id."' AND `role` IN (".$roleScope.")";
				$roleprocess_stmt = $this->dbAdapter->query($roleprocessQuery);
				$roleprocess = $roleprocess_stmt->execute();
				if($id != 0): /** start -- if id!=0 **/
					if (empty($table_name) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table_name)) {
						$response = $e -> getResponse();
						$response -> getHeaders() -> addHeaderLine('Location', $e -> getRequest() -> getBaseUrl() . '/404');
						$response -> setStatusCode(404);
						return;
					}
					$idQuery = "SELECT * FROM `".$table_name."` WHERE `id`=?";
					$idStmt = $this->dbAdapter->getDriver()->getConnection()->prepare($idQuery);
					$records = $idStmt->execute(array($id));
					if(sizeof($records)>0):
						if(sizeof($roleprocess)>0):
							$location_column = array();
							$activity_column = array();
							$onlyifcreator_column = array();
							$permission_column = array();
							$status_column = array();
							foreach($roleprocess as $rprow):
								array_push($location_column,$rprow['location']);
								array_push($activity_column,$rprow['activity']);
								array_push($onlyifcreator_column,$rprow['only_if_creator']);
								array_push($status_column,$rprow['status']);
								array_push($permission_column,$rprow['permission_level']);
							endforeach;
							$location_permit = (in_array("0",$location_column))?'-1':$admin_location;
							$activity_permit = (in_array("0",$activity_column))?'-1':$admin_activity;
							$onlyifcreator_permit = (in_array("0",$onlyifcreator_column))?'-1':$login_id;
							$status_permit = (in_array("0",$status_column))?'-1':$permission_column;
							
							$column_array = array();
							if($location_permit != '-1'): array_push($column_array,'location');endif;
							if($activity_permit != '-1'): array_push($column_array,'activity');endif;
							if($onlyifcreator_permit != '-1'): array_push($column_array,'author');endif;
							if($status_permit != '-1'): array_push($column_array,'status');endif;
							$column = '';
							for($i=0;$i<sizeof($column_array);$i++):
								$column .= $column_array[$i];
								$column .= ($i != sizeof($column_array)-1)?", ":"";
							endfor;
							if(sizeof($column_array)>0):
								if (empty($table_name) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table_name)) {
									$response = $e -> getResponse();
									$response -> getHeaders() -> addHeaderLine('Location', $e -> getRequest() -> getBaseUrl() . '/404');
									$response -> setStatusCode(404);
									return;
								}
								$Query = "SELECT `".$column."` FROM `".$table_name."` WHERE `id`=?";
								$Stmt = $this->dbAdapter->getDriver()->getConnection()->prepare($Query);
								$columndetails = $Stmt->execute(array($id));
								if(sizeof($columndetails)>0):
									foreach($columndetails as $crow);
									$check_array = array();
									if($location_permit != '-1'): $check = (in_array($crow['location'],$location_permit))?'1':'0'; array_push($check_array,$check);endif;
									if($activity_permit != '-1'): $check = (in_array($crow['activity'],$activity_permit))?'1':'0'; array_push($check_array,$check);endif;
									if($onlyifcreator_permit != '-1'): $check = (in_array($crow['author'],$onlyifcreator_permit))?'1':'0'; array_push($check_array,$check);endif;
									if($status_permit != '-1'): $check = (in_array($crow['status'],$status_permit))?'1':'0'; array_push($check_array,$check);endif;
									$data = array(
										'location_permit'      => $location_permit,
										'activity_permit'      => $activity_permit,
										'onlyifcreator_permit' => $onlyifcreator_permit,
										'status_permit'        => $status_permit,
										'column_data'          => $crow,
									);
									if(in_array('0',$check_array)):
										$response = $e -> getResponse();
										$response -> getHeaders() -> addHeaderLine('Location', $e -> getRequest() -> getBaseUrl() . '/404');
										$response -> setStatusCode(404);
									endif;
								else:
									$permission = array(
											'location_permit' => $location_permit,
											'activity_permit' => $activity_permit,
											'onlyifcreator_permit' => $onlyifcreator_permit,
											'status_permit' => $status_permit,
									);
									return $permission;
								endif;
							else:
								$permission = array(
										'location_permit' => $location_permit,
										'activity_permit' => $activity_permit,
										'onlyifcreator_permit' => $onlyifcreator_permit,
										'status_permit' => $status_permit,
								);
								return $permission;
							endif;
						else:
							$permission = array(
									'location_permit' => $location_permit,
									'activity_permit' => $activity_permit,
									'onlyifcreator_permit' => $onlyifcreator_permit,
									'status_permit' => $status_permit,
							);
							return $permission;
						endif;
					else:
						$response = $e -> getResponse();
						$response -> getHeaders() -> addHeaderLine('Location', $e -> getRequest() -> getBaseUrl() . '/404');
						$response -> setStatusCode(404);
					endif;
				else: /** end -- if id!=0 / start -- id == 0 **/
					if(sizeof($roleprocess)>0):
						$location_column = array();
						$activity_column = array();
						$onlyifcreator_column = array();
						$permission_column = array();
						$status_column = array();
						foreach($roleprocess as $rprow):
							array_push($location_column,$rprow['location']);
							array_push($activity_column,$rprow['activity']);
							array_push($onlyifcreator_column,$rprow['only_if_creator']);
							array_push($status_column,$rprow['status']);
							array_push($permission_column,$rprow['permission_level']);
						endforeach;
						$location_permit = (in_array("0",$location_column))?'-1':$admin_location;
						$activity_permit = (in_array("0",$activity_column))?'-1':$admin_activity;
						$onlyifcreator_permit = (in_array("0",$onlyifcreator_column))?'-1':$login_id;
						$status_permit = (in_array("0",$status_column))?'-1':$permission_column;
						$permission = array(
								'location_permit' => $location_permit,
								'activity_permit' => $activity_permit,
								'onlyifcreator_permit' => $onlyifcreator_permit,
								'status_permit' => $status_permit,
						);
						return $permission;
					else:
						$permission = array(
								'location_permit' => $location_permit,
								'activity_permit' => $activity_permit,
								'onlyifcreator_permit' => $onlyifcreator_permit,
								'status_permit' => $status_permit,
						);
						return $permission;
					endif;
				endif;/** end -- if id==0 **/
			else:
				$permission = array(
						'location_permit' => $location_permit,
						'activity_permit' => $activity_permit,
						'onlyifcreator_permit' => $onlyifcreator_permit,
						'status_permit' => $status_permit,
				);
				return $permission;
			endif;
		}else{ /** start -- System Administrator Access **/
			if($process_id>0):
				$processQuery = "SELECT * FROM `sys_process` WHERE `id`='".$process_id."'";
				$process_stmt = $this->dbAdapter->query($processQuery);
				$processdetails = $process_stmt->execute();
				$prow = null;
				foreach($processdetails as $row) {
				    $prow = $row;
				    break;
				}
				$table_name = ($prow && isset($prow['table_name'])) ? $prow['table_name'] : null;
				if($id != 0) {
				    if (empty($table_name) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table_name)) {
				        // Table name is invalid, handle gracefully
				        return array(
				            'location_permit' => $location_permit,
				            'activity_permit' => $activity_permit,
				            'onlyifcreator_permit' => $onlyifcreator_permit,
				            'status_permit' => $status_permit,
				        );
				    }
				    $idQuery = "SELECT * FROM `".$table_name."` WHERE `id`=?";
				    $idStmt = $this->dbAdapter->getDriver()->getConnection()->prepare($idQuery);
				    $records = $idStmt->execute(array($id));
				    if(sizeof($records)<=0) {
				        $response = $e -> getResponse();
				        $response -> getHeaders() -> addHeaderLine('Location', $e -> getRequest() -> getBaseUrl() . '/404');
				        $response -> setStatusCode(404);
				    }
				} else {
				    $permission = array(
				        'location_permit' => $location_permit,
				        'activity_permit' => $activity_permit,
				        'onlyifcreator_permit' => $onlyifcreator_permit,
				        'status_permit' => $status_permit,
				    );
				    return $permission;
				}
			else:
				$permission = array(
						'location_permit' => $location_permit,
						'activity_permit' => $activity_permit,
						'onlyifcreator_permit' => $onlyifcreator_permit,
						'status_permit' => $status_permit,
				);
				return $permission;
			endif;
		} /** end -- System Administrator Access **/
		endif;
	}

	/**
	 * GET ALL
	 * PERMITTED ROLES - USER MANAGEMENT
	 */
	public function getrole(){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_id = $auth->getIdentity()->id;
		
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$login_role = (sizeof($login_role_array)>0)?$auth->getIdentity()->role:0;
		}else{
			$login_id = 0;
			$login_role = 1;
		}
		/** Get Database Adapter **/
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];

		if(!in_array($highest_role,$login_role_array)){
			$roleQuery ="SELECT * FROM `sys_roles` WHERE `status` = '1' AND `id` NOT IN (1,".$highest_role.")";
		}else{
			$roleQuery ="SELECT * FROM `sys_roles` WHERE `status` = '1' AND `id` Not IN (1)";
		}
		$rolelist = array();
		$role_stmt = $this->dbAdapter->query($roleQuery);
		$roles = $role_stmt->execute(); 
		foreach($roles as $role):
			array_push($rolelist, $role);
		endforeach;
		return $rolelist;
	}
	/**
	 * GET ALL
	 * PERMITTED REGION
	 */
	public function getregion(){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$admin_location_array = explode(',', (string)$auth->getIdentity()->admin_location);
			$admin_location = (sizeof($admin_location_array)>0 && !empty($admin_location_array))?$auth->getIdentity()->admin_location:0;
		}else{
			$login_role_array = array(0);
			$admin_location = 0;
		}
		/** Get Database Adapter **/
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];
		
		$regionlist = array();
		if(!in_array($highest_role,$login_role_array)){
			//$regionQuery ="SELECT * FROM `adm_region` WHERE `status` = '1' AND `id` IN(SELECT DISTINCT `region` FROM `adm_location` WHERE `id` IN(".$admin_location."))";
			$regionQuery ="SELECT * FROM `adm_region` WHERE `status` = '1'";
		}else{
			$regionQuery ="SELECT * FROM `adm_region` WHERE `status` = '1'";
		}
		$region_stmt = $this->dbAdapter->query($regionQuery);
		$regions = $region_stmt->execute(); 
		foreach($regions as $region):
			array_push($regionlist, $region);
		endforeach;
		
		return $regionlist;
	}
	/**
	 * GET ALL & GET
	 * PERMITTED LOCATION
	 */
	public function getlocation($region_data = 0){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$admin_location_array = explode(',', (string)$auth->getIdentity()->admin_location);
			$admin_location = (sizeof($admin_location_array)>0 && !empty($admin_location_array))?$auth->getIdentity()->admin_location:0;
		}else{
			$login_role_array = array(0);
			$admin_location = 0;
		}
		//get Database Adapter
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];

		$locationlist = array();
		if(!in_array($highest_role,$login_role_array)){
			//$locationQuery ="SELECT * FROM `adm_location` WHERE `status` = '1' AND `id` IN(".$admin_location.")";
			//$locationQuery .= ($region_data!=0)?" AND region = '".$region_data."'":"";
			$locationQuery ="SELECT * FROM `adm_location` WHERE `status` = '1'";
			$locationQuery .= ($region_data!=0)?" AND region = '".$region_data."'":"";
		}else{
			$locationQuery ="SELECT * FROM `adm_location` WHERE `status` = '1'";
			$locationQuery .= ($region_data!=0)?" AND region = '".$region_data."'":"";
		}
		$location_stmt = $this->dbAdapter->query($locationQuery);
		$locations = $location_stmt->execute(); 
		foreach($locations as $location):
			array_push($locationlist, $location);
		endforeach;
        return $locationlist;
	}
	/**
	 * COUNT
	 * PERMITTED LOCATION COUNT
	 */
	public function getlocationCount($region_data = 0, $user_location = 0){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$admin_location_array = explode(',', (string)$auth->getIdentity()->admin_location);
			$admin_location = (sizeof($admin_location_array)>0 && !empty($admin_location_array))?$auth->getIdentity()->admin_location:0;
		}else{
			$login_role_array = array(0);
			$admin_location = 0;
		}
		//get Database Adapter
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];

		if(!in_array($highest_role,$login_role_array)){
			$locationQuery ="SELECT COUNT(*) AS `count` FROM `adm_location` WHERE `status` = '1' AND `id` IN(".$admin_location.")";
			$locationQuery .= ($region_data!=0)?" AND region = '".$region_data."'":"";
			$locationQuery .= ($user_location!=0)?" AND `id` IN (".$user_location.")":"";
		}else{
			$locationQuery ="SELECT COUNT(*) AS `count` FROM `adm_location` WHERE `status` = '1'";
			$locationQuery .= ($region_data!=0)?" AND region = '".$region_data."'":"";
			$locationQuery .= ($user_location!=0)?" AND `id` IN (".$user_location.")":"";
		}
		$location_stmt = $this->dbAdapter->query($locationQuery);
		$locations = $location_stmt->execute(); 
		foreach($locations as $location);
		$locationcount = $location['count'];
		
		return $locationcount;
	}
	/**
	 * GET ALL
	 * PERMITTED ACTIVITY
	 */
	public function getactivity(){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$admin_activity_array = explode(',', (string)$auth->getIdentity()->admin_activity);
			$admin_activity = (sizeof($admin_activity_array)>0 && !empty($admin_activity_array))?$auth->getIdentity()->admin_activity:0;
		}else{
			$login_role_array = array(0);
			$admin_activity = 0;
		}
		//get Database Adapter
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];

		$activitylist = array();
		if(!in_array($highest_role,$login_role_array)){
			//$activityQuery ="SELECT * FROM `adm_activity` WHERE `status` = '1' AND `id` IN(".$admin_activity.")";
			$activityQuery ="SELECT * FROM `adm_activity` WHERE `status` = '1'";
		}else{
			$activityQuery ="SELECT * FROM `adm_activity` WHERE `status` = '1'";
		}
		$activity_stmt = $this->dbAdapter->query($activityQuery);
		$activities = $activity_stmt->execute(); 
		foreach($activities as $activity):
			array_push($activitylist, $activity);
		endforeach;
		
		return $activitylist;
	}
	/**
	 * COUNT
	 * PERMITTED ACTIVITY COUNT
	 */
	public function getactivityCount(){
		$auth = new AuthenticationService();
		if ($auth->hasIdentity()) {
			$login_role_array = explode(',', (string)$auth->getIdentity()->role);
			$admin_activity_array = explode(',', (string)$auth->getIdentity()->admin_activity);
			$admin_activity = (sizeof($admin_activity_array)>0 && !empty($admin_activity_array))?$auth->getIdentity()->admin_activity:0;
		}else{
			$login_role_array = array(0);
			$admin_activity = 0;
		}
		//get Database Adapter
		$this->dbAdapter = $this->_container->get('Laminas\Db\Adapter\Adapter');
		/** Get Highest Role **/
		$hrQuery ="SELECT MAX(`id`) as `role` FROM `sys_roles`";
		$hr_stmt = $this->dbAdapter->query($hrQuery);
        $hrole = $hr_stmt->execute(); 
        foreach($hrole as $hrow);
		$highest_role = $hrow['role'];

		if(!in_array($highest_role,$login_role_array)){
			$activityQuery ="SELECT COUNT(*) as `count` FROM `adm_activity` WHERE `status` = '1' AND `id` IN(".$admin_activity.")";
		}else{
			$activityQuery ="SELECT COUNT(*) as `count` FROM `adm_activity` WHERE `status` = '1'";
		}
		$activity_stmt = $this->dbAdapter->query($activityQuery);
		$activities = $activity_stmt->execute(); 
		foreach($activities as $activity);
		$activitycount = $activity['count'];
		
		return $activitycount;
	}
}