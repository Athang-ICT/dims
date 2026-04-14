<?php
namespace Acl\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Laminas\Mvc\MvcEvent;
use Laminas\Session\Container as SessionContainer;
use Acl\Model as Acl;

class UploadController extends AbstractActionController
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
	   	        return $this->redirect()->toRoute('application', array('action' => 'index'));
		endif;		
		$this->_config = $this->_container->get('Config');
		$this->_user = $this->identity();
		$this->_login_id = $this->_user->id;
		$this->_login_role = $this->_user->role;
		$this->_author = $this->_user->id;		
		$this->_id = $this->params()->fromRoute('id');
		$this->_created = date('Y-m-d H:i:s');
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
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777, true);
		}
		$resolvedDir = realpath($fileManagerDir);
		$this->_dir = ($resolvedDir !== false) ? $resolvedDir : $fileManagerDir;
	}
	/**
	 *  index action
	 */
	public function indexAction()
	{
		$authRedirect = $this->init();
		if ($authRedirect) {
			return $authRedirect;
		}
		return new ViewModel(['title' => 'Acl Menu',]);
	}
	/**
	 *  Upload files action
	 */	
	public function uploadFormAction()
	{	
		$authRedirect = $this->init();
		if ($authRedirect) {
			return $authRedirect;
		}
		$request = $this->getRequest();
		$csrfContainer = new SessionContainer('upload_form_csrf');
		if ($request->isPost()) {
			$submittedToken = (string) $request->getPost('csrf_token', '');
			if (!isset($csrfContainer->token) || !is_string($csrfContainer->token) || !hash_equals($csrfContainer->token, $submittedToken)) {
				$this->flashMessenger()->addMessage('error^ Invalid or missing CSRF token. Please try again.');
				$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
				return $this->redirect()->toUrl($redirectUrl);
			}
			unset($csrfContainer->token);

			$data = array_merge_recursive(
				$request->getPost()->toArray(),
				$request->getFiles()->toArray()
			);
			//print_r( $data['application']);exit;
        	$params = explode("-", $data['application']);
			$process = $params['0'];
			$process_id = $params['1'];
			$applicationNO = $this->sanitizePathSegment($params['2']);
			$folder_name = $this->sanitizePathSegment($this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder'));
			if ($applicationNO === '' || $folder_name === '') {
				$this->flashMessenger()->addMessage('error^ Invalid upload path.');
				$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
				return $this->redirect()->toUrl($redirectUrl);
			}
            $file = $data['uploadfile'];
			$ext = substr(strrchr($file['name'], "."), 1);
			$ext = strtolower($ext);
			
			if(in_array($ext, $this->_fileExts)){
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
					$result = move_uploaded_file($file['tmp_name'],  $upload_path);
					if (!$result) {
						$uploadError = isset($file['error']) ? $file['error'] : 'unknown';
						error_log('[UPLOAD DEBUG] move_uploaded_file failed. Error code: ' . $uploadError . ' TMP: ' . $file['tmp_name'] . ' DEST: ' . $upload_path);
					} else {
						chmod($upload_path, 0755);
					}
					if($result){                        
						$attachments = array(
							'process'          => $process,
							'process_id'       => $process_id,
							'original_filename'=> $applicationNO,
							'attachment'       => $file_name,
							'description'      => $data['filename'],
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
			$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
			return $this->redirect()->toUrl($redirectUrl);
		}
		$csrfContainer->token = bin2hex(random_bytes(32));
		$viewModel =  new ViewModel(array(
			'title'          => 'Attach',
			'application_id' => $this->_id,
			'csrf_token'     => $csrfContainer->token,
		));
		$viewModel->setTerminal(true);
		return $viewModel; 
	}
	
	/**
	 * remove attach
	 */
	public function removeAction()
	{
		$authRedirect = $this->init();
		if ($authRedirect) {
			return $authRedirect;
		}

		$request = $this->getRequest();
		if (! $request->isPost()) {
			$this->flashMessenger()->addMessage("error^ Invalid request method for attachment removal.");
			return $this->redirect()->toRoute('home');
		}

		$csrfContainer = new SessionContainer('upload_remove_csrf');
		$submittedToken = (string) $request->getPost('csrf_token', '');
		if (!isset($csrfContainer->token) || !is_string($csrfContainer->token) || !hash_equals($csrfContainer->token, $submittedToken)) {
			$this->flashMessenger()->addMessage("error^ Invalid or missing CSRF token. Please try again.");
			return $this->redirect()->toRoute('home');
		}
		unset($csrfContainer->token);

		$id = $this->params()->fromRoute('id');
		$attachment_details = $this->getDefinedTable(Acl\AttachmentTable::class)->get($id);
		if(sizeof($attachment_details) > 0 ):
			foreach ($attachment_details as $dtl);
			
			$process = $dtl['process'];
			$process_id = $dtl['process_id'];
			$original_filename = $this->sanitizePathSegment($dtl['original_filename']);
			$attachment_name = $this->sanitizePathSegment($dtl['attachment']);
			$description = $dtl['description'];
				
			$file_count = $this->getDefinedTable(Acl\AttachmentTable::class)->getCount('id',array('process'=>$process,'process_id'=>$process_id));
			
			$folder_name = $this->sanitizePathSegment($this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder'));
			if ($folder_name === '' || $original_filename === '' || $attachment_name === '') {
				$this->flashMessenger()->addMessage("error^ Invalid attachment path.");
				return $this->redirect()->toRoute('home');
			}

			$file_link = $this->_dir.DIRECTORY_SEPARATOR.$folder_name.DIRECTORY_SEPARATOR.$original_filename;
			$fileName = $this->_dir.DIRECTORY_SEPARATOR.$folder_name.DIRECTORY_SEPARATOR.$original_filename.DIRECTORY_SEPARATOR.$attachment_name;

			$baseDir = realpath($this->_dir);
			$resolvedFolder = realpath($file_link);
			$resolvedFile = realpath($fileName);
			if ($baseDir === false || $resolvedFolder === false || $resolvedFile === false
				|| strpos($resolvedFolder, $baseDir . DIRECTORY_SEPARATOR) !== 0
				|| strpos($resolvedFile, $baseDir . DIRECTORY_SEPARATOR) !== 0
			) {
				$this->flashMessenger()->addMessage("error^ Attachment path validation failed.");
				return $this->redirect()->toRoute('home');
			}

			$physical_count = is_dir($resolvedFolder) ? (count(scandir($resolvedFolder)) - 2) : 0;
			
			if ( (file_exists($fileName) && is_readable($fileName))):
				if( !@is_dir($fileName) ):
					@unlink($fileName);
				endif;			   
			endif;
			
			if($physical_count == 1 && $file_count == 1):
				rmdir($file_link);
			endif;
			
			$this->getDefinedTable(Acl\AttachmentTable::class)->remove($id);
			$this->flashMessenger()->addMessage("success^ Attachment successfully removed.");
		else:
		   $this->flashMessenger()->addMessage("error^ Attachment unable to remove.");
		endif;
		
		return $this->redirect()->toRoute('home');	
	
	}
	
	/**
	 * @return file 
	 * @usage documents are kept at highly secured non-public locations and 
	 * this method reads and renders the document over the browser
	 */
	public function renderAction()
	{
		$authRedirect = $this->init();
		if ($authRedirect) {
			return $authRedirect;
		}

		$attachment_details = $this->getDefinedTable(Acl\AttachmentTable::class)->get($this->_id);
		if(sizeof($attachment_details) === 0):
			header("HTTP/1.0 404 Not Found");
			echo "<h3>Error 404 | File Not Found</h3><hr />";
			exit;
		endif;
		
		foreach ($attachment_details as $dtl);
		$process = $dtl['process'];
		$process_id = $dtl['process_id'];
		$original_filename = $this->sanitizePathSegment($dtl['original_filename']);
		$attachment_name = $this->sanitizePathSegment($dtl['attachment']);
		$folder_name = $this->sanitizePathSegment($this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder'));
		$description = $dtl['description'];

		if ($folder_name === '' || $original_filename === '' || $attachment_name === '') {
			header("HTTP/1.0 400 Bad Request");
			echo "<h3>Error 400 | Invalid file path</h3><hr />";
			exit;
		}

		$file = $this->_dir
			. DIRECTORY_SEPARATOR . $folder_name
			. DIRECTORY_SEPARATOR . $original_filename
			. DIRECTORY_SEPARATOR . $attachment_name;

		$baseDir = realpath($this->_dir);
		$resolvedFile = realpath($file);
		if ($baseDir === false || $resolvedFile === false || strpos($resolvedFile, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
			header("HTTP/1.0 404 Not Found");
			echo "<h3>Error 404 | File Not Found</h3><hr />";
			exit;
		}

		echo $this->__file($file, substr($description,0,20));
		exit;
	}

	protected function sanitizePathSegment($segment)
	{
		$segment = trim((string) $segment);
		// Remove directory separators and null bytes
		$segment = str_replace(array('\\', '/', "\0"), '', $segment);
		// Remove multiple dots and leading dots
		$segment = preg_replace('/^\.+/', '', $segment);
		$segment = preg_replace('/\.+/', '.', $segment); // collapse multiple dots to single
		// Only allow one dot (for extension), not as first character
		if (substr_count($segment, '.') > 1) {
			$parts = explode('.', $segment);
			$segment = array_shift($parts) . '.' . end($parts);
		}
		// Limit length
		$segment = substr($segment, 0, 64);
		// Allow only safe characters
		$segment = preg_replace('/[^A-Za-z0-9._-]/', '', $segment);
		return $segment;
	}
	
	/**
	 * mime and load file
	 */
	protected function __file($file, $name)
	{
		/** check if file exists */
		if ( !(file_exists($file) && is_readable($file)) ):
		header("HTTP/1.0 404 Not Found");
		echo "<h3>Error 404 | File Not Found</h3><hr />";
		return;
		endif;

	 	/** mime */
		$path = pathinfo($file);
		$ext = $path['extension']; 
	   	switch ($path['extension']):
			case 'png':
			case 'jpg':
			case 'jpeg':
			case 'gif':
					$header = 'image/png';
					break;
			case 'pdf':
					$header = 'application/pdf';
					break;
			case 'xls':
			case 'xlsx':
					$header = 'application/octet-stream';
					break;
			case 'doc':
			case 'docx':
					$header = 'application/word';
					break;
			case 'txt':
					$header = 'text/plain';
					break;
			default:
					$header = 'application/octet-stream';
					break;
		endswitch;
	     
		header('Content-Type: '.$header);
		// Use basename to avoid header injection
		$safeName = basename($name);
		header('Content-Disposition: attachment; filename="' . $safeName .'.'.$ext. '"');
		readfile($file);
	}
}