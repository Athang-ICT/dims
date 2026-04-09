<?php

namespace Welfare\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Administration\Model as Administration;
use Acl\Model As Acl;
use Welfare\Model As Welfare;
use Hr\Model As Hr;

class PaymentController extends AbstractActionController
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
		if (isset($this->_config['file_manager'])) {
			$fileManagerDir = $this->_config['file_manager']['dir'];
			$this->_maxSize = $this->_config['file_manager']['maxSize'];
			$this->_fileExts = $this->_config['file_manager']['file_types'];
			if ($fileManagerDir) {
				if (!is_dir($fileManagerDir)) {
					mkdir($fileManagerDir, 0777);
				}
				$this->_dir = realpath($fileManagerDir);
			} else {
				$this->_dir = null;
			}
		} else {
			$fileManagerDir = null;
			$this->_maxSize = null;
			$this->_fileExts = null;
			$this->_dir = null;
		}
		$this->_safedataObj = $this->safedata();
		$this->_password = $this->password();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();
		
		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
	}


    /**
     * Get Gewogs by Dzongkhag (AJAX)
     */
    public function getgewogAction()
    {		
        $form = $this->getRequest()->getPost();
        $dzoId = $form['dzoId'];
        $block = $this->getDefinedTable(Administration\BlockTable::class)->get(['district'=>$dzoId]);

        $gewog = "<option value=''></option>";
        foreach($block as $blocks):
            $gewog .= "<option value='".$blocks['id']."'>".$blocks['block']."</option>";
        endforeach;

        echo json_encode(['gewog' => $gewog]);
        exit;
    }

    /**
     * Get Villages by Gewog (AJAX)
     */
    public function getvillageAction()
    {		
        $form = $this->getRequest()->getPost();
        $gewogId = $form['gewogId'];
        $village_list = $this->getDefinedTable(Administration\VillageTable::class)->get(['block'=>$gewogId]);

        $village = "<option value=''></option>";
        foreach($village_list as $village_lists):
            $village .= "<option value='".$village_lists['id']."'>".$village_lists['village']."</option>";
        endforeach;

        echo json_encode(['village' => $village]);

        exit;
    }

   
    	public function paymentAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Welfare Scheme',
			'payment' => $this->getDefinedTable(Welfare\PaymentTable::class)->getAll(),
            'monkObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
            'typeObj' => $this->getDefinedTable(Welfare\TypeTable::class),
            'semso' => $this->getDefinedTable(Welfare\SemsoNomineeTable::class),
            'relationObj' => $this->getDefinedTable(Welfare\RelationTable::class),
            'welfare' => $this->getDefinedTable(Welfare\WelfareNomineeTable::class),

		));
		
	}    

    public function addpaymentAction()
{
    $this->init();
    $request = $this->getRequest();
		if ($request->isPost()) {
			$form = array_merge_recursive(
				$request->getPost()->toArray(),
				$request->getFiles()->toArray()
			);
        $data = array(
        'monk'   => $form['monk'],
        'date' => $form['date'],
        'type'         => $form['type'],
        'nominee'         => $form['nominee'],
        'no_year'         => $form['year'],
        'amount'         => $form['amount'],
        'status'         => 2,
        'author'         =>$this->_author,
        'created'        =>$this->_created,
        'modified'       =>$this->_modified,
        );
        $data = $this->_safedataObj->rteSafe($data);
        $result = $this->getDefinedTable(Welfare\PaymentTable::class)->save($data);

        if($result > 0):
			if($form['type']==2){
				$wlf = array(
					'id'         => $form['nominee'],
					'status'         => 1,
					'modified'       =>$this->_modified,
					);
					$wlf = $this->_safedataObj->rteSafe($wlf);
					$wlefare = $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->save($wlf);
			}
			$process = 702;
			$process_id = $result;
			$applicationNO = $form['nominee'];
			$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
            $file = $form['uploadfile'];
			$ext = substr(strrchr($file['name'], "."), 1);
			//print_r($ext);exit;
			$ext = strtolower($ext);
			
			if(is_array($this->_fileExts) && in_array($ext, $this->_fileExts)){
				if($file['size'] > $this->_maxSize ){
					$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts ".$this->_maxSize."KB.");
				}else{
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
							'description'      => $file['name'],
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
            
            $this->flashMessenger()->addMessage("success^ Semso Nominee successfully Edited");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to Edit new  Semso Nominee ");
        endif;
        return $this->redirect()->toRoute('payment', array('action' => 'payment'));
    }
    	 return new ViewModel(array(
            'title' => 'Add Payment',
            'type' => $this->getDefinedTable(Welfare\TypeTable::class)->getAll(),
            
        ));		 
		
}
public function editpaymentAction()
{
    $this->init();
    $request = $this->getRequest();
		if ($request->isPost()) {
			$form = array_merge_recursive(
				$request->getPost()->toArray(),
				$request->getFiles()->toArray()
			);
        $data = array(
			'id'=>$this->_id,
        'monk'   => $form['monk'],
        'date' => $form['date'],
        'type'         => $form['type'],
        'nominee'         => $form['nominee'],
        'no_year'         => $form['year'],
        'amount'         => $form['amount'],
        'status'         => 2,
        'author'         =>$this->_author,
        'created'        =>$this->_created,
        'modified'       =>$this->_modified,
        );
        $data = $this->_safedataObj->rteSafe($data);
        $result = $this->getDefinedTable(Welfare\PaymentTable::class)->save($data);

        if($result > 0):

            //print_r( $data['application']);exit;
			if($form['type']==2){
				$wlf = array(
					'id'         => $form['nominee'],
					'status'         => 1,
					'modified'       =>$this->_modified,
					);
					$wlf = $this->_safedataObj->rteSafe($wlf);
					$wlefare = $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->save($wlf);
			}
			
			/*$process = 702;
			$process_id = $result;
			$applicationNO = $form['nominee'];
			$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
            $file = $form['uploadfile'];
			$ext = substr(strrchr($file['name'], "."), 1);
			//print_r($ext);exit;
			$ext = strtolower($ext);
			
			if(is_array($this->_fileExts) && in_array($ext, $this->_fileExts)){
				if($file['size'] > $this->_maxSize ){
					$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts ".$this->_maxSize."KB.");
				}else{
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
							'description'      => $file['name'],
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
			}*/		
            
            $this->flashMessenger()->addMessage("success^ Semso Nominee successfully Edited");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to Edit new  Semso Nominee ");
        endif;
        return $this->redirect()->toRoute('payment', array('action' => 'payment'));
    }
    	 return new ViewModel(array(
            'title' => 'Edit Payment',
            'type' => $this->getDefinedTable(Welfare\TypeTable::class)->getAll(),
			'payment' => $this->getDefinedTable(Welfare\PaymentTable::class)->get($this->_id),
			'snomineeObj' => $this->getDefinedTable(Welfare\SemsoNomineeTable::class),
			'wnomineeObj' => $this->getDefinedTable(Welfare\WelfareNomineeTable::class),
			'monk'		=>$this->getDefinedTable(Hr\EmployeeTable::class)->get(array('status'=>1))
            
        ));		 
		
}
	/*
	get list of monk according to the type
	*/
public function getmonkAction()
    {
        $form = $this->getRequest()->getPost();
		$type =$form['typeId'];
        if($type==1){
            $nomineelist=$this->getDefinedTable(Hr\EmployeeTable::class)->getMonkSemsoP(array('e.status'=>1));
        }
        else{
            $nomineelist=$this->getDefinedTable(Hr\EmployeeTable::class)->getMonkWelfareP(array('e.status'=>1,'e.tsenzin'=>"yes"));
        }

		$option = "<option value=''></option>";
		foreach ($nomineelist as $row):
			$option .= "<option value='" . $row['id'] . "'>" . $row['full_name']."/".$row['cid'] . "</option>";
		endforeach;

		echo json_encode(array(
			'monk' => $option,
		));
		exit;
    }

 /**
     * Get Family by Employee CID (AJAX)
     */
    public function getnomineeAction()
    {
        $form = $this->getRequest()->getPost();
		$type = $form['type'];
        $monk = $form['monk'];
        if($type==1){
            $nomineelist=$this->getDefinedTable(Welfare\SemsoNomineeTable::class)->get(array('monk'=> $monk));
        }
        else{
            $nomineelist=$this->getDefinedTable(Welfare\WelfareNomineeTable::class)->get(array('monk'=> $monk,'status'=>0));
        }

		$option = "<option value=''></option>";
		foreach ($nomineelist as $row):
            $relation=$this->getDefinedTable(Welfare\RelationTable::class)->getColumn($row['relation'],'relation');
			$option .= "<option value='" . $row['id'] . "'>" . $row['name'] .'/'. $relation ."</option>";
		endforeach;

		echo json_encode(array(
			'nominee' => $option,
		));
		exit;
    }
/**
     * Get Family by Employee CID (AJAX)
     */
    public function getamountAction()
    {
        $form = $this->getRequest()->getPost();
		$type = $form['typeId'];
        $year = $form['year'];
        $amount=0;
        if($type==1){
            $amount=$this->getDefinedTable(Welfare\SemsoAmountTable::class)->getColumn(1,'amount');
        }
        else{
            $amount=$this->getDefinedTable(Welfare\WelfareAmountTable::class)->getAmountByYear($year);
           
        }

		echo json_encode(array(
			'amount' => $amount,
		));
		exit;
    }

}
