<?php
namespace Welfare\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Administration\Model as Administration; 
use Welfare\Model as Welfare ;
use Hr\Model as Hr;
use Acl\Model as Acl;

class NomineeController extends AbstractActionController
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
     * Add / Edit Nominee Master
     */
    public function semsonomineeAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Semso Nominee',
			'nominee' => $this->getDefinedTable(Welfare\SemsoNomineeTable::class)->getAll(),
            'relationObj' => $this->getDefinedTable(Welfare\RelationTable::class),
            'empObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
            'dzongkhagObj' => $this->getDefinedTable(Administration\DistrictTable::class),
            'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
            'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),
		));
		
	}    

    public function addsemsonomineeAction()
    {
        $this->init();
        if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
            $data = array(
            'monk'   => $form['monk'],
            'cid'    => $form['cid'],
            'name'         => $form['name'],
            'dzongkhag'    => $form['dzongkhag'],
            'gewog'        => $form['gewog'],
            'village'      => $form['village'],
            'phone'        => $form['phone'],
            'relation'     => $form['relationship'],
            'author'       =>$this->_author,
            'created'      =>$this->_created,
            'modified'     =>$this->_modified,
            );
           // echo "<pre>";print_r($data);exit;
            $data = $this->_safedataObj->rteSafe($data);
            $result = $this->getDefinedTable(Welfare\SemsoNomineeTable::class)->save($data);

            if($result > 0):
                $this->flashMessenger()->addMessage("success^ New Semso Nominee successfully added");
            else:
                $this->flashMessenger()->addMessage("Failed^ Failed to add new  Semso Nominee ");
            endif;
            return $this->redirect()->toRoute('nominee', array('action' => 'semsonominee'));
        }
        $ViewModel = new ViewModel([
        'title'              => 'Add Semso Nominee',
        'monk'=> $this->getDefinedTable(Hr\EmployeeTable::class)->getMonkSemso(array('e.status'=>1)),
        'dzongkhags'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
        'gewogs'=> $this->getDefinedTable(Administration\BlockTable::class)->getAll(),
        'villages'=> $this->getDefinedTable(Administration\VillageTable::class)->getAll(),
        'relation'=> $this->getDefinedTable(Welfare\RelationTable::class)->getAll(),
    
        ]);
        $ViewModel->setTerminal(True);
        return $ViewModel;
    }
public function editsemsonomineeAction()
{
    $this->init();
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost();
        $data = array(
        'id'=>$this->_id,
        'cid' => $form['cid'],
        'name'         => $form['name'],
        'dzongkhag'         => $form['dzongkhag'],
        'gewog'         => $form['gewog'],
        'village'         => $form['village'],
        'phone'         => $form['phone'],
        'relation'         => $form['relationship'],
        'modified'       =>$this->_modified,
        );
        $result = $this->getDefinedTable(Welfare\SemsoNomineeTable::class)->save($data);

        if($result > 0):
            $this->flashMessenger()->addMessage("success^ Semso Nominee successfully Edited");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to Edit new  Semso Nominee ");
        endif;
        return $this->redirect()->toRoute('nominee', array('action' => 'semsonominee'));
    }
    $ViewModel = new ViewModel([
    'title'              => 'Edit Semso Nominee',
    'nominee'=> $this->getDefinedTable(Welfare\SemsoNomineeTable::class)->get($this->_id),
    'monk'=> $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('status'=>1)),
    'dzongkhag'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
    'relation'=> $this->getDefinedTable(Welfare\RelationTable::class)->getAll(),
    'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
    'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),

    ]);
    $ViewModel->setTerminal(True);
    return $ViewModel;
}

    /* ---------------- semso LIST NOMINEES ---------------- */
     /**
     * Welfare Amount
     */
    public function welfarenomineeAction()
	{
		$this->init();		
		return new ViewModel(array(
			'title' => 'Welfare Nominee',
			'nominee' => $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->getAll(),
            'relationObj' => $this->getDefinedTable(Welfare\RelationTable::class),
            'empObj' => $this->getDefinedTable(Hr\EmployeeTable::class),
            'dzongkhagObj' => $this->getDefinedTable(Administration\DistrictTable::class),
            'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
            'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),
		));
		
	}    

    public function addwelfarenomineeAction()
{
    $this->init();
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost();
      //  print_r($form['cid']);exit;
        $cid=$form['cid'];
        $name=$form['name'];
        $dzongkhag=$form['dzongkhag'];
        $gewog=$form['gewog'];
        $village=$form['village'];
        $phone=$form['phone'];
        $relation=$form['relationship'];

        for($i=0;$i<sizeof($cid);$i++){
            $data = array(
                'monk'   => $form['monk'],
                'cid' => $cid[$i],
                'name'         => $name[$i],
                'dzongkhag'         => $dzongkhag[$i],
                'gewog'         => $gewog[$i],
                'village'         => $village[$i],
                'phone'         => $phone[$i],
                'relation'         => $relation[$i],
                'author'         =>$this->_author,
                'created'        =>$this->_created,
                'modified'       =>$this->_modified,
            );
            $data = $this->_safedataObj->rteSafe($data);
            $result = $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->save($data);
        }
        

        if($result > 0):
            $this->flashMessenger()->addMessage("success^ New Welfare Nominee successfully added");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to add new  Welfare Nominee ");
        endif;
        return $this->redirect()->toRoute('nominee', array('action' => 'welfarenominee'));
    }
    return new ViewModel(array(
       'title'              => 'Add Welfare Nominee',
       'monk'=> $this->getDefinedTable(Hr\EmployeeTable::class)->getMonkSemso(array('e.status'=>1,'e.tsenzin'=>'yes')),
       'dzongkhag'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
       'relation'=> $this->getDefinedTable(Welfare\RelationTable::class)->getAll(),
       'count'=> $this->getDefinedTable(Welfare\NomineeCountTable::class)->getColumn(1,'count'),
    ));
    
}
public function editwelfarenomineeAction()
{
    $this->init();
    if($this->getRequest()->isPost()){
        $form = $this->getRequest()->getPost();
        $data = array(
        'id'=>$this->_id,
        'cid' => $form['cid'],
        'name'         => $form['name'],
        'dzongkhag'         => $form['dzongkhag'],
        'gewog'         => $form['gewog'],
        'village'         => $form['village'],
        'phone'         => $form['phone'],
        'relation'         => $form['relationship'],
        'modified'       =>$this->_modified,
        );
       // $data = $this->_safedataObj->rteSafe($data);
       // print_r($data);exit;
        $result = $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->save($data);

        if($result > 0):
            $this->flashMessenger()->addMessage("success^ Welfare Nominee successfully Edited");
        else:
            $this->flashMessenger()->addMessage("Failed^ Failed to Edit   Welfare Nominee ");
        endif;
        return $this->redirect()->toRoute('nominee', array('action' => 'welfarenominee'));
    }
    $ViewModel = new ViewModel([
    'title'              => 'Edit Welfare Nominee',
    'nominee'=> $this->getDefinedTable(Welfare\WelfareNomineeTable::class)->get($this->_id),
    'monk'=> $this->getDefinedTable(Hr\EmployeeTable::class)->get(array('status'=>1)),
    'dzongkhag'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
    'relation'=> $this->getDefinedTable(Welfare\RelationTable::class)->getAll(),
    'gewogObj' => $this->getDefinedTable(Administration\BlockTable::class),
    'villageObj' => $this->getDefinedTable(Administration\VillageTable::class),

    ]);
    $ViewModel->setTerminal(True);
    return $ViewModel;
}
  

} 