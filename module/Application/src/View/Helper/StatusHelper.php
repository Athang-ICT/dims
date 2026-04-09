<?php
/*
 * Helper -- Status using label
 * chophel@athang.com
 */
namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Acl\Model\StatusTable;

class StatusHelper extends AbstractHelper
{
	private $statusTable;
	
	public function __construct(StatusTable $statusTable)
	{
		$this->statusTable = $statusTable;
	}
	
	public function __invoke($status,$style=NULL,$size=NULL)
	{
		foreach($this->statusTable->get($status) as $row);
		$label = isset($row['label']) ? $row['label'] : 'secondary';
		if($label == 'green') {
			$label = 'success';
		}
		if($label == 'inverse') {
			$label = 'dark';
		}
		switch($status):
			case 0:
				echo "<span class='badge badge-danger'>Blocked</span>";
				break;
			default:
				echo "<span class='badge badge-".$label."'>".$row['status']."</span>";
				break;
		endswitch;
	}
}
